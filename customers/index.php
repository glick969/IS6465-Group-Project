<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/customers.php';
require_role(KF_STAFF);
$search = clean_text($_GET['q'] ?? null, 100);
$stmt = db()->prepare("SELECT c.customer_id, c.first_name, c.last_name, c.city, c.state, u.username
    FROM customers c JOIN users u ON u.user_id = c.user_id
    WHERE (c.first_name || ' ' || c.last_name) LIKE ? ESCAPE '\\' OR u.username LIKE ? ESCAPE '\\'
    ORDER BY c.last_name, c.first_name, c.customer_id");
$stmt->execute([like_pattern($search), like_pattern($search)]);
$customers = $stmt->fetchAll();
page_start('Customers', 'Customers');
?>
<div class="page-heading"><div><h1>Customers</h1><p>Manage customer profiles and contact information.</p></div><a class="btn primary" href="create.php">Add customer</a></div>
<?= flash_html() ?>
<form class="toolbar" method="get"><label class="field">Search by name or username <input name="q" value="<?= h($search) ?>"></label><button>Search</button><a href="index.php">Clear</a></form>
<div class="table-wrap"><table><caption><?= count($customers) ?> customers</caption><thead><tr><th>Name</th><th>Username</th><th>Location</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($customers as $c): $id = (int) $c['customer_id']; ?>
<tr><td><?= h($c['first_name'] . ' ' . $c['last_name']) ?></td><td><?= h($c['username']) ?></td><td><?= h($c['city'] . ', ' . $c['state']) ?></td>
<td><a href="view.php?id=<?= $id ?>">View</a> · <a href="edit.php?id=<?= $id ?>">Edit</a> · <a href="delete.php?id=<?= $id ?>">Remove</a></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php page_end('Customer Management'); ?>
