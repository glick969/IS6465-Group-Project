<?php
/** UC-U02 Read user accounts (Admin only): search and filter by role and status. */
declare(strict_types=1);
require_once __DIR__ . '/../../helper/users.php';
require_once __DIR__ . '/../../helper/layout.php';
require_role(['Admin']);

$q      = clean_text($_GET['q'] ?? '', 80);
$role   = in_array($_GET['role'] ?? '', KF_ROLES, true) ? $_GET['role'] : '';
$status = in_array($_GET['status'] ?? '', ['Active', 'Disabled'], true) ? $_GET['status'] : '';

$where = [];
$args = [];
if ($q !== '') {
    $where[] = "(u.username LIKE ? ESCAPE '\\' OR u.email LIKE ? ESCAPE '\\'
                 OR COALESCE(e.first_name || ' ' || e.last_name, c.first_name || ' ' || c.last_name, '') LIKE ? ESCAPE '\\')";
    array_push($args, like_pattern($q), like_pattern($q), like_pattern($q));
}
if ($role !== '') { $where[] = 'u.role = ?'; $args[] = $role; }
if ($status !== '') { $where[] = 'u.status = ?'; $args[] = $status; }

$stmt = db()->prepare(
    "SELECT u.user_id, u.username, u.email, u.role, u.status, u.last_login, u.locked_until,
            COALESCE(e.first_name || ' ' || e.last_name, c.first_name || ' ' || c.last_name) AS profile_name,
            e.employee_id, c.customer_id
       FROM users u
       LEFT JOIN employees e ON e.user_id = u.user_id
       LEFT JOIN customers c ON c.user_id = u.user_id"
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
    " ORDER BY CASE u.role WHEN 'Admin' THEN 1 WHEN 'Employee' THEN 2 ELSE 3 END, u.username"
);
$stmt->execute($args);
$rows = $stmt->fetchAll();
$counts = db()->query("SELECT COUNT(*) AS total, SUM(role = 'Admin') AS admins, SUM(role = 'Employee') AS employees,
                              SUM(role = 'Customer') AS customers, SUM(status = 'Disabled') AS disabled FROM users")->fetch();
$filtered = $q !== '' || $role !== '' || $status !== '';

page_start('User management', 'Admin');
?>
<div class="breadcrumbs"><a href="../index.php">Admin</a> / Users</div>
<div class="page-heading">
  <div><span class="eyebrow">UC-U02 / ADMIN</span><h1>User management</h1>
    <p>Sign-in accounts and their roles. Only administrators can see this page.</p></div>
  <a class="btn primary" href="create.php">+ Add user</a>
</div>
<?= flash_html() ?>
<div class="metrics">
  <div class="metric"><b><?= (int) $counts['total'] ?></b><span>Accounts · <?= (int) $counts['disabled'] ?> disabled</span></div>
  <div class="metric"><b><?= (int) $counts['admins'] ?> / <?= (int) $counts['employees'] ?></b><span>Admins / employees</span></div>
  <div class="metric"><b><?= (int) $counts['customers'] ?></b><span>Customer accounts</span></div>
</div>
<form class="toolbar" method="get" role="search" aria-label="Search users">
  <div class="field search"><label for="q">Search by username, name, or email</label>
    <input id="q" name="q" type="search" value="<?= h($q) ?>" placeholder="e.g. bsmith or Jones"></div>
  <div class="field"><label for="role">Role</label><select id="role" name="role"><?= options_html(KF_ROLES, $role, 'All roles') ?></select></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><?= options_html(['Active', 'Disabled'], $status, 'All statuses') ?></select></div>
  <button type="submit" class="primary">Apply</button>
  <?php if ($filtered): ?><a class="btn" href="index.php">Clear filters</a><?php endif; ?>
</form>
<p class="muted" role="status"><?= count($rows) ?> of <?= (int) $counts['total'] ?> accounts</p>
<div class="table-wrap"><table>
  <caption>User accounts</caption>
  <thead><tr><th scope="col">User</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th>
    <th scope="col">Last sign-in</th><th scope="col">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $u): $id = (int) $u['user_id']; ?>
    <tr>
      <td><strong><?= h($u['username']) ?></strong><small><?= $u['profile_name'] ? h($u['profile_name']) : 'No linked profile' ?></small></td>
      <td><?= h($u['email']) ?></td>
      <td><?= h($u['role']) ?></td>
      <td><?= status_badge_user($u) ?></td>
      <td><?= $u['last_login'] ? h(nice_date($u['last_login'], true)) : '<span class="muted">Never</span>' ?></td>
      <td><div class="row-actions">
        <a href="view.php?id=<?= $id ?>">View<span class="visually-hidden"> <?= h($u['username']) ?></span></a>
        <a href="edit.php?id=<?= $id ?>">Edit<span class="visually-hidden"> <?= h($u['username']) ?></span></a>
        <a href="delete.php?id=<?= $id ?>">Remove<span class="visually-hidden"> <?= h($u['username']) ?></span></a>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php if (!$rows): ?><div class="empty"><h2>No matching accounts</h2><p>Try another search, role, or status.</p><a class="btn" href="index.php">Clear filters</a></div><?php endif; ?>
</div>
<?php page_end('User Management'); ?>
