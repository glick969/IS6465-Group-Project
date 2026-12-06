<?php
declare(strict_types=1);
require_once __DIR__ . '/customers.php';

function customer_form(?int $id): void
{
    $actor = require_role(KF_STAFF);
    $editing = $id !== null;
    $customer = $editing ? customer_find($id) : [];
    if ($customer === null) {
        flash('Customer not found.', 'error');
        redirect(app_url('customers/index.php'));
    }
    $accounts = $editing ? [] : db()->query(
        "SELECT user_id, username FROM users WHERE role = 'Customer'
         AND NOT EXISTS (SELECT 1 FROM customers WHERE user_id = users.user_id) ORDER BY username"
    )->fetchAll();
    $errors = [];
    $accountId = id_param('user_id');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$customer, $errors] = customer_fields($_POST);
        if (!csrf_valid()) {
            $errors['csrf'] = 'Your form session expired. Please submit again.';
        }
        if (!$editing && !in_array($accountId, array_map('intval', array_column($accounts, 'user_id')), true)) {
            $errors['user_id'] = 'Select an unlinked Customer account.';
        }
        if (!$errors) {
            try {
                if ($editing) {
                    $stmt = db()->prepare('UPDATE customers SET first_name=?, last_name=?, street=?, city=?, state=?, zip=?, phone=? WHERE customer_id=?');
                    $stmt->execute([...array_values($customer), $id]);
                } else {
                    $stmt = db()->prepare("INSERT INTO customers (first_name, last_name, street, city, state, zip, phone, user_id)
                        SELECT ?, ?, ?, ?, ?, ?, ?, user_id FROM users WHERE user_id = ? AND role = 'Customer'
                        AND NOT EXISTS (SELECT 1 FROM customers WHERE user_id = users.user_id)");
                    $stmt->execute([...array_values($customer), $accountId]);
                    $id = (int) db()->lastInsertId();
                }
                if ($stmt->rowCount() === 1) {
                    flash($editing ? 'Customer updated.' : 'Customer created.');
                    redirect(app_url('customers/view.php?id=' . $id));
                }
                $errors['save'] = 'The customer or account changed. Reload the page and try again.';
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $errors['save'] = 'The customer could not be saved. Try again.';
            }
        }
    }
    $title = $editing ? 'Edit customer' : 'Add customer';
    page_start($title, 'Customers');
    ?>
    <div class="breadcrumbs"><a href="index.php">Customers</a> / <?= h($title) ?></div>
    <h1><?= h($title) ?></h1>
    <?= error_summary($errors) ?>
    <?php if (!$editing && !$accounts): ?>
      <p class="notice">An unlinked Customer sign-in is needed before creating a profile.
      <?php if ($actor['role'] === 'Admin'): ?><a href="../admin/users/create.php">Create a Customer account</a><?php else: ?>Ask an administrator to create one.<?php endif ?></p>
    <?php else: ?>
    <form class="panel form-grid" method="post">
      <?= csrf_field() ?>
      <?php if (!$editing): ?>
      <div class="field"><label for="user_id">Customer account</label><select id="user_id" name="user_id" required<?= invalid_attr($errors, 'user_id') ?>>
        <option value="">Select an account</option>
        <?php foreach ($accounts as $account): ?>
        <option value="<?= (int) $account['user_id'] ?>"<?= $accountId === (int) $account['user_id'] ? ' selected' : '' ?>><?= h($account['username']) ?></option>
        <?php endforeach ?>
      </select><?= field_error($errors, 'user_id') ?></div>
      <?php endif ?>
      <?php foreach (CUSTOMER_FIELDS as $key => [$label, $limit]): ?>
        <div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label>
        <input id="<?= h($key) ?>" name="<?= h($key) ?>" maxlength="<?= $limit ?>" value="<?= h($customer[$key] ?? '') ?>"<?= $key !== 'phone' ? ' required' : '' ?><?= invalid_attr($errors, $key) ?>>
        <?= field_error($errors, $key) ?></div>
      <?php endforeach ?>
      <div class="form-actions"><button class="primary">Save customer</button> <a href="index.php">Cancel</a></div>
    </form>
    <?php endif;
    page_end('Customer Management');
}
