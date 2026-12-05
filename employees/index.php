<?php
/** UC-E02 Read employees (Admin and Employee): directory with search and role filter. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/employees.php';
require_once __DIR__ . '/../helper/layout.php';
$user = require_role(KF_STAFF);
$isAdmin = $user['role'] === 'Admin';

$q    = clean_text($_GET['q'] ?? '', 80);
$role = in_array($_GET['role'] ?? '', KF_STAFF, true) ? $_GET['role'] : '';

$where = [];
$args = [];
if ($q !== '') {
    $where[] = "(e.first_name || ' ' || e.last_name LIKE ? ESCAPE '\\' OR e.position LIKE ? ESCAPE '\\')";
    array_push($args, like_pattern($q), like_pattern($q));
}
if ($role !== '') { $where[] = 'u.role = ?'; $args[] = $role; }

$stmt = db()->prepare(
    "SELECT e.employee_id, e.first_name, e.last_name, e.position, e.hire_date, u.role, u.status,
            (SELECT COUNT(*) FROM employee_training t WHERE t.employee_id = e.employee_id) AS training_count,
            (SELECT COUNT(*) FROM products p WHERE p.responsible_employee_id = e.employee_id) AS product_count
       FROM employees e JOIN users u ON u.user_id = e.user_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY e.last_name, e.first_name'
);
$stmt->execute($args);
$rows = $stmt->fetchAll();
$total = (int) db()->query('SELECT COUNT(*) FROM employees')->fetchColumn();

page_start('Employees', 'Employees');
?>
<div class="page-heading">
  <div><span class="eyebrow">UC-E02 / STAFF</span><h1>Employees</h1>
    <p>Workshop staff, their positions, training, and the products they are responsible for.</p></div>
  <?php if ($isAdmin): ?><a class="btn primary" href="create.php">+ Add employee</a><?php endif; ?>
</div>
<?= flash_html() ?>
<form class="toolbar" method="get" role="search" aria-label="Search employees">
  <div class="field search"><label for="q">Search by name or position</label>
    <input id="q" name="q" type="search" value="<?= h($q) ?>" placeholder="e.g. Morgan or Technician"></div>
  <div class="field"><label for="role">Role</label><select id="role" name="role"><?= options_html(KF_STAFF, $role, 'All roles') ?></select></div>
  <button type="submit" class="primary">Apply</button>
  <?php if ($q !== '' || $role !== ''): ?><a class="btn" href="index.php">Clear filters</a><?php endif; ?>
</form>
<p class="muted" role="status"><?= count($rows) ?> of <?= $total ?> employees</p>
<div class="table-wrap"><table>
  <caption>Employee directory</caption>
  <thead><tr><th scope="col">Employee</th><th scope="col">Position</th><th scope="col">Hired</th><th scope="col">Role</th>
    <th scope="col">Training</th><th scope="col">Products</th><th scope="col">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $e): $id = (int) $e['employee_id']; $name = $e['first_name'] . ' ' . $e['last_name']; ?>
    <tr>
      <td><strong><?= h($name) ?></strong><small><?= employee_code($id) ?><?= $e['status'] === 'Disabled' ? ' · sign-in disabled' : '' ?></small></td>
      <td><?= h($e['position']) ?></td>
      <td><?= h(nice_date($e['hire_date'])) ?></td>
      <td><?= h($e['role']) ?></td>
      <td><?= (int) $e['training_count'] ?></td>
      <td><?= (int) $e['product_count'] ?></td>
      <td><div class="row-actions">
        <a href="view.php?id=<?= $id ?>">View<span class="visually-hidden"> <?= h($name) ?></span></a>
        <?php if ($isAdmin): ?>
          <a href="edit.php?id=<?= $id ?>">Edit<span class="visually-hidden"> <?= h($name) ?></span></a>
          <a href="delete.php?id=<?= $id ?>">Remove<span class="visually-hidden"> <?= h($name) ?></span></a>
        <?php endif; ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$rows): ?><div class="empty"><h2>No matching employees</h2><p>Try another name, position, or role.</p><a class="btn" href="index.php">Clear filters</a></div><?php endif; ?>
</div>
<?php if (!$isAdmin): ?><p class="muted"><small>Only administrators can add, edit, or remove employees.</small></p><?php endif; ?>
<?php page_end('Employees'); ?>
