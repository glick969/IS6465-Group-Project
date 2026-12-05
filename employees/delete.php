<?php
/**
 * UC-E04 Delete employee or disable their sign-in (Admin only).
 * Employees with work history are kept for traceability; only their sign-in is disabled.
 */
declare(strict_types=1);
require_once __DIR__ . '/../helper/employees.php';
require_once __DIR__ . '/../helper/layout.php';
$actor = require_role(['Admin']);

$id = id_param();
$e = $id ? employee_find($id) : null;
$error = '';

if ($e && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_valid()) {
        $error = 'The form expired. Please try again.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $fresh = employee_find($id);
        $policy = $fresh ? employee_removal_policy($fresh, $actor) : null;
        $name = $fresh ? $fresh['first_name'] . ' ' . $fresh['last_name'] : '';
        if ($action === 'delete' && $policy && $policy['kind'] === 'delete') {
            $pdo->prepare('DELETE FROM employee_training WHERE employee_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM employees WHERE employee_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$fresh['user_id']]);
            $pdo->commit();
            flash('Employee ' . employee_code($id) . ' (' . $name . ') and their sign-in account were deleted.');
            redirect('index.php');
        }
        if ($action === 'disable' && $policy && $policy['kind'] === 'disable' && $fresh['status'] === 'Active') {
            $pdo->prepare("UPDATE users SET status = 'Disabled' WHERE user_id = ?")->execute([$fresh['user_id']]);
            $pdo->commit();
            flash($name . '’s sign-in was disabled. The employee record and work history were kept.');
            redirect('view.php?id=' . $id);
        }
        $pdo->rollBack();
        $error = 'That change is not allowed for this employee. Review the options below.';
        $e = $fresh;
    }
}

page_start('Remove employee', 'Employees');
echo '<div class="breadcrumbs"><a href="index.php">Employees</a> / Remove employee</div>';
if (!$e) {
    http_response_code(404);
    echo '<div class="notice error" role="alert">Employee not found. <a href="index.php">Return to Employees</a>.</div>';
    page_end('Employees');
    exit;
}
$policy = employee_removal_policy($e, $actor);
?>
<div class="page-heading"><div><span class="eyebrow">UC-E04 / <?= employee_code($id) ?></span><h1>Remove employee</h1>
  <p>Check the employee’s work history before making a change.</p></div></div>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="panel">
  <h2><?= h($e['first_name'] . ' ' . $e['last_name']) ?> <span class="muted">/ <?= employee_code($id) ?></span></h2>
  <p><?= h($e['position']) ?> · <?= h($e['role']) ?> · sign-in <?= h(strtolower($e['status'])) ?></p>
  <div class="notice <?= $policy['kind'] === 'delete' ? 'error' : '' ?>"><strong><?= h($policy['title']) ?></strong><p><?= h($policy['text']) ?></p></div>
  <?php if ($policy['kind'] === 'disable' && $e['status'] === 'Disabled'): ?><p>This employee’s sign-in is already disabled. No change is needed.</p><?php endif; ?>
  <form method="post" class="actions">
    <?= csrf_field() ?>
    <?php if ($policy['kind'] === 'delete'): ?>
      <button class="danger" type="submit" name="action" value="delete">Confirm delete</button>
    <?php else: ?>
      <button type="button" disabled>Delete unavailable</button>
      <?php if ($policy['kind'] === 'disable' && $e['status'] === 'Active'): ?>
        <button class="primary" type="submit" name="action" value="disable">Confirm disable sign-in</button>
      <?php endif; ?>
    <?php endif; ?>
    <a class="btn" href="view.php?id=<?= $id ?>">Cancel and keep employee</a>
  </form>
  <p><small>No change happens until you confirm.</small></p>
</section>
<?php page_end('Employees'); ?>
