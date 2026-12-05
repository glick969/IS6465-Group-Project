<?php
/** UC-U03 Update user account (Admin only): details, role, status, password reset, and sign-in unlock. */
declare(strict_types=1);
require_once __DIR__ . '/../../helper/users.php';
require_once __DIR__ . '/../../helper/layout.php';
$actor = require_role(['Admin']);

$id = id_param();
$u = $id ? user_find($id) : null;
if (!$u) {
    page_start('Edit user', 'Admin');
    http_response_code(404);
    echo '<div class="notice error" role="alert">User not found. <a href="index.php">Return to Users</a>.</div>';
    page_end('User Management');
    exit;
}
$self = (int) $u['user_id'] === (int) $actor['user_id'];
$v = ['username' => $u['username'], 'email' => $u['email'], 'role' => $u['role'], 'status' => $u['status']];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors['form'] = 'The form expired. Please submit it again.';
    }
    [$v, $accountErrors] = user_validate_account($_POST, $u, $actor);
    [$hash, $passwordErrors] = user_validate_password($_POST, $v['username'], true);
    $errors += $accountErrors + $passwordErrors;
    if (!$errors) {
        $unlock = ($_POST['unlock'] ?? '') === '1';
        db()->prepare('UPDATE users SET username = ?, email = ?, role = ?, status = ?,
                              password_hash = COALESCE(?, password_hash),
                              failed_attempts = CASE WHEN ? THEN 0 ELSE failed_attempts END,
                              locked_until = CASE WHEN ? THEN NULL ELSE locked_until END
                        WHERE user_id = ?')
            ->execute([$v['username'], $v['email'], $v['role'], $v['status'], $hash, (int) $unlock, (int) $unlock, $id]);
        $note = $hash ? ' New password set.' : '';
        flash('Account ' . $v['username'] . ' saved.' . $note);
        redirect('view.php?id=' . $id);
    }
}

page_start('Edit user', 'Admin');
?>
<div class="breadcrumbs"><a href="../index.php">Admin</a> / <a href="index.php">Users</a> / <a href="view.php?id=<?= $id ?>"><?= h($u['username']) ?></a> / Edit</div>
<div class="page-heading"><div><span class="eyebrow">UC-U03 / USER <?= $id ?></span><h1>Edit user account</h1>
  <p><?= $self ? 'This is your own account: you cannot change its role or disable it.' : 'Update sign-in details, role, or status.' ?></p></div></div>
<div class="form-layout">
  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><div class="notice error" role="alert"><?= h($errors['form']) ?></div><?php endif; ?>
    <?= error_summary(array_diff_key($errors, ['form' => 1])) ?>
    <fieldset><legend>Account</legend><div class="form-grid">
      <div class="field"><label for="username">Username <span class="required">(required)</span></label>
        <input id="username" name="username" maxlength="40" required value="<?= h($v['username']) ?>"<?= invalid_attr($errors, 'username') ?>><?= field_error($errors, 'username') ?></div>
      <div class="field"><label for="email">Email <span class="required">(required)</span></label>
        <input id="email" name="email" type="email" maxlength="120" required value="<?= h($v['email']) ?>"<?= invalid_attr($errors, 'email') ?>><?= field_error($errors, 'email') ?></div>
      <div class="field"><label for="role">Role</label>
        <select id="role" name="role"<?= invalid_attr($errors, 'role') ?>><?= options_html(KF_ROLES, $v['role']) ?></select>
        <?php if ($u['employee_id'] || $u['customer_id']): ?><small>Linked to a<?= $u['employee_id'] ? 'n employee' : ' customer' ?> profile.</small><?php endif; ?>
        <?= field_error($errors, 'role') ?></div>
      <div class="field"><label for="status">Status</label>
        <select id="status" name="status"<?= invalid_attr($errors, 'status') ?>><?= options_html(['Active', 'Disabled'], $v['status']) ?></select><?= field_error($errors, 'status') ?></div>
    </div></fieldset>
    <fieldset><legend>Reset password <span class="required">(optional)</span></legend><div class="form-grid">
      <div class="field"><label for="password">New password</label>
        <input id="password" name="password" type="password" maxlength="<?= PASSWORD_MAX ?>" autocomplete="new-password"<?= invalid_attr($errors, 'password') ?>>
        <small>Leave blank to keep the current password.</small><?= field_error($errors, 'password') ?></div>
      <div class="field"><label for="password_confirm">Confirm new password</label>
        <input id="password_confirm" name="password_confirm" type="password" maxlength="<?= PASSWORD_MAX ?>" autocomplete="new-password"<?= invalid_attr($errors, 'password_confirm') ?>>
        <?= field_error($errors, 'password_confirm') ?></div>
    </div></fieldset>
    <?php if ((int) $u['failed_attempts'] > 0 || user_is_locked($u)): ?>
      <label class="check"><input type="checkbox" name="unlock" value="1"> Clear <?= (int) $u['failed_attempts'] ?> failed sign-in attempt(s)<?= user_is_locked($u) ? ' and end the sign-in pause' : '' ?></label>
    <?php endif; ?>
    <div class="form-footer"><button class="primary" type="submit">Save account</button><a class="btn" href="view.php?id=<?= $id ?>">Cancel</a></div>
  </form>
  <aside class="panel aside"><span class="eyebrow">SAFEGUARDS</span><h2>Rules for accounts</h2><ul>
    <li>Usernames and emails must be unique.</li>
    <li>You cannot change your own role or disable your own account.</li>
    <li>There must always be at least one active Admin.</li>
    <li>Accounts linked to an employee stay Admin or Employee; accounts linked to a customer stay Customer.</li>
    <li>Disabled accounts are signed out on their next page load.</li>
  </ul></aside>
</div>
<?php page_end('User Management'); ?>
