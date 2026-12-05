<?php
/** UC-U04 Delete or disable user account (Admin only). Rules are re-checked inside the transaction. */
declare(strict_types=1);
require_once __DIR__ . '/../../helper/users.php';
require_once __DIR__ . '/../../helper/layout.php';
$actor = require_role(['Admin']);

$id = id_param();
$u = $id ? user_find($id) : null;
$error = '';

if ($u && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_valid()) {
        $error = 'The form expired. Please try again.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        $fresh = user_find($id);
        $policy = $fresh ? user_removal_policy($fresh, $actor) : null;
        if ($action === 'delete' && $policy && $policy['kind'] === 'delete') {
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$id]);
            $pdo->commit();
            flash('Account ' . $fresh['username'] . ' was deleted.');
            redirect('index.php');
        }
        if ($action === 'disable' && $policy && $policy['kind'] === 'disable' && $fresh['status'] === 'Active') {
            $pdo->prepare("UPDATE users SET status = 'Disabled' WHERE user_id = ?")->execute([$id]);
            $pdo->commit();
            flash('Account ' . $fresh['username'] . ' disabled. It can no longer sign in, and its records were kept.');
            redirect('view.php?id=' . $id);
        }
        $pdo->rollBack();
        $error = 'That change is not allowed for this account. Review the options below.';
        $u = $fresh;
    }
}

page_start('Remove user', 'Admin');
echo '<div class="breadcrumbs"><a href="../index.php">Admin</a> / <a href="index.php">Users</a> / Remove user</div>';
if (!$u) {
    http_response_code(404);
    echo '<div class="notice error" role="alert">User not found. <a href="index.php">Return to Users</a>.</div>';
    page_end('User Management');
    exit;
}
$policy = user_removal_policy($u, $actor);
?>
<div class="page-heading"><div><span class="eyebrow">UC-U04 / USER <?= (int) $u['user_id'] ?></span><h1>Remove user account</h1>
  <p>Check the account’s links before making a change.</p></div></div>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="panel">
  <h2><?= h($u['username']) ?> <span class="muted">/ <?= h($u['role']) ?></span></h2>
  <p><?= h($u['email']) ?> · <?= h($u['status']) ?><?= $u['profile_name'] ? ' · ' . h($u['profile_name']) : '' ?></p>
  <div class="notice <?= $policy['kind'] === 'delete' ? 'error' : '' ?>"><strong><?= h($policy['title']) ?></strong><p><?= h($policy['text']) ?></p></div>
  <?php if ($policy['kind'] === 'disable' && $u['status'] === 'Disabled'): ?><p>This account is already disabled. No change is needed.</p><?php endif; ?>
  <form method="post" class="actions">
    <?= csrf_field() ?>
    <?php if ($policy['kind'] === 'delete'): ?>
      <button class="danger" type="submit" name="action" value="delete">Confirm delete</button>
    <?php else: ?>
      <button type="button" disabled>Delete unavailable</button>
      <?php if ($policy['kind'] === 'disable' && $u['status'] === 'Active'): ?>
        <button class="primary" type="submit" name="action" value="disable">Confirm disable</button>
      <?php endif; ?>
    <?php endif; ?>
    <a class="btn" href="view.php?id=<?= (int) $u['user_id'] ?>">Cancel and keep account</a>
  </form>
  <p><small>No change happens until you confirm.</small></p>
</section>
<?php page_end('User Management'); ?>
