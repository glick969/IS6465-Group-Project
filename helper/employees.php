<?php
/**
 * Employee management rules (UC-E01 to UC-E04), shared by the pages in employees/.
 * Staff can view employees; only Admins can add, edit, or remove them.
 */
declare(strict_types=1);

require_once __DIR__ . '/users.php';

/** One employee with their account and the counts of records that depend on them, or null. */
function employee_find(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT e.*, u.username, u.email, u.role, u.status, u.last_login,
                (SELECT COUNT(*) FROM products p WHERE p.responsible_employee_id = e.employee_id) AS product_count,
                (SELECT COUNT(*) FROM inventory_adjustments a WHERE a.employee_id = e.employee_id) AS adjustment_count,
                (SELECT COUNT(*) FROM orders o WHERE o.employee_id = e.employee_id) AS order_count,
                (SELECT COUNT(*) FROM employee_training t WHERE t.employee_id = e.employee_id) AS training_count
           FROM employees e JOIN users u ON u.user_id = e.user_id
          WHERE e.employee_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Validate the employee's own details. Returns [clean values, errors]. */
function employee_validate(array $in): array
{
    $v = [
        'first_name' => clean_text($in['first_name'] ?? '', 40),
        'last_name'  => clean_text($in['last_name'] ?? '', 40),
        'position'   => clean_text($in['position'] ?? '', 60),
        'hire_date'  => clean_text($in['hire_date'] ?? '', 10),
    ];
    $e = [];
    $namePattern = "/^[\\p{L}][\\p{L} .'-]{0,39}$/u";
    if (!preg_match($namePattern, $v['first_name'])) {
        $e['first_name'] = 'Enter a first name using letters, spaces, periods, hyphens, or apostrophes.';
    }
    if (!preg_match($namePattern, $v['last_name'])) {
        $e['last_name'] = 'Enter a last name using letters, spaces, periods, hyphens, or apostrophes.';
    }
    if ($v['position'] === '') {
        $e['position'] = 'Enter a position.';
    }
    if (!is_date($v['hire_date']) || $v['hire_date'] > today()) {
        $e['hire_date'] = 'Enter a valid hire date that is not in the future.';
    }
    return [$v, $e];
}

/**
 * UC-E04 rule: delete only an employee with no work history, who is not you and not the last active Admin.
 * Anyone with products, stock adjustments, or orders keeps their record; their sign-in is disabled instead.
 */
function employee_removal_policy(array $e, array $actor): array
{
    if ((int) $e['user_id'] === (int) $actor['user_id']) {
        return ['kind' => 'blocked', 'title' => 'You cannot remove your own employee record',
                'text' => 'Ask another administrator if this record should be removed.'];
    }
    if ($e['role'] === 'Admin' && $e['status'] === 'Active' && active_admin_count() <= 1) {
        return ['kind' => 'blocked', 'title' => 'This is the only active Admin',
                'text' => 'Make another account an active Admin before removing this employee.'];
    }
    $history = [];
    if ((int) $e['product_count']) { $history[] = $e['product_count'] . ' product' . ($e['product_count'] == 1 ? '' : 's') . ' they are responsible for'; }
    if ((int) $e['adjustment_count']) { $history[] = $e['adjustment_count'] . ' stock adjustment' . ($e['adjustment_count'] == 1 ? '' : 's'); }
    if ((int) $e['order_count']) { $history[] = $e['order_count'] . ' order' . ($e['order_count'] == 1 ? '' : 's') . ' they handled'; }
    if ($history) {
        return ['kind' => 'disable', 'title' => 'Keep this employee’s work history',
                'text' => 'Permanent deletion is unavailable because records point to this employee: ' . implode(', ', $history)
                        . '. Disable their sign-in instead; the employee record and history are kept for traceability.'];
    }
    return ['kind' => 'delete', 'title' => 'Confirm permanent deletion',
            'text' => 'This employee has no products, stock adjustments, or orders. Deleting removes the employee record, '
                    . 'their ' . (int) $e['training_count'] . ' training record(s), and their sign-in account. It cannot be undone.'];
}

/** Hire date as a length of service, such as "4 yr 2 mo". */
function tenure(string $hireDate): string
{
    $diff = (new DateTime($hireDate))->diff(new DateTime(today()));
    return $diff->y > 0 ? $diff->y . ' yr ' . $diff->m . ' mo' : $diff->m . ' mo';
}
