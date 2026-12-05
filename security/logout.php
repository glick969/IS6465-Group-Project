<?php
/**
 * Logout. Accepts only a POST with a valid CSRF token, so another site cannot sign users out.
 * Clears the session data, expires the session cookie, and calls session_destroy().
 */
declare(strict_types=1);
require_once __DIR__ . '/../helper/layout.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    logout_user();
    redirect(app_url('security/login.php') . '?reason=loggedout');
}

$user = current_user();
if ($user === null) {
    redirect(app_url('security/login.php'));
}

// A GET request, or a POST with an expired token: ask the user to confirm.
page_start('Sign out');
?>
<section class="panel" style="max-width:560px;margin:auto">
  <span class="eyebrow">SIGN OUT</span>
  <h1>Sign out of Kitten Factory?</h1>
  <p>You are signed in as <strong><?= h($user['display_name']) ?></strong> (<?= h($user['role']) ?>).</p>
  <form method="post" action="<?= h(app_url('security/logout.php')) ?>" class="actions">
    <?= csrf_field() ?>
    <button class="primary" type="submit">Sign out</button>
    <a class="btn" href="<?= h(role_home($user['role'])) ?>">Cancel</a>
  </form>
</section>
<?php page_end('Security'); ?>
