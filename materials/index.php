<?php
/** UC-M02 Read raw materials: search, filter, low-stock indicators, and summary counts. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/materials.php';
require_once __DIR__ . '/../helper/layout.php';
require_role(KF_STAFF);

$q      = clean_text($_GET['q'] ?? '', 80);
$stock  = in_array($_GET['stock'] ?? '', ['low', 'ok'], true) ? $_GET['stock'] : '';
$status = in_array($_GET['status'] ?? '', ['Active', 'Inactive'], true) ? $_GET['status'] : '';

$where = [];
$args = [];
if ($q !== '') {
    $where[] = "(m.material_name LIKE ? ESCAPE '\\' OR ('M' || m.material_id) LIKE ? ESCAPE '\\')";
    $args[] = like_pattern($q);
    $args[] = like_pattern($q);
}
if ($stock === 'low') {
    $where[] = "m.status = 'Active' AND m.quantity_on_hand <= m.reorder_level";
} elseif ($stock === 'ok') {
    $where[] = "NOT (m.status = 'Active' AND m.quantity_on_hand <= m.reorder_level)";
}
if ($status !== '') {
    $where[] = 'm.status = ?';
    $args[] = $status;
}
$sql = 'SELECT m.* FROM raw_materials m' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.material_name';
$stmt = db()->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$summary = db()->query(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'Active' AND quantity_on_hand <= reorder_level THEN 1 ELSE 0 END) AS low,
            SUM(CASE WHEN status = 'Active' THEN quantity_on_hand * unit_cost ELSE 0 END) AS value
       FROM raw_materials"
)->fetch();
$filtered = $q !== '' || $stock !== '' || $status !== '';

page_start('Raw material management', 'Raw materials');
?>
<div class="page-heading">
  <div><span class="eyebrow">UC-M02 / WORKSHOP</span><h1>Raw material management</h1>
    <p>Production inputs, costs, and stock levels. Low-stock items need reordering.</p></div>
  <a class="btn primary" href="create.php">+ Add material</a>
</div>
<?= flash_html() ?>
<div class="metrics">
  <div class="metric"><b><?= (int) $summary['total'] ?></b><span>Total material records</span></div>
  <div class="metric"><b><?= (int) $summary['low'] ?></b><span>Active materials at or below reorder level</span></div>
  <div class="metric"><b><?= money($summary['value']) ?></b><span>Stock value · active materials</span></div>
</div>
<form class="toolbar" method="get" role="search" aria-label="Search raw materials">
  <div class="field search"><label for="q">Search by name or ID</label>
    <input id="q" name="q" type="search" value="<?= h($q) ?>" placeholder="e.g. Carbon or M2001"></div>
  <div class="field"><label for="stock">Stock level</label>
    <select id="stock" name="stock"><?= options_html(['low' => 'Low stock only', 'ok' => 'Above reorder level'], $stock, 'All stock levels') ?></select></div>
  <div class="field"><label for="status">Status</label>
    <select id="status" name="status"><?= options_html(['Active', 'Inactive'], $status, 'All statuses') ?></select></div>
  <button type="submit" class="primary">Apply</button>
  <?php if ($filtered): ?><a class="btn" href="index.php">Clear filters</a><?php endif; ?>
</form>
<p class="muted" role="status"><?= count($rows) ?> of <?= (int) $summary['total'] ?> material records</p>
<div class="table-wrap">
  <table>
    <caption>Raw material records · internal staff view</caption>
    <thead><tr><th scope="col">Material</th><th scope="col">Unit</th><th scope="col">Unit cost</th><th scope="col">On hand</th>
      <th scope="col">Reorder level</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $m): $id = (int) $m['material_id']; ?>
      <tr>
        <td><strong><?= h($m['material_name']) ?></strong><small><?= material_code($id) ?></small></td>
        <td><?= h($m['unit_of_measure']) ?></td>
        <td><?= money($m['unit_cost']) ?></td>
        <td><?= qty($m['quantity_on_hand']) ?> <?= h($m['unit_of_measure']) ?><?= low_badge($m) ?></td>
        <td><?= qty($m['reorder_level']) ?> <?= h($m['unit_of_measure']) ?></td>
        <td><?= status_badge($m['status']) ?></td>
        <td><div class="row-actions">
          <a href="view.php?id=<?= $id ?>">View<span class="visually-hidden"> <?= h($m['material_name']) ?></span></a>
          <a href="edit.php?id=<?= $id ?>">Edit<span class="visually-hidden"> <?= h($m['material_name']) ?></span></a>
          <a href="delete.php?id=<?= $id ?>">Remove<span class="visually-hidden"> <?= h($m['material_name']) ?></span></a>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$rows): ?>
    <div class="empty"><h2>No matching materials</h2><p>Try another name, stock level, or status.</p><a class="btn" href="index.php">Clear filters</a></div>
  <?php endif; ?>
</div>
<?php page_end('Raw Material Management'); ?>
