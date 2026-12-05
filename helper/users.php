<?php
/**
 * User management rules (UC-U01 to UC-U04), shared by admin/users/ and employees/.
 * Safeguards: unique usernames and emails, strong-enough passwords, no locking yourself out,
 * at least one active Admin at all times, and roles that match the linked employee or customer profile.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const PASSWORD_MIN = 8;
const PASSWORD_MAX = 128;

/** One account with its linked employee or customer profile, or null. */
function user_find(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT u.*, e.employee_id, c.customer_id,
                COALESCE(e.first_name || ' ' || e.last_name, c.first_name || ' ' || c.last_name) AS profile_name
           FROM users u
           LEFT JOIN employees e ON e.user_id = u.user_id
           LEFT JOIN customers c ON c.user_id = u.user_id
          WHERE u.user_id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function active_admin_count(): int
{
    return (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND status = 'Active'")->fetchColumn();
}

function user_is_locked(array $u): bool
{
    return $u['locked_until'] !== null && strtotime($u['locked_until'] . ' UTC') > time();
}

/** Validate username, email, role, and status. $current is the stored account when editing. */
function user_validate_account(array $in, ?array $current, array $actor): array
{
    $v = [
        'username' => clean_text($in['username'] ?? '', 40),
        'email'    => strtolower(clean_text($in['email'] ?? '', 120)),
        'role'     => clean_text($in['role'] ?? '', 10),
        'status'   => clean_text($in['status'] ?? '', 10),
    ];
    $e = [];
    $selfId = $current['user_id'] ?? 0;

    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $v['username'])) {
        $e['username'] = 'Use 3 to 40 letters, numbers, periods, underscores, or hyphens.';
    } else {
        $dup = db()->prepare('SELECT 1 FROM users WHERE username = ? AND user_id <> ?');
        $dup->execute([$v['username'], $selfId]);
        if ($dup->fetchColumn()) {
            $e['username'] = 'That username is already taken.';
        }
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $e['email'] = 'Enter an email address in the format name@example.com.';
    } else {
        $dup = db()->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
        $dup->execute([$v['email'], $selfId]);
        if ($dup->fetchColumn()) {
            $e['email'] = 'Another account already uses that email.';
        }
    }
    if (!in_array($v['role'], KF_ROLES, true)) {
        $e['role'] = 'Select a role.';
    }
    if (!in_array($v['status'], ['Active', 'Disabled'], true)) {
        $e['status'] = 'Select Active or Disabled.';
    }

    if ($current && !isset($e['role'])) {
        // A linked profile fixes which side of the business the account belongs to.
        if ($current['employee_id'] && $v['role'] === 'Customer') {
            $e['role'] = 'This account is linked to an employee profile, so it must stay Admin or Employee.';
        }
        if ($current['customer_id'] && $v['role'] !== 'Customer') {
            $e['role'] = 'This account is linked to a customer profile, so it must stay Customer.';
        }
        // You cannot lock yourself out.
        if ((int) $current['user_id'] === (int) $actor['user_id']) {
            if ($v['role'] !== $current['role']) {
                $e['role'] = 'You cannot change your own role. Ask another administrator.';
            }
            if ($v['status'] !== 'Active') {
                $e['status'] = 'You cannot disable your own account.';
            }
        }
        // There must always be at least one active Admin.
        $wasActiveAdmin = $current['role'] === 'Admin' && $current['status'] === 'Active';
        $staysActiveAdmin = $v['role'] === 'Admin' && $v['status'] === 'Active';
        if ($wasActiveAdmin && !$staysActiveAdmin && active_admin_count() <= 1) {
            $e['role'] = 'This is the only active Admin account. Make another account an active Admin first.';
        }
    }
    return [$v, $e];
}

/** Validate a new password and its confirmation. An empty password is allowed only when $optional. */
function user_validate_password(array $in, string $username, bool $optional): array
{
    $pw = is_string($in['password'] ?? null) ? $in['password'] : '';
    $confirm = is_string($in['password_confirm'] ?? null) ? $in['password_confirm'] : '';
    if ($pw === '' && $confirm === '' && $optional) {
        return [null, []];
    }
    if (strlen($pw) < PASSWORD_MIN || strlen($pw) > PASSWORD_MAX) {
        return [null, ['password' => 'Use a password of ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters.']];
    }
    if (strcasecmp($pw, $username) === 0) {
        return [null, ['password' => 'The password cannot be the same as the username.']];
    }
    if (!hash_equals($pw, $confirm)) {
        return [null, ['password_confirm' => 'The two passwords do not match.']];
    }
    return [password_hash($pw, PASSWORD_DEFAULT), []];
}

/**
 * UC-U04 rule: delete only an account with no linked profile that is not yours and not the last active Admin.
 * Returns ['kind' => delete|disable|blocked, 'title' => ..., 'text' => ...].
 */
function user_removal_policy(array $u, array $actor): array
{
    if ((int) $u['user_id'] === (int) $actor['user_id']) {
        return ['kind' => 'blocked', 'title' => 'You cannot remove your own account',
                'text' => 'Ask another administrator if this account should be disabled or deleted.'];
    }
    if ($u['role'] === 'Admin' && $u['status'] === 'Active' && active_admin_count() <= 1) {
        return ['kind' => 'blocked', 'title' => 'This is the only active Admin',
                'text' => 'Make another account an active Admin before removing this one.'];
    }
    if ($u['employee_id'] || $u['customer_id']) {
        $profile = $u['employee_id'] ? 'employee profile ' . employee_code($u['employee_id']) : 'customer profile';
        return ['kind' => 'disable', 'title' => 'Keep this account’s records',
                'text' => 'Permanent deletion is unavailable because this account is linked to ' . $profile
                        . ', which other records depend on. Disable it instead: the person can no longer sign in, and their history is kept.'];
    }
    return ['kind' => 'delete', 'title' => 'Confirm permanent deletion',
            'text' => 'This account has no linked employee or customer profile. Deleting it cannot be undone.'];
}

/** Account status badge, with a warning badge while sign-in is paused after failed attempts. */
function status_badge_user(array $u): string
{
    return status_badge($u['status']) . (user_is_locked($u) ? ' <span class="badge warn">Sign-in paused</span>' : '');
}
