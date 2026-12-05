<?php
/** UC-E02 Read one employee: details, account, training records, and the products they are responsible for. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/employees.php';
require_once __DIR__ . '/../helper/layout.php';
$actor = require_role(KF_STAFF);
$isAdmin = $actor['role'] === 'Admin';

$id = id_param();
$e = $id ? employee_find($id) : null;

page_start('Employee details', 'Employees');
echo '<div class="breadcrumbs"><a href="index.php">Employees</a> / Employee details</div>';
if (!$e) {
    http_response_code(404);
    echo '<div class="notice error" role="alert">Employee not found. <a href="index.php">Return to Employees</a>.</div>';
    page_end('Employees');
    exit;
}
$training = db()->prepare('SELECT training_name, completed_date FROM employee_training WHERE employee_id = ? ORDER BY completed_date DESC');
$training->execute([$id]);
$training = $training->fetchAll();
$products = db()->prepare('SELECT product_id, product_name, ski_type, status FROM products WHERE responsible_employee_id = ? ORDER BY product_name');
$products->execute([$id]);
$products = $products->fetchAll();
$name = $e['first_name'] . ' ' . $e['last_name'];
?>
<?= flash_html() ?>
<div class="page-heading">
  <div><span class="eyebrow"><?= employee_code($id) ?> / EMPLOYEE</span><h1><?= h($name) ?></h1>
    <p><?= h($e['position']) ?> &nbsp; <?= status_badge($e['status']) ?></p></div>
  <?php if ($isAdmin): ?><div class="actions"><a class="btn primary" href="edit.php?id=<?= $id ?>">Edit or add training</a></div><?php endif; ?>
</div>
<div class="details">
  <section class="panel"><h2 class="section-title">Employee information</h2><dl>
    <div><dt>Employee ID</dt><dd><?= employee_code($id) ?></dd></div>
    <div><dt>Position</dt><dd><?= h($e['position']) ?></dd></div>
    <div><dt>Hire date</dt><dd><?= h(nice_date($e['hire_date'])) ?> <small>(<?= h(tenure($e['hire_date'])) ?>)</small></dd></div>
    <div><dt>Role</dt><dd><?= h($e['role']) ?></dd></div>
    <?php if ($isAdmin): ?>
      <div><dt>Username</dt><dd><?= h($e['username']) ?></dd></div>
      <div><dt>Email</dt><dd><?= h($e['email']) ?></dd></div>
    <?php endif; ?>
  </dl></section>
  <aside class="panel"><span class="eyebrow">WORK HISTORY</span>
    <p><strong><?= (int) $e['product_count'] ?></strong> product(s) responsible for<br>
       <strong><?= (int) $e['adjustment_count'] ?></strong> stock adjustment(s) recorded<br>
       <strong><?= (int) $e['order_count'] ?></strong> order(s) handled</p>
    <?php if ($isAdmin): ?><p><a href="../admin/users/view.php?id=<?= (int) $e['user_id'] ?>">Manage sign-in account</a></p><?php endif; ?>
  </aside>
</div>
<div class="details" style="margin-top:24px">
  <section class="panel"><h2 class="section-title">Training records</h2>
    <div class="table-wrap"><table>
      <caption class="visually-hidden">Training completed by <?= h($name) ?></caption>
      <thead><tr><th scope="col">Training</th><th scope="col">Completed</th></tr></thead>
      <tbody>
      <?php foreach ($training as $t): ?><tr><td><?= h($t['training_name']) ?></td><td><?= h(nice_date($t['completed_date'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$training): ?><tr><td colspan="2" class="muted">No training recorded yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <section class="panel"><h2 class="section-title">Responsible for</h2>
    <?php if ($products): ?><ul class="plain-list"><?php foreach ($products as $p): ?>
      <li><?= h($p['product_name']) ?> <span class="muted">/ <?= product_code($p['product_id']) ?> · <?= h($p['ski_type']) ?><?= $p['status'] === 'Inactive' ? ' · inactive' : '' ?></span></li>
    <?php endforeach; ?></ul>
    <?php else: ?><p class="muted">No products assigned.</p><?php endif; ?>
  </section>
</div>
<?php if ($isAdmin): $policy = employee_removal_policy($e, $actor); ?>
<section class="panel danger-zone"><h2 class="section-title">Remove or disable</h2>
  <p><?= h($policy['text']) ?></p>
  <div class="actions">
    <?php if ($policy['kind'] !== 'blocked'): ?>
      <a class="btn <?= $policy['kind'] === 'delete' ? 'danger' : '' ?>" href="delete.php?id=<?= $id ?>"><?= $policy['kind'] === 'delete' ? 'Delete employee' : 'Review removal options' ?></a>
    <?php endif; ?>
    <a class="btn" href="index.php">Back to employees</a>
  </div>
</section>
<?php endif; ?>
<?php page_end('Employees'); ?>
