<?php
/** UC-M01 Create raw material. A starting quantity is logged as an Initial count by the signed-in employee. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/materials.php';
require_once __DIR__ . '/../helper/layout.php';
$user = require_role(KF_STAFF);

$v = ['material_name' => '', 'description' => '', 'unit_of_measure' => '', 'unit_cost' => '', 'reorder_level' => '',
      'status' => 'Active', 'quantity' => '', 'last_purchase_date' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors['form'] = 'The form expired. Please submit it again.';
    }
    [$clean, $fieldErrors] = material_validate($_POST);
    $errors += $fieldErrors;
    $v = array_merge($v, $clean, [
        'quantity'           => clean_text($_POST['quantity'] ?? '', 12),
        'last_purchase_date' => clean_text($_POST['last_purchase_date'] ?? '', 10),
    ]);
    if (!is_amount($v['quantity'])) {
        $errors['quantity'] = 'Enter a starting quantity of zero or more, with up to two decimal places.';
    }
    if ($v['last_purchase_date'] !== '' && (!is_date($v['last_purchase_date']) || $v['last_purchase_date'] > today())) {
        $errors['last_purchase_date'] = 'Enter a valid purchase date that is not in the future.';
    }
    if (empty($user['employee_id'])) {
        $errors['form'] = 'Your account is not linked to an employee profile, so it cannot record stock. Ask an administrator.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO raw_materials (material_name, description, unit_of_measure, unit_cost, quantity_on_hand,
                                  reorder_level, last_purchase_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$v['material_name'], $v['description'] !== '' ? $v['description'] : null, $v['unit_of_measure'],
                           $v['unit_cost'], $v['quantity'], $v['reorder_level'],
                           $v['last_purchase_date'] !== '' ? $v['last_purchase_date'] : null, $v['status']]);
            $id = (int) $pdo->lastInsertId();
            if ((float) $v['quantity'] > 0) {
                // The starting stock is logged so the history explains where the first quantity came from.
                $pdo->prepare("INSERT INTO inventory_adjustments (material_id, employee_id, change_amount, reason, adjusted_at)
                               VALUES (?, ?, ?, 'Initial count', ?)")
                    ->execute([$id, $user['employee_id'], $v['quantity'], now_local()]);
            }
            $pdo->commit();
            flash('Material ' . material_code($id) . ' added.');
            redirect('view.php?id=' . $id);
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors['form'] = 'The material could not be saved. Check the values and try again.';
        }
    }
}

page_start('Add raw material', 'Raw materials');
?>
<div class="breadcrumbs"><a href="index.php">Raw materials</a> / Add material</div>
<div class="page-heading"><div><span class="eyebrow">UC-M01 / ADD MATERIAL</span><h1>Add raw material</h1>
  <p>Create a record for a material used to build skis.</p></div></div>
<div class="form-layout">
  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])): ?><div class="notice error" role="alert"><?= h($errors['form']) ?></div><?php endif; ?>
    <?= error_summary(array_diff_key($errors, ['form' => 1])) ?>
    <fieldset><legend>Material information</legend><div class="form-grid">
      <div class="field full"><label for="material_name">Material name <span class="required">(required)</span></label>
        <input id="material_name" name="material_name" maxlength="80" required value="<?= h($v['material_name']) ?>"<?= invalid_attr($errors, 'material_name') ?>>
        <?= field_error($errors, 'material_name') ?></div>
      <div class="field full"><label for="description">Description <span class="required">(optional)</span></label>
        <input id="description" name="description" maxlength="255" value="<?= h($v['description']) ?>"<?= invalid_attr($errors, 'description') ?>>
        <?= field_error($errors, 'description') ?></div>
      <div class="field"><label for="unit_of_measure">Unit of measure <span class="required">(required)</span></label>
        <select id="unit_of_measure" name="unit_of_measure" required<?= invalid_attr($errors, 'unit_of_measure') ?>><?= options_html(MATERIAL_UNITS, $v['unit_of_measure'], 'Select a unit') ?></select>
        <small>Quantities, costs, and reorder levels all use this unit.</small><?= field_error($errors, 'unit_of_measure') ?></div>
      <div class="field"><label for="unit_cost">Unit cost in USD <span class="required">(required)</span></label>
        <input id="unit_cost" name="unit_cost" type="number" min="0" step="0.01" required value="<?= h($v['unit_cost']) ?>"<?= invalid_attr($errors, 'unit_cost') ?>>
        <small>Cost per one unit. Internal information.</small><?= field_error($errors, 'unit_cost') ?></div>
    </div></fieldset>
    <fieldset><legend>Starting inventory</legend><div class="form-grid">
      <div class="field"><label for="quantity">Starting quantity on hand <span class="required">(required)</span></label>
        <input id="quantity" name="quantity" type="number" min="0" step="0.01" required value="<?= h($v['quantity']) ?>"<?= invalid_attr($errors, 'quantity') ?>>
        <small>Enter 0 if nothing has been received yet.</small><?= field_error($errors, 'quantity') ?></div>
      <div class="field"><label for="reorder_level">Reorder level <span class="required">(required)</span></label>
        <input id="reorder_level" name="reorder_level" type="number" min="0" step="0.01" required value="<?= h($v['reorder_level']) ?>"<?= invalid_attr($errors, 'reorder_level') ?>>
        <small>A low-stock indicator appears at or below this amount.</small><?= field_error($errors, 'reorder_level') ?></div>
      <div class="field"><label for="last_purchase_date">Most recent purchase date <span class="required">(optional)</span></label>
        <input id="last_purchase_date" name="last_purchase_date" type="date" max="<?= h(today()) ?>" value="<?= h($v['last_purchase_date']) ?>"<?= invalid_attr($errors, 'last_purchase_date') ?>>
        <?= field_error($errors, 'last_purchase_date') ?></div>
      <div class="field"><label for="status">Material status</label>
        <select id="status" name="status"><?= options_html(['Active', 'Inactive'], $v['status']) ?></select><?= field_error($errors, 'status') ?></div>
    </div></fieldset>
    <div class="form-footer"><button class="primary" type="submit">Add material</button><a class="btn" href="index.php">Cancel</a>
      <small>Recorded by <?= h($user['display_name']) ?></small></div>
  </form>
  <aside class="panel aside"><span class="eyebrow">BEFORE YOU SAVE</span><h2>Keep production supplied</h2><ul>
    <li>Material IDs are assigned automatically and cannot be edited.</li>
    <li>Every material needs a unit of measure.</li>
    <li>Costs, quantities, and reorder levels cannot be negative.</li>
    <li>Material names must be unique to avoid duplicate records.</li>
    <li>A starting quantity is logged as an initial count under your name. After that, stock changes only through a recorded adjustment.</li>
  </ul></aside>
</div>
<?php page_end('Raw Material Management'); ?>
