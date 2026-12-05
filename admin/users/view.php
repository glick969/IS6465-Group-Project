<?php
/** UC-U02 Read one user account (Admin only). */
declare(strict_types=1);
require_once __DIR__ . '/../../helper/users.php';
require_once __DIR__ . '/../../helper/layout.php';
$actor = require_role(['Admin']);

$id = id_param();
$u = $id ? user_find($id) : null;

page_start('User details', 'Admin');
echo '<div class="breadcrumbs"><a href="../index.php">Admin</a> / <a href="index.php">Users</a> / User details</div>';
if (!$u) {
    http_response_code(404);
    echo '<div class="notice error" role="alert">User not found. <a href="index.php">Return to Users</a>.</div>';
    page_end('User Management');
    exit;
}
$policy = user_removal_policy($u, $actor);
?>
<?= flash_html() ?>
<div class="page-heading">
  <div><span class="eyebrow">UC-U02 / USER <?= (int) $u['user_id'] ?></span><h1><?= h($u['username']) ?></h1>
    <p><?= h($u['role']) ?> &nbsp; <?= status_badge_user($u) ?><?= (int) $u['user_id'] === (int) $actor['user_id'] ? ' <span class="badge">You</span>' : '' ?></p></div>
  <div class="actions"><a class="btn primary" href="edit.php?id=<?= (int) $u['user_id'] ?>">Edit account</a></div>
</div>
<div class="details">
  <section class="panel"><h2 class="section-title">Account</h2><dl>
    <div><dt>Username</dt><dd><?= h($u['username']) ?></dd></div>
    <div><dt>Email</dt><dd><?= h($u['email']) ?></dd></div>
    <div><dt>Role</dt><dd><?= h($u['role']) ?></dd></div>
    <div><dt>Status</dt><dd><?= h($u['status']) ?></dd></div>
    <div><dt>Last sign-in</dt><dd><?= $u['last_login'] ? h(nice_date($u['last_login'], true)) : 'Never' ?></dd></div>
    <div><dt>Created</dt><dd><?= h(nice_date($u['created_at'])) ?></dd></div>
    <div><dt>Recent failed sign-ins</dt><dd><?= (int) $u['failed_attempts'] ?><?= user_is_locked($u) ? ' (sign-in paused)' : '' ?></dd></div>
    <div><dt>Password</dt><dd>Stored as a one-way hash</dd></div>
  </dl></section>
  <aside class="panel"><span class="eyebrow">LINKED PROFILE</span>
    <?php if ($u['employee_id']): ?>
      <h2><?= h($u['profile_name']) ?></h2><p>Employee <?= employee_code($u['employee_id']) ?></p>
      <a href="../../employees/view.php?id=<?= (int) $u['employee_id'] ?>">Open employee record</a>
    <?php elseif ($u['customer_id']): ?>
      <h2><?= h($u['profile_name']) ?></h2><p>Customer profile #<?= (int) $u['customer_id'] ?></p>
    <?php else: ?>
      <h2>None</h2><p class="muted">This account is not linked to an employee or customer profile.</p>
    <?php endif; ?>
  </aside>
</div>
<section class="panel danger-zone"><h2 class="section-title">Disable or delete</h2>
  <p><?= h($policy['text']) ?></p>
  <div class="actions">
    <?php if ($policy['kind'] !== 'blocked'): ?>
      <a class="btn <?= $policy['kind'] === 'delete' ? 'danger' : '' ?>" href="delete.php?id=<?= (int) $u['user_id'] ?>"><?= $policy['kind'] === 'delete' ? 'Delete account' : 'Review removal options' ?></a>
    <?php endif; ?>
    <a class="btn" href="index.php">Back to users</a>
  </div>
</section>
<?php page_end('User Management'); ?>
