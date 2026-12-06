<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/products.php';
require_role(KF_STAFF);
$product = product_find(id_param() ?? 0);
if (!$product) {
    flash('Product not found.', 'error');
    redirect(app_url('products/index.php'));
}
$id = (int) $product['product_id'];
page_start($product['product_name'], 'Products');
?>
<div class="breadcrumbs"><a href="index.php">Products</a> / <?= h(product_code($id)) ?></div>
<?= flash_html() ?>
<h1><?= h($product['product_name']) ?></h1>
<dl class="panel">
  <dt>Specifications</dt><dd><?= h($product['ski_type']) ?> · <?= (int) $product['size_cm'] ?> cm · <?= h($product['construction_makeup']) ?></dd>
  <dt>Selling price</dt><dd><?= money($product['selling_price']) ?></dd>
  <dt>Manufacturing cost</dt><dd><?= money($product['manufacturing_cost']) ?></dd>
  <dt>Finished pairs</dt><dd><?= (int) $product['finished_quantity'] ?></dd>
  <dt>Responsible employee</dt><dd><?= h($product['employee_name']) ?></dd>
  <dt>Status</dt><dd><?= status_badge($product['status']) ?></dd>
</dl>
<p><a class="btn" href="edit.php?id=<?= $id ?>">Edit product</a> <a class="btn" href="delete.php?id=<?= $id ?>">Remove product</a></p>
<?php page_end('Product Management'); ?>
