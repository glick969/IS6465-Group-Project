<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/products.php';
require_role(KF_STAFF);
$id = id_param() ?? 0;
$product = product_find($id);
if (!$product) {
    flash('Product not found.', 'error');
    redirect(app_url('products/index.php'));
}
$linked = $product['has_orders'] || $product['has_materials'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_valid()) {
        flash('Your form session expired. Please try again.', 'error');
    } elseif ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM products WHERE product_id = ?
            AND NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = products.product_id)
            AND NOT EXISTS (SELECT 1 FROM product_materials WHERE product_id = products.product_id)');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            flash('Product deleted.');
            redirect(app_url('products/index.php'));
        }
        flash('The product could not be deleted. Review its current dependencies.', 'error');
    } elseif ($action === 'inactivate' && $linked) {
        db()->prepare("UPDATE products SET status = 'Inactive' WHERE product_id = ?")->execute([$id]);
        flash('Product marked inactive. Its history was retained.');
        redirect(app_url('products/view.php?id=' . $id));
    }
    redirect(app_url('products/delete.php?id=' . $id));
}
page_start('Remove product', 'Products');
?>
<div class="breadcrumbs"><a href="index.php">Products</a> / Remove product</div>
<h1>Remove <?= h($product['product_name']) ?></h1>
<?= flash_html() ?>
<?php if ($linked): ?>
<p class="notice warn">This product has <?= $product['has_orders'] ? 'order history' : 'material requirements' ?>. Inactivation hides it from the catalog and preserves its records.</p>
<?php else: ?>
<p>This product has no order history or material requirements. Deletion is permanent.</p>
<?php endif ?>
<form method="post">
  <?= csrf_field() ?>
  <?php if (!$linked || $product['status'] !== 'Inactive'): ?>
    <button class="danger" name="action" value="<?= $linked ? 'inactivate' : 'delete' ?>"><?= $linked ? 'Confirm mark inactive' : 'Confirm delete' ?></button>
  <?php endif ?>
  <a href="view.php?id=<?= $id ?>">Return to product</a>
</form>
<?php page_end('Product Management'); ?>
