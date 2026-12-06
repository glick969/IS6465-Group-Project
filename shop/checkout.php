<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/shop.php';
$customer = shop_customer();
$cart = $_SESSION['carts'][$customer] ?? [];
if (!$cart) {
    redirect(app_url('shop/cart.php'));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quote = $_SESSION['checkout_quote'] ?? [];
    if (!csrf_valid() || ($quote['customer'] ?? null) !== $customer || ($quote['cart'] ?? null) !== $cart
        || !is_string($_POST['quote'] ?? null) || !hash_equals($quote['token'], $_POST['quote'])) {
        flash('Your checkout review expired. Review your order again.', 'error');
        redirect(app_url('shop/checkout.php'));
    }
    try {
        $order = checkout_cart($customer, $cart, $quote['prices']);
        unset($_SESSION['carts'][$customer], $_SESSION['checkout_quote']);
        redirect(app_url('shop/order.php?id=' . $order));
    } catch (DomainException $error) {
        unset($_SESSION['checkout_quote']);
        flash($error->getMessage(), 'error');
        redirect(app_url('shop/cart.php'));
    } catch (PDOException $error) {
        error_log($error->getMessage());
        flash('The order could not be saved. Your cart was kept.', 'error');
        redirect(app_url('shop/cart.php'));
    }
}
$lines = cart_lines($cart);
$prices = [];
foreach ($lines as $id => $line) {
    if ($line['quantity'] > $line['available']) {
        flash('Availability changed. Update your cart before checking out.', 'error');
        redirect(app_url('shop/cart.php'));
    }
    $prices[$id] = $line['unit_cents'];
}
$token = bin2hex(random_bytes(24));
$_SESSION['checkout_quote'] = ['customer' => $customer, 'cart' => $cart, 'prices' => $prices, 'token' => $token];
page_start('Review checkout', 'Cart');
?>
<h1>Review checkout</h1>
<?= flash_html() ?>
<ul>
<?php foreach ($lines as $line): ?>
<li><?= h($line['name']) ?> × <?= (int) $line['quantity'] ?> at <?= money($line['unit_cents'] / 100) ?> per pair</li>
<?php endforeach ?>
</ul>
<p><strong>Total <?= money(cart_total($lines) / 100) ?></strong></p>
<p class="notice">This course demonstration simulates payment. No card details are collected and no money is charged.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="quote" value="<?= h($token) ?>">
<button class="primary">Place demo order</button> <a href="cart.php">Back to cart</a></form>
<?php page_end('Checkout'); ?>
