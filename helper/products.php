<?php
declare(strict_types=1);
require_once __DIR__ . '/layout.php';

const SKI_TYPES = ['Park', 'Powder', 'Touring'];
const SKI_CONSTRUCTIONS = ['Full carbon', 'Hybrid'];
const PRODUCT_STATUSES = ['Active', 'Inactive'];

function product_find(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT p.*, e.first_name || ' ' || e.last_name AS employee_name,
                EXISTS(SELECT 1 FROM order_lines WHERE product_id = p.product_id) AS has_orders,
                EXISTS(SELECT 1 FROM product_materials WHERE product_id = p.product_id) AS has_materials
           FROM products p JOIN employees e ON e.employee_id = p.responsible_employee_id
          WHERE p.product_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function product_validate(array $input, array $employees): array
{
    $data = [];
    $errors = [];
    foreach (['product_name' => 80, 'ski_type' => 20, 'size_cm' => 10, 'construction_makeup' => 20,
              'selling_price' => 20, 'manufacturing_cost' => 20, 'finished_quantity' => 10,
              'responsible_employee_id' => 10, 'status' => 20] as $field => $limit) {
        $data[$field] = clean_text($input[$field] ?? null, $limit + 1);
        if (mb_strlen($data[$field]) > $limit) {
            $errors[$field] = 'Value is too long.';
        }
    }
    if ($data['product_name'] === '') {
        $errors['product_name'] = 'Enter a product name.';
    }
    foreach (['ski_type' => SKI_TYPES, 'construction_makeup' => SKI_CONSTRUCTIONS, 'status' => PRODUCT_STATUSES] as $field => $options) {
        if (!in_array($data[$field], $options, true)) {
            $errors[$field] = 'Select an available option.';
        }
    }
    foreach (['selling_price', 'manufacturing_cost'] as $field) {
        if (!is_amount($data[$field])) {
            $errors[$field] = 'Enter a nonnegative USD amount with up to two decimal places.';
        }
    }
    if (!ctype_digit($data['size_cm']) || (int) $data['size_cm'] < 1) {
        $errors['size_cm'] = 'Enter a positive whole size in centimeters.';
    }
    if (!ctype_digit($data['finished_quantity'])) {
        $errors['finished_quantity'] = 'Enter a nonnegative whole number of pairs.';
    }
    if (!in_array($data['responsible_employee_id'], array_map('strval', array_column($employees, 'employee_id')), true)) {
        $errors['responsible_employee_id'] = 'Select a responsible employee.';
    }
    return [$data, $errors];
}
