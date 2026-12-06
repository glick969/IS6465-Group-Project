<?php
declare(strict_types=1);
require_once __DIR__ . '/../helper/customers.php';
require_role(KF_STAFF);
$id = id_param() ?? 0;
$c = customer_find($id);
if (!$c) {
    flash('Customer not found.', 'error');
    redirect(app_url('customers/index.php'));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('Your form session expired. Please try again.', 'error');
    } else {
        $stmt = db()->prepare('DELETE FROM customers WHERE customer_id = ?
            AND NOT EXISTS (SELECT 1 FROM orders WHERE customer_id = customers.customer_id)');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            flash('Customer profile deleted. Its sign-in account was retained.');
            redirect(app_url('customers/index.php'));
        }
        flash('The profile could not be removed. It may have order history.', 'error');
    }
    redirect(app_url('customers/delete.php?id=' . $id));
}
page_start('Remove customer', 'Customers');
?>
<div class="breadcrumbs"><a href="index.php">Customers</a> / Remove customer</div>
<h1>Remove <?= h($c['first_name'] . ' ' . $c['last_name']) ?></h1>
<?= flash_html() ?>
<?php if ((int) $c['order_count'] > 0): ?>
<p class="notice warn">This customer has order history. The profile must be kept.</p>
<?php else: ?>
<p>This customer profile will be permanently deleted. The sign-in account stays available for User Management.</p>
<form method="post"><?= csrf_field() ?><button class="danger">Confirm delete</button></form>
<?php endif ?>
<p><a href="view.php?id=<?= $id ?>">Return to customer</a></p>
<?php page_end('Customer Management'); ?>
