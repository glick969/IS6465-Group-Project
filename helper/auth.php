<?php
/**
 * Authentication, session management, and role-based authorization.
 *
 * Protected page:   <?php require_once __DIR__ . '/../helper/auth.php'; require_role(['Admin', 'Employee']); ?>
 * Any signed-in user: require_login();
 * Public page:      start_secure_session();  (so the navigation can show who is signed in)
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

const KF_ROLES             = ['Admin', 'Employee', 'Customer'];
const KF_STAFF             = ['Admin', 'Employee'];
const MAX_LOGIN_ATTEMPTS   = 5;      // failed attempts before a pause
const LOCKOUT_SECONDS      = 30;     // length of the pause
const SESSION_IDLE_SECONDS = 1800;   // sign out after 30 minutes without activity

/** Start the session with hardened cookie settings. Safe to call more than once. */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');   // reject session IDs the server did not create
    ini_set('session.use_only_cookies', '1');  // never accept a session ID from the URL
    session_name('KFSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,                    // JavaScript cannot read the session cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * The signed-in user, re-checked against the database on every request, or null.
 * A disabled account, a deleted account, or an idle session ends the session immediately.
 */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    start_secure_session();
    if (empty($_SESSION['user_id'])) {
        return $user = null;
    }
    if (time() - (int) ($_SESSION['last_activity'] ?? 0) > SESSION_IDLE_SECONDS) {
        logout_user();
        $GLOBALS['kf_session_expired'] = true;
        return $user = null;
    }
    $stmt = db()->prepare(
        "SELECT u.user_id, u.username, u.email, u.role, u.status, e.employee_id, c.customer_id,
                COALESCE(e.first_name || ' ' || e.last_name, c.first_name || ' ' || c.last_name, u.username) AS display_name
           FROM users u
           LEFT JOIN employees e ON e.user_id = u.user_id
           LEFT JOIN customers c ON c.user_id = u.user_id
          WHERE u.user_id = ?"
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row || $row['status'] !== 'Active') {
        logout_user();
        return $user = null;
    }
    $_SESSION['last_activity'] = time();
    return $user = $row;
}

/** Send visitors who are not signed in to the login page, then bring them back. */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        $reason = !empty($GLOBALS['kf_session_expired']) ? 'timeout' : 'login';
        start_secure_session();
        redirect(app_url('security/login.php') . '?reason=' . $reason . '&next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $user;
}

/** Allow only the listed roles. Anyone else who is signed in sees the unauthorized page. */
function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        redirect(app_url('security/unauthorized.php') . '?from=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $user;
}

function has_role(array $roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], $roles, true);
}

/** Where each role lands after signing in. */
function role_home(string $role): string
{
    return match ($role) {
        'Admin'    => app_url('admin/index.php'),
        'Employee' => app_url('materials/index.php'),
        default    => app_url('products/catalog.php'),
    };
}

/**
 * Check a username or email and password.
 * Returns ['ok' => true, 'user' => row] or ['ok' => false, 'error' => message].
 * Messages never reveal whether an account exists.
 */
function attempt_login(string $identifier, string $password): array
{
    $general = 'The username, email, or password is incorrect.';
    $now = time();

    // Session-level pause, so guessing different usernames from one browser is slowed too.
    if (($_SESSION['login_locked_until'] ?? 0) > $now) {
        return ['ok' => false, 'error' => lockout_message($_SESSION['login_locked_until'] - $now)];
    }

    $stmt = db()->prepare('SELECT user_id, username, role, status, password_hash, failed_attempts, locked_until
                             FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$identifier, $identifier]);
    $account = $stmt->fetch() ?: null;

    if ($account && $account['locked_until'] !== null) {
        $until = strtotime($account['locked_until'] . ' UTC');
        if ($until > $now) {
            return ['ok' => false, 'error' => lockout_message($until - $now)];
        }
    }

    // Verify against a dummy hash when the account does not exist, so response time does not reveal it.
    $hash = $account['password_hash'] ?? dummy_hash();
    $verified = password_verify($password, $hash);

    if ($account && $verified && $account['status'] === 'Active') {
        $update = db()->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = ? WHERE user_id = ?");
        $update->execute([date('Y-m-d H:i:s'), $account['user_id']]);
        if (password_needs_rehash($account['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $account['user_id']]);
        }
        unset($_SESSION['login_failures'], $_SESSION['login_locked_until']);
        return ['ok' => true, 'user' => $account];
    }

    // Count the failure for this browser session and, if the account exists, for the account.
    $_SESSION['login_failures'] = ($_SESSION['login_failures'] ?? 0) + 1;
    if ($_SESSION['login_failures'] >= MAX_LOGIN_ATTEMPTS) {
        $_SESSION['login_failures'] = 0;
        $_SESSION['login_locked_until'] = $now + LOCKOUT_SECONDS;
    }
    if ($account && !$verified) {
        $failures = (int) $account['failed_attempts'] + 1;
        $lockedUntil = null;
        if ($failures >= MAX_LOGIN_ATTEMPTS) {
            $failures = 0;
            $lockedUntil = gmdate('Y-m-d H:i:s', $now + LOCKOUT_SECONDS);
        }
        db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE user_id = ?')
            ->execute([$failures, $lockedUntil, $account['user_id']]);
    }
    return ['ok' => false, 'error' => $general];
}

function lockout_message(int $seconds): string
{
    return 'Too many failed attempts. Please wait ' . max(1, $seconds) . ' seconds and try again.';
}

function dummy_hash(): string
{
    static $hash = null;
    return $hash ??= password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
}

/** Start a fresh session for the user. A new session ID prevents session fixation. */
function login_user(array $account): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION = [
        'user_id'       => (int) $account['user_id'],
        'role'          => $account['role'],
        'login_at'      => time(),
        'last_activity' => time(),
        'csrf'          => bin2hex(random_bytes(32)),
    ];
}

/** Clear session data, expire the cookie, and destroy the session on the server. */
function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => $p['httponly'], 'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/**
 * Main navigation, shown according to the visitor's role.
 * Staff links appear only for Admin and Employee; the account area shows Sign out when signed in.
 */
function site_nav(string $current = ''): string
{
    $user = current_user();
    $links = [['Home', 'index.php'], ['Customer catalog', 'products/catalog.php']];
    if ($user && in_array($user['role'], KF_STAFF, true)) {
        array_splice($links, 1, 0, [['Products', 'products/index.php']]);
        $links[] = ['Raw materials', 'materials/index.php'];
        $links[] = ['Employees', 'employees/index.php'];
        $links[] = ['Customers', 'customers/index.php'];
    }
    if ($user && $user['role'] === 'Customer' && $user['customer_id']) {
        $links[] = ['Cart', 'shop/cart.php'];
    }
    if ($user && $user['role'] === 'Admin') {
        $links[] = ['Admin', 'admin/index.php'];
    }
    $html = '<nav aria-label="Main navigation">';
    foreach ($links as [$label, $path]) {
        $attr = $label === $current ? ' aria-current="page"' : '';
        $html .= '<a href="' . h(app_url($path)) . '"' . $attr . '>' . h($label) . '</a>';
    }
    if ($user) {
        $html .= '<span class="nav-user">' . h($user['display_name']) . ' <small>' . h($user['role']) . '</small></span>'
            . '<form class="nav-logout" method="post" action="' . h(app_url('security/logout.php')) . '">' . csrf_field()
            . '<button type="submit">Sign out</button></form>';
    } else {
        $attr = $current === 'Login' ? ' aria-current="page"' : '';
        $html .= '<a href="' . h(app_url('security/login.php')) . '"' . $attr . '>Login</a>';
    }
    return $html . '</nav>';
}
