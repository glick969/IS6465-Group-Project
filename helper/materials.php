<?php
/**
 * Raw Material Management rules (UC-M01 to UC-M04), shared by the pages in materials/.
 * The same rules as the midterm prototype, now enforced on the server and in the database.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const MATERIAL_UNITS = [
    'sq m' => 'sq m (square meters)',
    'm'    => 'm (meters)',
    'kg'   => 'kg (kilograms)',
    'L'    => 'L (liters)',
    'each' => 'each (individual pieces)',
];

/** Stock change reasons: form value => [stored reason, sign, label]. */
const ADJUSTMENT_TYPES = [
    'delivery'            => ['Delivery', 1, 'Delivery received (+)'],
    'production'          => ['Production use', -1, 'Used in production (−)'],
    'correction-add'      => ['Correction', 1, 'Count correction (+)'],
    'correction-subtract' => ['Correction', -1, 'Count correction (−)'],
];

/** One material with its product-link and history counts, or null. */
function material_find(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT m.*,
                (SELECT COUNT(*) FROM product_materials pm WHERE pm.material_id = m.material_id) AS link_count,
                (SELECT COUNT(*) FROM inventory_adjustments a WHERE a.material_id = m.material_id) AS history_count
           FROM raw_materials m
          WHERE m.material_id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function material_is_low(array $m): bool
{
    return $m['status'] === 'Active' && (float) $m['quantity_on_hand'] <= (float) $m['reorder_level'];
}

/** The unit is locked once stock, any stock history, or a product link depends on it. */
function material_unit_locked(array $m): bool
{
    return (float) $m['quantity_on_hand'] > 0 || (int) $m['history_count'] > 0 || (int) $m['link_count'] > 0;
}

/**
 * UC-M04 rule: delete only with zero stock, no product links, and no stock history of any kind.
 * Returns ['kind' => delete|inactive|stock, 'title' => ..., 'text' => ...].
 */
function material_removal_policy(array $m): array
{
    $reasons = [];
    if ((int) $m['link_count'] > 0) {
        $reasons[] = 'it is used in ' . $m['link_count'] . ' product' . ($m['link_count'] == 1 ? '' : 's');
    }
    if ((int) $m['history_count'] > 0) {
        $reasons[] = 'it has stock history';
    }
    if ($reasons) {
        return ['kind' => 'inactive', 'title' => 'Preserve this material’s history',
                'text' => 'Permanent deletion is unavailable because ' . implode(' and ', $reasons)
                        . '. Mark it inactive to retire it while keeping usage and cost history for reporting.'];
    }
    if ((float) $m['quantity_on_hand'] > 0) {
        return ['kind' => 'stock', 'title' => 'Stock on hand blocks deletion',
                'text' => 'This material still has ' . qty($m['quantity_on_hand']) . ' ' . $m['unit_of_measure']
                        . ' on hand. Only materials with zero stock and no history can be deleted. Mark it inactive to retire it.'];
    }
    return ['kind' => 'delete', 'title' => 'Confirm permanent removal',
            'text' => 'This material has zero stock, no product links, and no stock history. Deleting it cannot be undone.'];
}

/**
 * Validate the material detail fields shared by create and edit.
 * Returns [clean values, errors]. $current is the stored record when editing.
 */
function material_validate(array $in, ?array $current = null): array
{
    $v = [
        'material_name'   => clean_text($in['material_name'] ?? '', 80),
        'description'     => clean_text($in['description'] ?? '', 255),
        'unit_of_measure' => clean_text($in['unit_of_measure'] ?? '', 10),
        'unit_cost'       => clean_text($in['unit_cost'] ?? '', 12),
        'reorder_level'   => clean_text($in['reorder_level'] ?? '', 12),
        'status'          => clean_text($in['status'] ?? '', 10),
    ];
    $e = [];
    if ($v['material_name'] === '') {
        $e['material_name'] = 'Enter a material name.';
    } else {
        $dup = db()->prepare('SELECT material_id FROM raw_materials WHERE material_name = ? AND material_id <> ?');
        $dup->execute([$v['material_name'], $current['material_id'] ?? 0]);
        if ($id = $dup->fetchColumn()) {
            $e['material_name'] = 'A material with this name already exists (' . material_code($id) . ').';
        }
    }
    if ($current && material_unit_locked($current)) {
        $v['unit_of_measure'] = $current['unit_of_measure'];     // a locked unit can never change
    } elseif (!array_key_exists($v['unit_of_measure'], MATERIAL_UNITS)) {
        $e['unit_of_measure'] = 'Select a unit of measure.';
    }
    if (!is_amount($v['unit_cost'])) {
        $e['unit_cost'] = 'Enter a unit cost of zero or more, with up to two decimal places.';
    }
    if (!is_amount($v['reorder_level'])) {
        $e['reorder_level'] = 'Enter a reorder level of zero or more, with up to two decimal places.';
    }
    if (!in_array($v['status'], ['Active', 'Inactive'], true)) {
        $e['status'] = 'Select Active or Inactive.';
    }
    return [$v, $e];
}

function low_badge(array $m): string
{
    return material_is_low($m) ? ' <span class="badge warn">Low stock</span>' : '';
}
