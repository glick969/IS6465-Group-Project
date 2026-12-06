<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/shop.php';
$customer = shop_customer();
$id = id_param() ?? 0;
$stmt = db()->prepare('SELECT o.order_id, o.order_date, o.status, l.quantity, l.unit_price, p.product_name
    FROM orders o JOIN order_lines l ON l.order_id = o.order_id JOIN products p ON p.product_id = l.product_id
    WHERE o.order_id = ? AND o.customer_id = ? ORDER BY l.line_id');
$stmt->execute([$id, $customer]);
$lines = $stmt->fetchAll();
if (!$lines) {
    http_response_code(404);
    page_start('Order unavailable');
    echo '<h1>Order unavailable</h1>';
    page_end('Checkout');
    exit;
}
$total = array_sum(array_map(static fn ($line) => (int) round($line['unit_price'] * 100) * $line['quantity'], $lines));
page_start('Order receipt', 'Cart');
?>
<h1>Order #<?= $id ?></h1>
<p><?= h(nice_date($lines[0]['order_date'])) ?> · <?= h($lines[0]['status']) ?></p>
<ul><?php foreach ($lines as $line): ?>
<li><?= h($line['product_name']) ?> × <?= (int) $line['quantity'] ?> at <?= money($line['unit_price']) ?> per pair</li>
<?php endforeach ?></ul>
<p><strong>Total <?= money($total / 100) ?></strong></p>
<p><a href="../products/catalog.php">Return to catalog</a></p>
<?php page_end('Checkout'); ?>
