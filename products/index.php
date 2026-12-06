<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/products.php';
require_role(KF_STAFF);

$search = clean_text($_GET['q'] ?? null, 80);
$type = clean_text($_GET['type'] ?? null, 20);
$status = clean_text($_GET['status'] ?? null, 20);
$stmt = db()->prepare(
    "SELECT * FROM products
      WHERE (product_name LIKE ? ESCAPE '\\' OR ('P' || product_id) LIKE ? ESCAPE '\\')
        AND (? = '' OR ski_type = ?) AND (? = '' OR status = ?)
      ORDER BY product_id"
);
$stmt->execute([like_pattern($search), like_pattern($search), $type, $type, $status, $status]);
$products = $stmt->fetchAll();
page_start('Products', 'Products');
?>
<div class="page-heading"><div><h1>Products</h1><p>Manage ski specifications, prices, and finished stock.</p></div><a class="btn primary" href="create.php">Add product</a></div>
<?= flash_html() ?>
<form method="get" class="toolbar">
  <label class="field">Search by name or ID <input name="q" value="<?= h($search) ?>"></label>
  <label class="field">Ski type <select name="type"><?= options_html(SKI_TYPES, $type, 'All types') ?></select></label>
  <label class="field">Status <select name="status"><?= options_html(PRODUCT_STATUSES, $status, 'All statuses') ?></select></label>
  <button>Filter</button><a href="index.php">Clear</a>
</form>
<div class="table-wrap"><table><caption><?= count($products) ?> products</caption><thead><tr><th>Product</th><th>Specifications</th><th>Selling price</th><th>Manufacturing cost</th><th>Pairs</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($products as $p): ?>
<tr><td><?= h(product_code($p['product_id'])) ?> · <?= h($p['product_name']) ?></td>
<td><?= h($p['ski_type']) ?> · <?= (int) $p['size_cm'] ?> cm · <?= h($p['construction_makeup']) ?></td>
<td><?= money($p['selling_price']) ?></td><td><?= money($p['manufacturing_cost']) ?></td><td><?= (int) $p['finished_quantity'] ?></td>
<td><?= status_badge($p['status']) ?></td><td><a href="view.php?id=<?= (int) $p['product_id'] ?>">View</a> · <a href="edit.php?id=<?= (int) $p['product_id'] ?>">Edit</a> · <a href="delete.php?id=<?= (int) $p['product_id'] ?>">Remove</a></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php page_end('Product Management'); ?>
