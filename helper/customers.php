<?php
declare(strict_types=1);
require_once __DIR__ . '/layout.php';

const CUSTOMER_FIELDS = [
    'first_name' => ['First name', 60], 'last_name' => ['Last name', 60],
    'street' => ['Street address', 120], 'city' => ['City', 80],
    'state' => ['State (two letters)', 2], 'zip' => ['ZIP code', 10], 'phone' => ['Phone (optional)', 30],
];

function customer_find(int $id): ?array
{
    $stmt = db()->prepare('SELECT c.*, u.username, u.email, u.status,
        (SELECT COUNT(*) FROM orders WHERE customer_id = c.customer_id) AS order_count
        FROM customers c JOIN users u ON u.user_id = c.user_id WHERE c.customer_id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function customer_fields(array $input): array
{
    $data = [];
    $errors = [];
    foreach (CUSTOMER_FIELDS as $key => [$label, $limit]) {
        $data[$key] = clean_text($input[$key] ?? null, $limit + 1);
        if (($key !== 'phone' && $data[$key] === '') || mb_strlen($data[$key]) > $limit) {
            $errors[$key] = $label . ' must be within ' . $limit . ' characters.';
        }
    }
    $data['state'] = strtoupper($data['state']);
    if (!preg_match('/^[A-Z]{2}$/D', $data['state'])) {
        $errors['state'] = 'Enter a two-letter state abbreviation.';
    }
    if (!preg_match('/^\d{5}(-\d{4})?$/D', $data['zip'])) {
        $errors['zip'] = 'Enter a five-digit ZIP code or ZIP+4.';
    }
    $data['phone'] = $data['phone'] === '' ? null : $data['phone'];
    return [$data, $errors];
}
