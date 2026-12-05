<?php
/**
 * UC-M04 Delete or inactivate raw material.
 * Delete only with zero stock, no product links, and no stock history; otherwise mark inactive.
 * The rules are re-checked inside the transaction at the moment of saving.
 */
declare(strict_types=1);
require_once __DIR__ . '/../helper/materials.php';
require_once __DIR__ . '/../helper/layout.php';
require_role(KF_STAFF);

$id = id_param();
$m = $id ? material_find($id) : null;
$error = '';

if ($m && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_valid()) {
        $error = 'The form expired. Please try again.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $fresh = material_find($id);                  // re-check inside the transaction
        $policy = $fresh ? material_removal_policy($fresh) : null;
        if ($action === 'delete' && $policy && $policy['kind'] === 'delete') {
            $pdo->prepare('DELETE FROM raw_materials WHERE material_id = ?')->execute([$id]);
            $pdo->commit();
            flash('Material ' . material_code($id) . ' (' . $fresh['material_name'] . ') was deleted.');
            redirect('index.php');
        }
        if ($action === 'inactivate' && $fresh && $fresh['status'] === 'Active') {
            $pdo->prepare("UPDATE raw_materials SET status = 'Inactive' WHERE material_id = ?")->execute([$id]);
            $pdo->commit();
            flash('Material ' . material_code($id) . ' marked inactive. Its history and product links were kept.');
            redirect('view.php?id=' . $id);
        }
        $pdo->rollBack();
        $error = 'That change is not allowed for this material. Review the options below.';
        $m = $fresh;
    }
}

page_start('Remove raw material', 'Raw materials');
echo '<div class="breadcrumbs"><a href="index.php">Raw materials</a> / Remove material</div>';
if (!$m) {
    http_response_code(404);
    echo '<div class="notice error" role="alert">Material not found. It may have been removed. <a href="index.php">Return to Raw materials</a>.</div>';
    page_end('Raw Material Management');
    exit;
}
$policy = material_removal_policy($m);
$inactive = $m['status'] === 'Inactive';
?>
<div class="page-heading"><div><span class="eyebrow">UC-M04 / <?= material_code($id) ?></span><h1>Remove raw material</h1>
  <p>Check the material’s stock, product links, and history before making a change.</p></div></div>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="panel">
  <h2><?= h($m['material_name']) ?> <span class="muted">/ <?= material_code($id) ?></span></h2>
  <p><?= qty($m['quantity_on_hand']) ?> <?= h($m['unit_of_measure']) ?> on hand · <?= h($m['status']) ?></p>
  <div class="notice <?= $policy['kind'] === 'delete' ? 'error' : '' ?>"><strong><?= h($policy['title']) ?></strong><p><?= h($policy['text']) ?></p></div>
  <p>Product links: <?= (int) $m['link_count'] ?>. Stock history records: <?= (int) $m['history_count'] ?>.</p>
  <?php if ($policy['kind'] !== 'delete' && $inactive): ?><p>This material is already inactive. No change is needed.</p><?php endif; ?>
  <form method="post" class="actions">
    <?= csrf_field() ?>
    <?php if ($policy['kind'] === 'delete'): ?>
      <button class="danger" type="submit" name="action" value="delete">Confirm delete</button>
    <?php else: ?>
      <button type="button" disabled>Delete unavailable</button>
      <?php if (!$inactive): ?><button class="primary" type="submit" name="action" value="inactivate">Confirm mark inactive</button><?php endif; ?>
    <?php endif; ?>
    <a class="btn" href="view.php?id=<?= $id ?>">Cancel and keep material</a>
  </form>
  <p><small>No change happens until you confirm.</small></p>
</section>
<?php page_end('Raw Material Management'); ?>
