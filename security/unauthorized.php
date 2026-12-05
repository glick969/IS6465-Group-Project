<?php
/** Shown when a signed-in user opens a page their role cannot use. Returns HTTP 403 Forbidden. */
declare(strict_types=1);
require_once __DIR__ . '/../helper/layout.php';

$user = require_login();
http_response_code(403);
$from = safe_next($_GET['from'] ?? null);

page_start('Access denied');
?>
<section class="panel" style="max-width:640px;margin:auto">
  <span class="eyebrow">403 / NOT AUTHORIZED</span>
  <h1>You don't have access to that page</h1>
  <p>
    You are signed in as <strong><?= h($user['display_name']) ?></strong> with the
    <strong><?= h($user['role']) ?></strong> role, which cannot open
    <?= $from ? '<code>' . h(parse_url($from, PHP_URL_PATH) ?: $from) . '</code>' : 'that page' ?>.
  </p>
  <p class="muted">If you need access, ask a workshop administrator to review your account role.</p>
  <div class="actions">
    <a class="btn primary" href="<?= h(role_home($user['role'])) ?>">Go to my start page</a>
    <form method="post" action="<?= h(app_url('security/logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit">Sign in as someone else</button>
    </form>
  </div>
</section>
<?php page_end('Security'); ?>
