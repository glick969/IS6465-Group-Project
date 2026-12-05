<?php
/** UC-E01 Create employee (Admin only). Creates the employee record and its sign-in account in one transaction. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/employees.php';
require_once __DIR__ . '/../helper/layout.php';
$actor = require_role(['Admin']);

$v = ['first_name' => '', 'last_name' => '', 'position' => '', 'hire_date' => today(),
      'username' => '', 'email' => '', 'role' => 'Employee', 'status' => 'Active'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors['form'] = 'The form expired. Please submit it again.';
    }
    [$emp, $empErrors] = employee_validate($_POST);
    [$acct, $acctErrors] = user_validate_account($_POST + ['status' => 'Active'], null, $actor);
    if (!isset($acctErrors['role']) && !in_array($acct['role'], KF_STAFF, true)) {
        $acctErrors['role'] = 'Employees must have the Admin or Employee role.';
    }
    [$hash, $pwErrors] = user_validate_password($_POST, $acct['username'], false);
    $errors += $empErrors + $acctErrors + $pwErrors;
    $v = array_merge($v, $emp, $acct);

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO users (username, email, password_hash, role, status, created_at) VALUES (?, ?, ?, ?, 'Active', ?)")
                ->execute([$acct['username'], $acct['email'], $hash, $acct['role'], date('Y-m-d H:i:s')]);
            $userId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO employees (user_id, first_name, last_name, position, hire_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$userId, $emp['first_name'], $emp['last_name'], $emp['position'], $emp['hire_date']]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
            flash('Employee ' . employee_code($id) . ' added with sign-in ' . $acct['username'] . '.');
            redirect('view.php?id=' . $id);
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors['form'] = 'The employee could not be saved. Check the values and try again.';
        }
    }
}

page_start('Add employee', 'Employees');
?>
<div class="breadcrumbs"><a href="index.php">Employees</a> / Add employee</div>
<div class="page-heading"><div><span class="eyebrow">UC-E01 / ADD EMPLOYEE</span><h1>Add employee</h1>
  <p>Create the employee record and their sign-in account together.</p></div></div>
<div class="form-layout">
  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><div class="notice error" role="alert"><?= h($errors['form']) ?></div><?php endif; ?>
    <?= error_summary(array_diff_key($errors, ['form' => 1])) ?>
    <fieldset><legend>Employee</legend><div class="form-grid">
      <div class="field"><label for="first_name">First name <span class="required">(required)</span></label>
        <input id="first_name" name="first_name" maxlength="40" required value="<?= h($v['first_name']) ?>"<?= invalid_attr($errors, 'first_name') ?>><?= field_error($errors, 'first_name') ?></div>
      <div class="field"><label for="last_name">Last name <span class="required">(required)</span></label>
        <input id="last_name" name="last_name" maxlength="40" required value="<?= h($v['last_name']) ?>"<?= invalid_attr($errors, 'last_name') ?>><?= field_error($errors, 'last_name') ?></div>
      <div class="field"><label for="position">Position <span class="required">(required)</span></label>
        <input id="position" name="position" maxlength="60" required value="<?= h($v['position']) ?>"<?= invalid_attr($errors, 'position') ?>><?= field_error($errors, 'position') ?></div>
      <div class="field"><label for="hire_date">Hire date <span class="required">(required)</span></label>
        <input id="hire_date" name="hire_date" type="date" max="<?= h(today()) ?>" required value="<?= h($v['hire_date']) ?>"<?= invalid_attr($errors, 'hire_date') ?>><?= field_error($errors, 'hire_date') ?></div>
    </div></fieldset>
    <fieldset><legend>Sign-in account</legend><div class="form-grid">
      <div class="field"><label for="username">Username <span class="required">(required)</span></label>
        <input id="username" name="username" maxlength="40" required autocomplete="off" value="<?= h($v['username']) ?>"<?= invalid_attr($errors, 'username') ?>>
        <small>For example, first initial and last name.</small><?= field_error($errors, 'username') ?></div>
      <div class="field"><label for="email">Work email <span class="required">(required)</span></label>
        <input id="email" name="email" type="email" maxlength="120" required autocomplete="off" value="<?= h($v['email']) ?>"<?= invalid_attr($errors, 'email') ?>><?= field_error($errors, 'email') ?></div>
      <div class="field"><label for="role">Role</label>
        <select id="role" name="role"<?= invalid_attr($errors, 'role') ?>><?= options_html(KF_STAFF, $v['role']) ?></select><?= field_error($errors, 'role') ?></div>
      <div class="field"></div>
      <div class="field"><label for="password">Temporary password <span class="required">(required)</span></label>
        <input id="password" name="password" type="password" maxlength="<?= PASSWORD_MAX ?>" required autocomplete="new-password"<?= invalid_attr($errors, 'password') ?>>
        <small>At least <?= PASSWORD_MIN ?> characters.</small><?= field_error($errors, 'password') ?></div>
      <div class="field"><label for="password_confirm">Confirm password <span class="required">(required)</span></label>
        <input id="password_confirm" name="password_confirm" type="password" maxlength="<?= PASSWORD_MAX ?>" required autocomplete="new-password"<?= invalid_attr($errors, 'password_confirm') ?>><?= field_error($errors, 'password_confirm') ?></div>
    </div></fieldset>
    <div class="form-footer"><button class="primary" type="submit">Add employee</button><a class="btn" href="index.php">Cancel</a></div>
  </form>
  <aside class="panel aside"><span class="eyebrow">BEFORE YOU SAVE</span><h2>One record, one account</h2><ul>
    <li>Employee IDs are assigned automatically (E01, E02, ...).</li>
    <li>The employee and their sign-in are saved together; if either fails, neither is saved.</li>
    <li>Employees can be Admin or Employee; customer accounts are managed separately.</li>
    <li>Add training records after saving, from the employee's edit page.</li>
  </ul></aside>
</div>
<?php page_end('Employees'); ?>
