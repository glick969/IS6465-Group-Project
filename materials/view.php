<?php
/** UC-M02 Read one material: details, low-stock warning, product links, stock history, and the delete entry point. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/materials.php';
require_once __DIR__ . '/../helper/layout.php';
require_role(KF_STAFF);

$id = id_param();
$m = $id ? material_find($id) : null;

page_start('Material details', 'Raw materials');
echo '<div class="breadcrumbs"><a href="index.php">Raw materials</a> / Material details</div>';
if (!$m) {
    http_response_code(404);
    echo '<div class="notice error" role="alert">Material not found. It may have been removed. <a href="index.php">Return to Raw materials</a>.</div>';
    page_end('Raw Material Management');
    exit;
}

$products = db()->prepare(
    'SELECT p.product_id, p.product_name, pm.required_quantity
       FROM product_materials pm JOIN products p ON p.product_id = pm.product_id
      WHERE pm.material_id = ? ORDER BY p.product_name'
);
$products->execute([$id]);
$products = $products->fetchAll();

$history = db()->prepare(
    "SELECT a.adjusted_at, a.reason, a.change_amount, e.employee_id, e.first_name || ' ' || e.last_name AS employee_name
       FROM inventory_adjustments a JOIN employees e ON e.employee_id = a.employee_id
      WHERE a.material_id = ? ORDER BY a.adjusted_at DESC, a.adjustment_id DESC"
);
$history->execute([$id]);
$history = $history->fetchAll();

$policy = material_removal_policy($m);
$unit = $m['unit_of_measure'];
?>
<?= flash_html() ?>
<div class="page-heading">
  <div><span class="eyebrow"><?= material_code($id) ?> / MATERIAL DETAILS</span><h1><?= h($m['material_name']) ?></h1>
    <p><?= money($m['unit_cost']) ?> per <?= $unit === 'each' ? 'piece' : h($unit) ?> &nbsp; <?= status_badge($m['status']) ?><?= low_badge($m) ?></p></div>
  <div class="actions"><a class="btn primary" href="edit.php?id=<?= $id ?>">Edit or adjust stock</a></div>
</div>
<?php if (material_is_low($m)): ?>
  <div class="notice warn" role="status"><strong>Low stock.</strong> <?= qty($m['quantity_on_hand']) ?> <?= h($unit) ?> on hand is at or below the
    reorder level of <?= qty($m['reorder_level']) ?> <?= h($unit) ?>. Consider reordering before production is delayed.</div>
<?php endif; ?>
<div class="details">
  <section class="panel"><h2 class="section-title">Material information</h2><dl>
    <div><dt>Material ID</dt><dd><?= material_code($id) ?></dd></div>
    <div><dt>Status</dt><dd><?= h($m['status']) ?></dd></div>
    <div><dt>Unit of measure</dt><dd><?= h($unit) ?><?= material_unit_locked($m) ? ' <small>(locked)</small>' : '' ?></dd></div>
    <div><dt>Unit cost · internal</dt><dd><?= money($m['unit_cost']) ?></dd></div>
    <div><dt>Reorder level</dt><dd><?= qty($m['reorder_level']) ?> <?= h($unit) ?></dd></div>
    <div><dt>Most recent purchase</dt><dd><?= $m['last_purchase_date'] ? h(nice_date($m['last_purchase_date'])) : 'None recorded' ?></dd></div>
    <div class="full"><dt>Description</dt><dd><?= $m['description'] !== null && $m['description'] !== '' ? h($m['description']) : '—' ?></dd></div>
  </dl></section>
  <aside class="panel"><span class="eyebrow">QUANTITY ON HAND</span><h2><?= qty($m['quantity_on_hand']) ?> <?= h($unit) ?></h2>
    <p>Stock value: <?= money((float) $m['quantity_on_hand'] * (float) $m['unit_cost']) ?></p>
    <p class="notice">Stock changes only through a recorded adjustment with a reason and an employee.</p>
    <h3>Used in products</h3>
    <?php if ($products): ?>
      <ul class="plain-list"><?php foreach ($products as $p): ?>
        <li><?= h($p['product_name']) ?> <span class="muted">/ <?= product_code($p['product_id']) ?> · <?= qty($p['required_quantity']) ?> <?= h($unit) ?> per pair</span></li>
      <?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Not linked to any product.</p><?php endif; ?>
  </aside>
</div>
<section class="panel" style="margin-top:24px"><h2 class="section-title">Stock change history</h2>
  <div class="table-wrap"><table>
    <caption class="visually-hidden">Stock adjustments for <?= h($m['material_name']) ?>, newest first</caption>
    <thead><tr><th scope="col">Date</th><th scope="col">Reason</th><th scope="col">Change</th><th scope="col">Recorded by</th></tr></thead>
    <tbody>
    <?php foreach ($history as $a): $neg = (float) $a['change_amount'] < 0; ?>
      <tr><td><?= h(nice_date($a['adjusted_at'], true)) ?></td><td><?= h($a['reason']) ?></td>
        <td class="<?= $neg ? 'neg' : 'pos' ?>"><?= $neg ? '−' : '+' ?><?= qty(abs((float) $a['change_amount'])) ?> <?= h($unit) ?></td>
        <td><?= employee_code($a['employee_id']) ?> · <?= h($a['employee_name']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$history): ?><tr><td colspan="4" class="muted">No stock changes recorded yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<section class="panel danger-zone"><h2 class="section-title">Remove or retire</h2>
  <p><?= h($policy['text']) ?></p>
  <div class="actions">
    <a class="btn <?= $policy['kind'] === 'delete' ? 'danger' : '' ?>" href="delete.php?id=<?= $id ?>"><?= $policy['kind'] === 'delete' ? 'Delete material' : 'Review removal options' ?></a>
    <a class="btn" href="index.php">Back to raw materials</a>
  </div>
</section>
<?php page_end('Raw Material Management'); ?>
