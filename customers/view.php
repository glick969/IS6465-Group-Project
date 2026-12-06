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
page_start('Customer details', 'Customers');
?>
<div class="breadcrumbs"><a href="index.php">Customers</a> / Details</div>
<?= flash_html() ?>
<h1><?= h($c['first_name'] . ' ' . $c['last_name']) ?></h1>
<dl class="panel">
<dt>Account</dt><dd><?= h($c['username']) ?> · <?= status_badge($c['status']) ?></dd>
<dt>Email</dt><dd><?= h($c['email']) ?></dd>
<dt>Address</dt><dd><?= h($c['street'] . ', ' . $c['city'] . ', ' . $c['state'] . ' ' . $c['zip']) ?></dd>
<dt>Phone</dt><dd><?= h($c['phone'] ?? '—') ?></dd>
<dt>Orders</dt><dd><?= (int) $c['order_count'] ?></dd>
</dl>
<p><a class="btn" href="edit.php?id=<?= $id ?>">Edit customer</a> <a class="btn" href="delete.php?id=<?= $id ?>">Remove customer</a></p>
<?php page_end('Customer Management'); ?>
