<?php
/** UC-E03 Update employee (Admin only): employee details under the same ID, and new training records. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/employees.php';
require_once __DIR__ . '/../helper/layout.php';
require_role(['Admin']);

$id = id_param();
$e = $id ? employee_find($id) : null;
if (!$e) {
    page_start('Edit employee', 'Employees');
    http_response_code(404);
    echo '<div class="notice error" role="alert">Employee not found. <a href="index.php">Return to Employees</a>.</div>';
    page_end('Employees');
    exit;
}
$v = $e;
$t = ['training_name' => '', 'completed_date' => today()];
$errors = [];
$tErrors = [];
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    $errors['form'] = 'The form expired. Please submit it again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'details') {
    [$clean, $errors] = employee_validate($_POST);
    $v = array_merge($v, $clean);
    if (!$errors) {
        db()->prepare('UPDATE employees SET first_name = ?, last_name = ?, position = ?, hire_date = ? WHERE employee_id = ?')
            ->execute([$clean['first_name'], $clean['last_name'], $clean['position'], $clean['hire_date'], $id]);
        flash('Employee details saved.');
        redirect('view.php?id=' . $id);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'training') {
    $t = ['training_name' => clean_text($_POST['training_name'] ?? '', 80), 'completed_date' => clean_text($_POST['completed_date'] ?? '', 10)];
    if ($t['training_name'] === '') {
        $tErrors['training_name'] = 'Enter the training name.';
    }
    if (!is_date($t['completed_date']) || $t['completed_date'] > today() || $t['completed_date'] < $e['hire_date']) {
        $tErrors['completed_date'] = 'Enter a completion date between the hire date and today.';
    }
    if (!$tErrors) {
        db()->prepare('INSERT INTO employee_training (employee_id, training_name, completed_date) VALUES (?, ?, ?)')
            ->execute([$id, $t['training_name'], $t['completed_date']]);
        flash('Training record added: ' . $t['training_name'] . '.');
        redirect('view.php?id=' . $id);
    }
}

page_start('Edit employee', 'Employees');
?>
<div class="breadcrumbs"><a href="index.php">Employees</a> / <a href="view.php?id=<?= $id ?>"><?= h($e['first_name'] . ' ' . $e['last_name']) ?></a> / Edit</div>
<div class="page-heading"><div><span class="eyebrow">UC-E03 / <?= employee_code($id) ?></span><h1>Edit employee</h1>
  <p>Update employee details, or record completed training.</p></div></div>
<?php if (isset($errors['form'])): ?><div class="notice error" role="alert"><?= h($errors['form']) ?></div><?php endif; ?>
<div class="form-layout">
  <div class="stack">
    <form method="post" class="panel" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="details">
      <?= error_summary(array_diff_key($errors, ['form' => 1])) ?>
      <fieldset><legend>Employee information</legend><div class="form-grid">
        <div class="field"><label for="first_name">First name <span class="required">(required)</span></label>
          <input id="first_name" name="first_name" maxlength="40" required value="<?= h($v['first_name']) ?>"<?= invalid_attr($errors, 'first_name') ?>><?= field_error($errors, 'first_name') ?></div>
        <div class="field"><label for="last_name">Last name <span class="required">(required)</span></label>
          <input id="last_name" name="last_name" maxlength="40" required value="<?= h($v['last_name']) ?>"<?= invalid_attr($errors, 'last_name') ?>><?= field_error($errors, 'last_name') ?></div>
        <div class="field"><label for="position">Position <span class="required">(required)</span></label>
          <input id="position" name="position" maxlength="60" required value="<?= h($v['position']) ?>"<?= invalid_attr($errors, 'position') ?>><?= field_error($errors, 'position') ?></div>
        <div class="field"><label for="hire_date">Hire date <span class="required">(required)</span></label>
          <input id="hire_date" name="hire_date" type="date" max="<?= h(today()) ?>" required value="<?= h($v['hire_date']) ?>"<?= invalid_attr($errors, 'hire_date') ?>><?= field_error($errors, 'hire_date') ?></div>
      </div></fieldset>
      <div class="form-footer"><button class="primary" type="submit">Save details</button><a class="btn" href="view.php?id=<?= $id ?>">Cancel</a></div>
    </form>
    <form method="post" class="panel" novalidate aria-labelledby="training-title">
      <?= csrf_field() ?><input type="hidden" name="action" value="training">
      <h2 id="training-title" class="section-title">Add a training record</h2>
      <?= error_summary($tErrors) ?>
      <div class="form-grid">
        <div class="field"><label for="training_name">Training <span class="required">(required)</span></label>
          <input id="training_name" name="training_name" maxlength="80" list="courses" value="<?= h($t['training_name']) ?>"<?= invalid_attr($tErrors, 'training_name') ?>>
          <datalist id="courses"><option value="Carbon layup safety"><option value="Hydraulic press operation"><option value="Epoxy handling and PPE">
            <option value="Base grinding"><option value="Quality inspection standards"><option value="Inventory adjustment procedures"></datalist>
          <?= field_error($tErrors, 'training_name') ?></div>
        <div class="field"><label for="completed_date">Completed on <span class="required">(required)</span></label>
          <input id="completed_date" name="completed_date" type="date" min="<?= h($e['hire_date']) ?>" max="<?= h(today()) ?>" value="<?= h($t['completed_date']) ?>"<?= invalid_attr($tErrors, 'completed_date') ?>>
          <?= field_error($tErrors, 'completed_date') ?></div>
      </div>
      <div class="form-footer"><button class="primary" type="submit">Add training</button></div>
    </form>
  </div>
  <aside class="panel aside"><span class="eyebrow">ACCOUNT</span><h2><?= h($e['username']) ?> · <?= h($e['role']) ?></h2><ul>
    <li>The employee ID cannot be changed.</li>
    <li>Change the role, email, or password, or disable sign-in, in <a href="../admin/users/edit.php?id=<?= (int) $e['user_id'] ?>">user management</a>.</li>
    <li>Training records verify that the employee is trained for their work.</li>
  </ul></aside>
</div>
<?php page_end('Employees'); ?>
