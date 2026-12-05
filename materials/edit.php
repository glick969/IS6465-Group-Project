<?php
/**
 * UC-M03 Update raw material: edit details under the same ID, or record a stock adjustment.
 * Quantity on hand is never typed over. Each change is logged with its reason, the signed-in employee, and the time.
 */
declare(strict_types=1);
require_once __DIR__ . '/../helper/materials.php';
require_once __DIR__ . '/../helper/layout.php';
$user = require_role(KF_STAFF);

$id = id_param();
$m = $id ? material_find($id) : null;
if (!$m) {
    page_start('Edit raw material', 'Raw materials');
    http_response_code(404);
    echo '<div class="notice error" role="alert">Material not found. It may have been removed. <a href="index.php">Return to Raw materials</a>.</div>';
    page_end('Raw Material Management');
    exit;
}

$locked = material_unit_locked($m);
$v = $m;                                                     // form starts with the stored values
$v['unit_cost'] = number_format((float) $m['unit_cost'], 2, '.', '');
$v['reorder_level'] = str_replace(',', '', qty($m['reorder_level']));
$adj = ['type' => '', 'amount' => ''];
$errors = [];
$adjErrors = [];
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    $errors['form'] = 'The form expired. Please submit it again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'details') {
    [$clean, $errors] = material_validate($_POST, $m);
    $v = array_merge($v, $clean);
    if (!$errors) {
        db()->prepare('UPDATE raw_materials SET material_name = ?, description = ?, unit_of_measure = ?, unit_cost = ?,
                              reorder_level = ?, status = ? WHERE material_id = ?')
            ->execute([$clean['material_name'], $clean['description'] !== '' ? $clean['description'] : null, $clean['unit_of_measure'],
                       $clean['unit_cost'], $clean['reorder_level'], $clean['status'], $id]);
        flash('Material details saved.');
        redirect('view.php?id=' . $id);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'adjust') {
    $adj = ['type' => clean_text($_POST['type'] ?? '', 30), 'amount' => clean_text($_POST['amount'] ?? '', 12)];
    $type = ADJUSTMENT_TYPES[$adj['type']] ?? null;
    if (!$type) {
        $adjErrors['type'] = 'Select the reason for this stock change.';
    }
    if (!is_amount($adj['amount']) || (float) $adj['amount'] <= 0) {
        $adjErrors['amount'] = 'Enter an amount greater than zero, with up to two decimal places.';
    }
    if (empty($user['employee_id'])) {
        $adjErrors['type'] = 'Your account is not linked to an employee profile, so it cannot record stock.';
    }
    if (!$adjErrors) {
        [$reason, $sign] = $type;
        $change = $sign * (float) $adj['amount'];
        $pdo = db();
        $pdo->beginTransaction();
        // The WHERE clause re-checks stock at the moment of saving, so two people cannot take it below zero.
        $update = $pdo->prepare('UPDATE raw_materials
                                    SET quantity_on_hand = round(quantity_on_hand + ?, 2),
                                        last_purchase_date = CASE WHEN ? = \'Delivery\' THEN ? ELSE last_purchase_date END
                                  WHERE material_id = ? AND quantity_on_hand + ? >= 0');
        $update->execute([$change, $reason, today(), $id, $change]);
        if ($update->rowCount() === 1) {
            $pdo->prepare('INSERT INTO inventory_adjustments (material_id, employee_id, change_amount, reason, adjusted_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $user['employee_id'], $change, $reason, now_local()]);
            $pdo->commit();
            flash('Stock adjustment recorded: ' . ($change > 0 ? '+' : '−') . qty(abs($change)) . ' ' . $m['unit_of_measure'] . ' (' . $reason . ').');
            redirect('view.php?id=' . $id);
        }
        $pdo->rollBack();
        $adjErrors['amount'] = 'This would reduce inventory below zero. Only ' . qty($m['quantity_on_hand']) . ' ' . $m['unit_of_measure'] . ' is on hand.';
    }
}

page_start('Edit raw material', 'Raw materials');
?>
<div class="breadcrumbs"><a href="index.php">Raw materials</a> / <a href="view.php?id=<?= $id ?>"><?= h($m['material_name']) ?></a> / Edit</div>
<div class="page-heading"><div><span class="eyebrow">UC-M03 / <?= material_code($id) ?></span><h1>Edit raw material</h1>
  <p>Update material details, or record a stock change with its reason.</p></div></div>
<?php if (isset($errors['form'])): ?><div class="notice error" role="alert"><?= h($errors['form']) ?></div><?php endif; ?>
<div class="form-layout">
  <div class="stack">
    <form method="post" class="panel" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="details">
      <?= error_summary(array_diff_key($errors, ['form' => 1])) ?>
      <fieldset><legend>Material information</legend><div class="form-grid">
        <div class="field full"><label for="material_name">Material name <span class="required">(required)</span></label>
          <input id="material_name" name="material_name" maxlength="80" required value="<?= h($v['material_name']) ?>"<?= invalid_attr($errors, 'material_name') ?>>
          <?= field_error($errors, 'material_name') ?></div>
        <div class="field full"><label for="description">Description <span class="required">(optional)</span></label>
          <input id="description" name="description" maxlength="255" value="<?= h((string) $v['description']) ?>"><?= field_error($errors, 'description') ?></div>
        <div class="field"><label for="unit_of_measure">Unit of measure<?= $locked ? ' <span class="required">(locked)</span>' : '' ?></label>
          <select id="unit_of_measure" name="unit_of_measure"<?= $locked ? ' disabled' : '' ?><?= invalid_attr($errors, 'unit_of_measure') ?>><?= options_html(MATERIAL_UNITS, $v['unit_of_measure']) ?></select>
          <small><?= $locked ? 'Locked because this material has stock, stock history, or product links. Changing it would relabel earlier records without converting them.' : 'Quantities, costs, and reorder levels all use this unit.' ?></small>
          <?= field_error($errors, 'unit_of_measure') ?></div>
        <div class="field"><label for="unit_cost">Unit cost in USD <span class="required">(required)</span></label>
          <input id="unit_cost" name="unit_cost" type="number" min="0" step="0.01" required value="<?= h((string) $v['unit_cost']) ?>"<?= invalid_attr($errors, 'unit_cost') ?>>
          <?= field_error($errors, 'unit_cost') ?></div>
        <div class="field"><label for="reorder_level">Reorder level <span class="required">(required)</span></label>
          <input id="reorder_level" name="reorder_level" type="number" min="0" step="0.01" required value="<?= h((string) $v['reorder_level']) ?>"<?= invalid_attr($errors, 'reorder_level') ?>>
          <?= field_error($errors, 'reorder_level') ?></div>
        <div class="field"><label for="status">Material status</label>
          <select id="status" name="status"><?= options_html(['Active', 'Inactive'], $v['status']) ?></select><?= field_error($errors, 'status') ?></div>
      </div></fieldset>
      <div class="form-footer"><button class="primary" type="submit">Save details</button><a class="btn" href="view.php?id=<?= $id ?>">Cancel</a></div>
    </form>

    <form method="post" class="panel" id="adjust-form" novalidate aria-labelledby="adjust-title"
          data-quantity="<?= h((string) $m['quantity_on_hand']) ?>" data-unit="<?= h($m['unit_of_measure']) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="adjust">
      <h2 id="adjust-title" class="section-title">Record a stock adjustment</h2>
      <p class="muted">Quantity on hand is never typed over. Each change is logged with a reason, your name, and the time.</p>
      <?= error_summary($adjErrors) ?>
      <div class="form-grid">
        <div class="field"><label for="type">Reason for change <span class="required">(required)</span></label>
          <select id="type" name="type" required<?= invalid_attr($adjErrors, 'type') ?>><?= options_html(array_map(fn($t) => $t[2], ADJUSTMENT_TYPES), $adj['type'], 'Select a reason') ?></select>
          <?= field_error($adjErrors, 'type') ?></div>
        <div class="field"><label for="amount">Amount (<?= h($m['unit_of_measure']) ?>) <span class="required">(required)</span></label>
          <input id="amount" name="amount" type="number" min="0.01" step="0.01" required value="<?= h($adj['amount']) ?>"<?= invalid_attr($adjErrors, 'amount') ?>>
          <small>Enter a positive amount; the reason sets the direction.</small><?= field_error($adjErrors, 'amount') ?></div>
      </div>
      <p id="adjust-preview" class="preview" role="status">Current quantity on hand: <?= qty($m['quantity_on_hand']) ?> <?= h($m['unit_of_measure']) ?></p>
      <div class="form-footer"><button class="primary" type="submit">Record adjustment</button>
        <small>Recorded by <?= h($user['display_name']) ?> · stock cannot go below zero</small></div>
    </form>
  </div>
  <aside class="panel aside"><span class="eyebrow">CURRENT STOCK</span><h2><?= qty($m['quantity_on_hand']) ?> <?= h($m['unit_of_measure']) ?></h2><ul>
    <li>Deliveries add stock and update the most recent purchase date.</li>
    <li>Production use and subtracting corrections cannot take stock below zero.</li>
    <li>The material ID cannot be changed. The unit locks once the material has stock, history, or product links.</li>
    <li>Unit cost changes apply to future purchases; past adjustments keep their history.</li>
  </ul></aside>
</div>
<?php page_end('Raw Material Management', ['adjust-preview.js']); ?>
