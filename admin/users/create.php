<?php
/** UC-U01 Create user account (Admin only). The password is stored only as a password_hash() value. */
declare(strict_types=1);
require_once __DIR__ . '/../../helper/users.php';
require_once __DIR__ . '/../../helper/layout.php';
$actor = require_role(['Admin']);

$v = ['username' => '', 'email' => '', 'role' => 'Customer', 'status' => 'Active'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors['form'] = 'The form expired. Please submit it again.';
    }
    [$v, $accountErrors] = user_validate_account($_POST, null, $actor);
    [$hash, $passwordErrors] = user_validate_password($_POST, $v['username'], false);
    $errors += $accountErrors + $passwordErrors;
    if (!$errors) {
        db()->prepare('INSERT INTO users (username, email, password_hash, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$v['username'], $v['email'], $hash, $v['role'], $v['status'], date('Y-m-d H:i:s')]);
        $id = (int) db()->lastInsertId();
        flash('Account ' . $v['username'] . ' created.');
        redirect('view.php?id=' . $id);
    }
}

page_start('Add user', 'Admin');
?>
<div class="breadcrumbs"><a href="../index.php">Admin</a> / <a href="index.php">Users</a> / Add user</div>
<div class="page-heading"><div><span class="eyebrow">UC-U01 / ADD USER</span><h1>Add user account</h1>
  <p>Create a sign-in account and choose its role.</p></div></div>
<div class="form-layout">
  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><div class="notice error" role="alert"><?= h($errors['form']) ?></div><?php endif; ?>
    <?= error_summary(array_diff_key($errors, ['form' => 1])) ?>
    <fieldset><legend>Account</legend><div class="form-grid">
      <div class="field"><label for="username">Username <span class="required">(required)</span></label>
        <input id="username" name="username" maxlength="40" required autocomplete="off" value="<?= h($v['username']) ?>"<?= invalid_attr($errors, 'username') ?>>
        <small>3 to 40 letters, numbers, periods, underscores, or hyphens.</small><?= field_error($errors, 'username') ?></div>
      <div class="field"><label for="email">Email <span class="required">(required)</span></label>
        <input id="email" name="email" type="email" maxlength="120" required autocomplete="off" value="<?= h($v['email']) ?>"<?= invalid_attr($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?></div>
      <div class="field"><label for="role">Role <span class="required">(required)</span></label>
        <select id="role" name="role"<?= invalid_attr($errors, 'role') ?>><?= options_html(KF_ROLES, $v['role']) ?></select><?= field_error($errors, 'role') ?></div>
      <div class="field"><label for="status">Status</label>
        <select id="status" name="status"<?= invalid_attr($errors, 'status') ?>><?= options_html(['Active', 'Disabled'], $v['status']) ?></select><?= field_error($errors, 'status') ?></div>
    </div></fieldset>
    <fieldset><legend>Password</legend><div class="form-grid">
      <div class="field"><label for="password">Temporary password <span class="required">(required)</span></label>
        <input id="password" name="password" type="password" minlength="<?= PASSWORD_MIN ?>" maxlength="<?= PASSWORD_MAX ?>" required autocomplete="new-password"<?= invalid_attr($errors, 'password') ?>>
        <small>At least <?= PASSWORD_MIN ?> characters, not the same as the username.</small><?= field_error($errors, 'password') ?></div>
      <div class="field"><label for="password_confirm">Confirm password <span class="required">(required)</span></label>
        <input id="password_confirm" name="password_confirm" type="password" maxlength="<?= PASSWORD_MAX ?>" required autocomplete="new-password"<?= invalid_attr($errors, 'password_confirm') ?>>
        <?= field_error($errors, 'password_confirm') ?></div>
    </div></fieldset>
    <div class="form-footer"><button class="primary" type="submit">Create account</button><a class="btn" href="index.php">Cancel</a></div>
  </form>
  <aside class="panel aside"><span class="eyebrow">ROLES</span><h2>What each role can do</h2><ul>
    <li><strong>Admin:</strong> everything, including user management and the sales report.</li>
    <li><strong>Employee:</strong> products, raw materials, and the employee directory.</li>
    <li><strong>Customer:</strong> the public catalog and their own orders.</li>
    <li>To add a staff member with their employee details in one step, use <a href="../../employees/create.php">Add employee</a> instead.</li>
  </ul></aside>
</div>
<?php page_end('User Management'); ?>
