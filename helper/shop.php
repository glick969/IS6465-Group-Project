<?php
declare(strict_types=1);
require_once __DIR__ . '/layout.php';

function shop_customer(): int
{
    $user = require_role(['Customer']);
    if (!$user['customer_id']) {
        flash('A customer profile is required. Contact Kitten Factory staff.', 'error');
        redirect(app_url('products/catalog.php'));
    }
    return (int) $user['customer_id'];
}

function cart_lines(array $cart): array
{
    $stmt = db()->prepare('SELECT product_name, selling_price, finished_quantity, status FROM products WHERE product_id = ?');
    $lines = [];
    foreach ($cart as $id => $amount) {
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        $lines[$id] = [
            'name' => $product['product_name'] ?? product_code($id),
            'unit_cents' => (int) round((float) ($product['selling_price'] ?? 0) * 100),
            'quantity' => $amount,
            'available' => ($product['status'] ?? '') === 'Active' ? (int) $product['finished_quantity'] : 0,
        ];
    }
    return $lines;
}

function cart_total(array $lines): int
{
    return array_sum(array_map(static fn ($line) => $line['unit_cents'] * $line['quantity'], $lines));
}

function checkout_cart(int $customer, array $cart, array $quotedPrices): int
{
    if (!$cart) {
        throw new DomainException('Your cart is empty.');
    }
    $db = db();
    $db->exec('BEGIN IMMEDIATE');
    try {
        $lines = cart_lines($cart);
        foreach ($lines as $id => $line) {
            if ($line['quantity'] > $line['available']) {
                throw new DomainException('Stock changed for ' . $line['name'] . '. Update your cart and try again.');
            }
            if (($quotedPrices[$id] ?? null) !== $line['unit_cents']) {
                throw new DomainException('Prices changed. Review the current cart total before placing the order.');
            }
        }

        $total = cart_total($lines);
        $db->prepare("INSERT INTO orders (customer_id, order_date, status) VALUES (?, ?, 'Paid')")
            ->execute([$customer, today()]);
        $order = (int) $db->lastInsertId();
        $reduce = $db->prepare("UPDATE products SET finished_quantity = finished_quantity - ?
            WHERE product_id = ? AND status = 'Active' AND finished_quantity >= ?");
        $insert = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
        foreach ($lines as $id => $line) {
            $amount = $line['quantity'];
            $reduce->execute([$amount, $id, $amount]);
            if ($reduce->rowCount() !== 1) {
                throw new DomainException('Availability changed. Review your cart and try again.');
            }
            $insert->execute([$order, $id, $amount, $line['unit_cents'] / 100]);
        }
        if ($total > 0) {
            $db->prepare("INSERT INTO payments (order_id, payment_date, amount, method)
                VALUES (?, ?, ?, 'Credit card')")->execute([$order, today(), $total / 100]);
        }
        $db->exec('COMMIT');
        return $order;
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }
}
