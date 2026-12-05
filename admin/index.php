<?php
/** Admin start page: quick counts and links to the admin-only and staff areas. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/layout.php';
$user = require_role(['Admin']);

$stats = db()->query(
    "SELECT (SELECT COUNT(*) FROM users) AS users,
            (SELECT COUNT(*) FROM users WHERE status = 'Disabled') AS disabled,
            (SELECT COUNT(*) FROM employees) AS employees,
            (SELECT COUNT(*) FROM raw_materials WHERE status = 'Active' AND quantity_on_hand <= reorder_level) AS low_stock,
            (SELECT COALESCE(SUM(l.quantity * l.unit_price), 0) FROM order_lines l JOIN orders o ON o.order_id = l.order_id
              WHERE o.status IN ('Paid', 'Shipped', 'Delivered') AND date(o.order_date) >= date('now', 'localtime', '-30 days')) AS sales_30"
)->fetch();

page_start('Admin', 'Admin');
?>
<div class="page-heading"><div><span class="eyebrow">ADMIN</span><h1>Welcome, <?= h(strtok($user['display_name'], ' ')) ?></h1>
  <p>Manage accounts and staff, and review sales.</p></div></div>
<?= flash_html() ?>
<div class="cards">
  <article class="card"><span class="num">USERS</span><h2><?= (int) $stats['users'] ?> accounts</h2>
    <p><?= (int) $stats['disabled'] ?> disabled. Add accounts, change roles, reset passwords, and disable access.</p>
    <a href="users/index.php">Manage users →</a></article>
  <article class="card"><span class="num">SALES</span><h2><?= money($stats['sales_30']) ?></h2>
    <p>Gross sales in the last 30 days. Net sales by period and the most and least popular products.</p>
    <a href="sales-report.php">Open sales report →</a></article>
  <article class="card"><span class="num">EMPLOYEES</span><h2><?= (int) $stats['employees'] ?> employees</h2>
    <p>Staff records, positions, training, and the products each person is responsible for.</p>
    <a href="../employees/index.php">Open employees →</a></article>
</div>
<p class="notice<?= (int) $stats['low_stock'] ? ' warn' : '' ?>" style="margin-top:24px">
  <?= (int) $stats['low_stock'] ?> active raw material<?= (int) $stats['low_stock'] === 1 ? ' is' : 's are' ?> at or below the reorder level.
  <a href="../materials/index.php?stock=low">Review low stock</a></p>
<?php page_end('Admin'); ?>
