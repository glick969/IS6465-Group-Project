<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/shop.php';
$customer = shop_customer();
$cart = $_SESSION['carts'][$customer] ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = id_param() ?? 0;
    if (!csrf_valid()) {
        flash('Your form session expired. Please try again.', 'error');
    } elseif ($action === 'remove') {
        unset($cart[$id]);
    } elseif ($action === 'add' || ($action === 'update' && isset($cart[$id]))) {
        $quantity = $action === 'add' ? ($cart[$id] ?? 0) + 1 : filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
        $line = cart_lines([$id => $quantity])[$id];
        if ($quantity === false || $quantity < 1 || $quantity > $line['available']) {
            flash('Enter a quantity between 1 and the available stock. Remove unavailable items.', 'error');
        } else {
            $cart[$id] = $quantity;
            flash($action === 'add' ? 'Product added to cart.' : 'Cart updated.');
        }
    }
    $_SESSION['carts'][$customer] = $cart;
    unset($_SESSION['checkout_quote']);
    redirect(app_url('shop/cart.php'));
}
$lines = cart_lines($cart);
$ready = (bool) $lines;
page_start('Shopping cart', 'Cart');
?>
<h1>Shopping cart</h1>
<?= flash_html() ?>
<?php if (!$lines): ?><p>Your cart is empty.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th>Subtotal</th></tr></thead><tbody>
<?php foreach ($lines as $id => $line):
    $available = $line['available'];
    $ready = $ready && $line['quantity'] <= $available;
    ?>
<tr><td><?= h($line['name']) ?><?php if ($line['quantity'] > $available): ?><br><strong><?= $available ?> now available</strong><?php endif ?></td>
<td><?= money($line['unit_cents'] / 100) ?></td><td>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
<label>Pairs <input type="number" name="quantity" min="1" value="<?= (int) $line['quantity'] ?>"></label>
<button name="action" value="update">Update</button><button name="action" value="remove" formnovalidate>Remove</button>
</form></td><td><?= money($line['unit_cents'] * $line['quantity'] / 100) ?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<p><strong>Total <?= money(cart_total($lines) / 100) ?></strong></p>
<?php if ($ready): ?><p><a class="btn primary" href="checkout.php">Review checkout</a></p><?php endif ?>
<?php endif ?>
<p><a href="../products/catalog.php">Continue shopping</a></p>
<?php page_end('Shopping cart'); ?>
