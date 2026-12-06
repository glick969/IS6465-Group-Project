<?php
declare(strict_types=1);
require_once __DIR__ . '/products.php';

function product_form(?int $id): void
{
    require_role(KF_STAFF);
    $editing = $id !== null;
    $product = $editing ? product_find($id) : ['status' => 'Active'];
    if (!$product) {
        flash('Product not found.', 'error');
        redirect(app_url('products/index.php'));
    }
    $employees = db()->query('SELECT employee_id, first_name, last_name FROM employees ORDER BY last_name, first_name')->fetchAll();
    $fields = [
        'product_name' => 'Product name', 'ski_type' => 'Ski type', 'size_cm' => 'Length (cm)',
        'construction_makeup' => 'Construction', 'selling_price' => 'Selling price (USD)',
        'manufacturing_cost' => 'Manufacturing cost (USD)', 'finished_quantity' => 'Finished pairs',
        'responsible_employee_id' => 'Responsible employee', 'status' => 'Status',
    ];
    $originalStock = $editing ? (int) $product['finished_quantity'] : null;
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$product, $errors] = product_validate($_POST, $employees);
        if (!csrf_valid()) {
            $errors['csrf'] = 'Your form session expired. Please submit again.';
        }
        if ($editing) {
            $originalStock = filter_var($_POST['original_stock'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($originalStock === false) {
                $errors['finished_quantity'] = 'Reload the product before editing stock.';
                $originalStock = (int) product_find($id)['finished_quantity'];
            }
        }
        if (!$errors) {
            try {
                if ($editing) {
                    $stmt = db()->prepare('UPDATE products SET product_name=?, ski_type=?, size_cm=?, construction_makeup=?,
                        selling_price=?, manufacturing_cost=?, finished_quantity=?, responsible_employee_id=?, status=? WHERE product_id=? AND finished_quantity=?');
                    $stmt->execute([...array_values($product), $id, $originalStock]);
                    if ($stmt->rowCount() !== 1) {
                        flash('The product or its stock changed. Review the current values before editing again.', 'error');
                        redirect(app_url('products/edit.php?id=' . $id));
                    }
                } else {
                    $stmt = db()->prepare('INSERT INTO products (product_name, ski_type, size_cm, construction_makeup, selling_price,
                        manufacturing_cost, finished_quantity, responsible_employee_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute(array_values($product));
                    $id = (int) db()->lastInsertId();
                }
                flash($editing ? 'Product updated.' : 'Product created.');
                redirect(app_url('products/view.php?id=' . $id));
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $errors['save'] = 'The product could not be saved. Verify the employee still exists and try again.';
            }
        }
    }
    $title = $editing ? 'Edit product' : 'Add product';
    page_start($title, 'Products');
    ?>
    <div class="breadcrumbs"><a href="index.php">Products</a> / <?= h($title) ?></div>
    <h1><?= h($title) ?></h1>
    <?= flash_html() ?>
    <?= error_summary($errors) ?>
    <form class="panel form-grid" method="post">
      <?= csrf_field() ?>
      <?php if ($editing): ?><input type="hidden" name="original_stock" value="<?= (int) $originalStock ?>"><?php endif ?>
      <?php foreach ($fields as $key => $label):
          $value = (string) ($product[$key] ?? '');
          $options = match ($key) {
              'ski_type' => SKI_TYPES, 'construction_makeup' => SKI_CONSTRUCTIONS,
              'status' => PRODUCT_STATUSES, default => null,
          };
          ?>
          <div class="field"><label for="<?= h($key) ?>"><?= h($label) ?></label>
          <?php if ($key === 'responsible_employee_id'): ?>
            <select id="<?= h($key) ?>" name="<?= h($key) ?>" required<?= invalid_attr($errors, $key) ?>>
              <option value="">Select an employee</option>
              <?php foreach ($employees as $employee): ?>
                <option value="<?= (int) $employee['employee_id'] ?>"<?= $value === (string) $employee['employee_id'] ? ' selected' : '' ?>><?= h($employee['first_name'] . ' ' . $employee['last_name']) ?></option>
              <?php endforeach ?>
            </select>
          <?php elseif ($options !== null): ?>
            <select id="<?= h($key) ?>" name="<?= h($key) ?>" required<?= invalid_attr($errors, $key) ?>><?= options_html($options, $value, 'Select an option') ?></select>
          <?php else: ?>
            <input id="<?= h($key) ?>" name="<?= h($key) ?>" value="<?= h($value) ?>" required<?= invalid_attr($errors, $key) ?>>
          <?php endif ?>
          <?= field_error($errors, $key) ?></div>
      <?php endforeach ?>
      <div class="form-actions"><button class="primary">Save product</button> <a href="index.php">Cancel</a></div>
    </form>
    <?php
    page_end('Product Management');
}
