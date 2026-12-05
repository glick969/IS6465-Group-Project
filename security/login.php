<?php
/**
 * UC-A01 Login. Verifies a username or email and password against the users table.
 * Security: CSRF token, input sanitization, prepared statements, password_verify(),
 * generic error messages, attempt limits, and a new session ID after sign-in.
 */
declare(strict_types=1);
require_once __DIR__ . '/../helper/layout.php';

start_secure_session();
$user = current_user();
$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null);
$identifier = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = clean_text($_POST['identifier'] ?? '', 120);
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    if (!csrf_valid()) {
        $error = 'Your sign-in form expired. Please try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Enter your username or email and your password.';
    } elseif (!preg_match('/^[A-Za-z0-9._@+-]+$/', $identifier) || strlen($password) > 128) {
        $error = 'The username, email, or password is incorrect.';   // reject unexpected input without detail
    } else {
        $result = attempt_login($identifier, $password);
        if ($result['ok']) {
            login_user($result['user']);
            redirect($next ?? role_home($result['user']['role']));
        }
        $error = $result['error'];
    }
}

$notices = [
    'login'     => 'Please sign in to continue.',
    'timeout'   => 'Your session ended after 30 minutes without activity. Please sign in again.',
    'loggedout' => 'You have been signed out.',
];
$reason = is_string($_GET['reason'] ?? null) ? $_GET['reason'] : '';

page_start('Sign in', 'Login');
?>
<div class="login-layout">
  <section class="panel login-panel" aria-labelledby="login-title">
    <span class="eyebrow">UC-A01 / SIGN IN</span>
    <h1 id="login-title">Sign in to the workshop</h1>
    <p class="muted">Employees and administrators manage products and materials. Customers can browse the catalog.</p>

    <?php if ($user): ?>
      <div class="notice success" role="status">
        Signed in as <strong><?= h($user['display_name']) ?></strong> (<?= h($user['role']) ?>).
        <a href="<?= h(role_home($user['role'])) ?>">Continue</a>
      </div>
      <form method="post" action="<?= h(app_url('security/logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit">Sign out</button>
      </form>
    <?php else: ?>
      <?php if ($error === '' && isset($notices[$reason])): ?>
        <div class="notice" role="status"><?= h($notices[$reason]) ?></div>
      <?php endif; ?>
      <form method="post" action="<?= h(app_url('security/login.php')) ?>" class="login-form" novalidate>
        <?= csrf_field() ?>
        <?php if ($next): ?><input type="hidden" name="next" value="<?= h($next) ?>"><?php endif; ?>
        <?php if ($error !== ''): ?>
          <div class="notice error" role="alert" id="login-error"><?= h($error) ?></div>
        <?php endif; ?>
        <div class="field">
          <label for="identifier">Username or email</label>
          <input id="identifier" name="identifier" type="text" autocomplete="username" required maxlength="120"
                 value="<?= h($identifier) ?>" autofocus<?= $error !== '' ? ' aria-describedby="login-error"' : '' ?>>
        </div>
        <div class="field">
          <label for="password">Password</label>
          <div class="password-row">
            <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="128">
            <button type="button" id="toggle-password" aria-controls="password" aria-pressed="false" hidden>Show</button>
          </div>
        </div>
        <div class="form-footer">
          <button class="primary" type="submit">Sign in</button>
          <a class="btn" href="<?= h(app_url('index.php')) ?>">Cancel</a>
        </div>
      </form>
      <p><small>Forgot your password? Contact a workshop administrator.</small></p>
    <?php endif; ?>
  </section>

  <aside class="panel aside">
    <span class="eyebrow">TEST ACCOUNTS · FICTIONAL</span>
    <h2>Try a role</h2>
    <p>These accounts exist only in the course database. Never enter a real email or password here.</p>
    <table class="mini-table">
      <caption class="visually-hidden">Test accounts</caption>
      <thead><tr><th scope="col">Role</th><th scope="col">Username</th><th scope="col">Password</th></tr></thead>
      <tbody>
        <tr><td>Admin</td><td>bsmith</td><td>mysecret</td></tr>
        <tr><td>Customer</td><td>pjones</td><td>acrobat</td></tr>
        <tr><td>Employee</td><td>amorgan</td><td>Workshop-2026</td></tr>
      </tbody>
    </table>
    <ul>
      <li>Passwords are stored only as <code>password_hash()</code> values and checked with <code>password_verify()</code>.</li>
      <li>A wrong username or password shows one general message, so the page does not reveal which accounts exist.</li>
      <li>After 5 failed attempts, sign-in pauses for 30 seconds.</li>
      <li>Sessions end after 30 minutes without activity, or when you sign out.</li>
    </ul>
  </aside>
</div>
<?php page_end('Security', ['password-toggle.js']); ?>
