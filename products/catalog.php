<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/products.php';
$user = current_user();
$type = clean_text($_GET['type'] ?? null, 20);
$stmt = db()->prepare("SELECT product_id, product_name, ski_type, size_cm, construction_makeup, selling_price, finished_quantity
    FROM products WHERE status = 'Active' AND (? = '' OR ski_type = ?) ORDER BY product_name, size_cm");
$stmt->execute([$type, $type]);
$products = $stmt->fetchAll();
page_start('Customer catalog', 'Customer catalog');
?>
<h1>Customer catalog</h1>
<?= flash_html() ?>
<form class="toolbar" method="get">
<label class="field">Ski type <select name="type"><?= options_html(SKI_TYPES, $type, 'All types') ?></select></label><button>Filter</button>
</form>
<?php if (!$user): ?><p><a href="<?= h(app_url('security/login.php?next=' . rawurlencode(app_url('products/catalog.php')))) ?>">Sign in as a customer to shop</a>.</p><?php endif ?>
<?php if (!$products): ?><p>No active products match this filter.</p><?php endif ?>
<div class="cards">
<?php foreach ($products as $p): ?>
  <article class="card">
    <h2><?= h($p['product_name']) ?></h2>
    <p><?= h($p['ski_type']) ?> · <?= (int) $p['size_cm'] ?> cm · <?= h($p['construction_makeup']) ?></p>
    <p><strong><?= money($p['selling_price']) ?></strong> per pair · <?= $p['finished_quantity'] > 0 ? (int) $p['finished_quantity'] . ' available' : 'Sold out' ?></p>
    <?php if ($p['finished_quantity'] > 0 && !empty($user['customer_id']) && $user['role'] === 'Customer'): ?>
    <form method="post" action="../shop/cart.php">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['product_id'] ?>">
      <button class="primary" name="action" value="add">Add to cart</button>
    </form>
    <?php endif ?>
  </article>
<?php endforeach ?>
</div>
<?php page_end('Customer catalog'); ?>
