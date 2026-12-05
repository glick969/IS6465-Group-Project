<?php
/**
 * UC-R01 Admin sales report (interactive use case): net sales for a period, broken down by month,
 * and the most and least popular products with their responsible employees.
 *
 * Counting rules:
 *  - Sales count orders that are Paid, Shipped, or Delivered, by order date. Pending and Cancelled orders are excluded.
 *  - Each order line counts at its unit_price, the price at the time of sale.
 *  - Refunds count returns by return date. Net sales = gross sales − refunds.
 *  - Popularity ranks products by net pairs sold (pairs sold − pairs returned), then by revenue.
 */
declare(strict_types=1);
require_once __DIR__ . '/../helper/layout.php';
require_role(['Admin']);

const SOLD_STATUSES = "('Paid', 'Shipped', 'Delivered')";

// ---------- Period ----------
$today = today();
$presets = [
    'last12' => ['Last 12 months', date('Y-m-d', strtotime('first day of this month -11 months')), $today],
    'ytd'    => [date('Y') . ' to date', date('Y-01-01'), $today],
    'month'  => ['This month', date('Y-m-01'), $today],
    'lastmonth' => ['Last month', date('Y-m-d', strtotime('first day of last month')), date('Y-m-d', strtotime('last day of last month'))],
    'all'    => ['All time', (string) (db()->query('SELECT COALESCE(MIN(date(order_date)), date(\'now\')) FROM orders')->fetchColumn()), $today],
];
$preset = is_string($_GET['preset'] ?? null) && isset($presets[$_GET['preset']]) ? $_GET['preset'] : '';
$start = clean_text($_GET['start'] ?? '', 10);
$end = clean_text($_GET['end'] ?? '', 10);
$error = '';
if ($preset !== '' || ($start === '' && $end === '')) {
    [, $start, $end] = $presets[$preset ?: 'last12'];
    $preset = $preset ?: 'last12';
} elseif (!is_date($start) || !is_date($end)) {
    $error = 'Enter a valid start and end date.';
} elseif ($start > $end) {
    $error = 'The start date must be on or before the end date.';
}
if ($error) {
    [, $start, $end] = $presets['last12'];
}
$period = [$start, $end];

// ---------- Totals ----------
$sales = db()->prepare(
    'SELECT COUNT(DISTINCT o.order_id) AS orders, COALESCE(SUM(l.quantity), 0) AS pairs,
            COALESCE(SUM(l.quantity * l.unit_price), 0) AS gross
       FROM orders o JOIN order_lines l ON l.order_id = o.order_id
      WHERE o.status IN ' . SOLD_STATUSES . ' AND date(o.order_date) BETWEEN ? AND ?'
);
$sales->execute($period);
$sales = $sales->fetch();

$refunds = db()->prepare('SELECT COUNT(*) AS returns, COALESCE(SUM(quantity), 0) AS pairs, COALESCE(SUM(refund_amount), 0) AS amount
                            FROM returns WHERE return_date BETWEEN ? AND ?');
$refunds->execute($period);
$refunds = $refunds->fetch();
$net = (float) $sales['gross'] - (float) $refunds['amount'];

// ---------- By month ----------
$byMonth = [];
for ($m = substr($start, 0, 7); $m <= substr($end, 0, 7); $m = date('Y-m', strtotime($m . '-01 +1 month'))) {
    $byMonth[$m] = ['orders' => 0, 'pairs' => 0, 'gross' => 0.0, 'refunds' => 0.0];
}
$monthly = db()->prepare(
    "SELECT strftime('%Y-%m', o.order_date) AS month, COUNT(DISTINCT o.order_id) AS orders,
            SUM(l.quantity) AS pairs, SUM(l.quantity * l.unit_price) AS gross
       FROM orders o JOIN order_lines l ON l.order_id = o.order_id
      WHERE o.status IN " . SOLD_STATUSES . " AND date(o.order_date) BETWEEN ? AND ?
      GROUP BY month"
);
$monthly->execute($period);
foreach ($monthly as $r) {
    $byMonth[$r['month']] = ['orders' => (int) $r['orders'], 'pairs' => (int) $r['pairs'], 'gross' => (float) $r['gross'], 'refunds' => 0.0];
}
$monthlyRefunds = db()->prepare("SELECT strftime('%Y-%m', return_date) AS month, SUM(refund_amount) AS amount
                                   FROM returns WHERE return_date BETWEEN ? AND ? GROUP BY month");
$monthlyRefunds->execute($period);
foreach ($monthlyRefunds as $r) {
    $byMonth[$r['month']]['refunds'] = (float) $r['amount'];
}
$maxNet = max(1.0, ...array_map(fn($m) => $m['gross'] - $m['refunds'], array_values($byMonth) ?: [['gross' => 0, 'refunds' => 0]]));

// ---------- Product popularity (JOIN products, employees, order lines, orders, returns) ----------
$popularity = db()->prepare(
    "SELECT p.product_id, p.product_name, p.ski_type, p.status, e.employee_id,
            e.first_name || ' ' || e.last_name AS responsible,
            COALESCE(s.pairs, 0) AS pairs, COALESCE(s.revenue, 0) AS revenue,
            COALESCE(r.returned, 0) AS returned, COALESCE(s.pairs, 0) - COALESCE(r.returned, 0) AS net_pairs
       FROM products p
       JOIN employees e ON e.employee_id = p.responsible_employee_id
       LEFT JOIN (SELECT l.product_id, SUM(l.quantity) AS pairs, SUM(l.quantity * l.unit_price) AS revenue
                    FROM order_lines l JOIN orders o ON o.order_id = l.order_id
                   WHERE o.status IN " . SOLD_STATUSES . " AND date(o.order_date) BETWEEN ? AND ?
                   GROUP BY l.product_id) s ON s.product_id = p.product_id
       LEFT JOIN (SELECT l.product_id, SUM(rt.quantity) AS returned
                    FROM returns rt JOIN order_lines l ON l.line_id = rt.line_id
                   WHERE rt.return_date BETWEEN ? AND ?
                   GROUP BY l.product_id) r ON r.product_id = p.product_id
      WHERE p.status = 'Active' OR s.pairs IS NOT NULL
      ORDER BY net_pairs DESC, revenue DESC, p.product_name"
);
$popularity->execute([$start, $end, $start, $end]);
$products = $popularity->fetchAll();
$most = array_slice($products, 0, 5);
$activeOnly = array_values(array_filter($products, fn($p) => $p['status'] === 'Active'));
$least = array_slice(array_reverse($activeOnly), 0, 5);

function product_rows(array $rows): string
{
    if (!$rows) {
        return '<tr><td colspan="6" class="muted">No products in this period.</td></tr>';
    }
    $html = '';
    foreach ($rows as $p) {
        $html .= '<tr><td><strong>' . h($p['product_name']) . '</strong><small>' . product_code($p['product_id']) . ' · ' . h($p['ski_type'])
            . ($p['status'] === 'Inactive' ? ' · inactive' : '') . '</small></td>'
            . '<td class="right">' . (int) $p['pairs'] . '</td><td class="right">' . (int) $p['returned'] . '</td>'
            . '<td class="right"><strong>' . (int) $p['net_pairs'] . '</strong></td><td class="right">' . money($p['revenue']) . '</td>'
            . '<td>' . employee_code($p['employee_id']) . ' · ' . h($p['responsible']) . '</td></tr>';
    }
    return $html;
}
$head = '<thead><tr><th scope="col">Product</th><th scope="col" class="right">Pairs sold</th><th scope="col" class="right">Returned</th>'
      . '<th scope="col" class="right">Net pairs</th><th scope="col" class="right">Revenue</th><th scope="col">Responsible employee</th></tr></thead>';

page_start('Sales report', 'Admin');
?>
<div class="breadcrumbs"><a href="index.php">Admin</a> / Sales report</div>
<div class="page-heading"><div><span class="eyebrow">UC-R01 / SALES REPORT</span><h1>Sales report</h1>
  <p><?= h(nice_date($start)) ?> to <?= h(nice_date($end)) ?></p></div></div>
<?php if ($error): ?><div class="notice error" role="alert"><?= h($error) ?> Showing the last 12 months instead.</div><?php endif; ?>

<form class="toolbar" method="get" aria-label="Report period">
  <div class="field"><label for="start">Start date</label><input id="start" name="start" type="date" value="<?= h($start) ?>"></div>
  <div class="field"><label for="end">End date</label><input id="end" name="end" type="date" value="<?= h($end) ?>"></div>
  <button type="submit" class="primary">Run report</button>
</form>
<p class="preset-links">Quick periods:
  <?php foreach ($presets as $key => [$label]): ?>
    <a href="?preset=<?= h($key) ?>"<?= $key === $preset ? ' aria-current="true"' : '' ?>><?= h($label) ?></a>
  <?php endforeach; ?>
</p>

<div class="metrics metrics-4">
  <div class="metric"><b><?= money($net) ?></b><span>Net sales (gross − refunds)</span></div>
  <div class="metric"><b><?= money($sales['gross']) ?></b><span>Gross sales · <?= (int) $sales['orders'] ?> orders</span></div>
  <div class="metric"><b><?= money($refunds['amount']) ?></b><span>Refunds · <?= (int) $refunds['returns'] ?> returns</span></div>
  <div class="metric"><b><?= (int) $sales['pairs'] ?></b><span>Pairs sold · <?= $sales['orders'] ? money((float) $sales['gross'] / (int) $sales['orders']) : '$0.00' ?> per order</span></div>
</div>

<section class="panel"><h2 class="section-title">Net sales by month</h2>
  <div class="table-wrap"><table>
    <caption class="visually-hidden">Orders, gross sales, refunds, and net sales for each month in the period</caption>
    <thead><tr><th scope="col">Month</th><th scope="col" class="right">Orders</th><th scope="col" class="right">Pairs</th>
      <th scope="col" class="right">Gross</th><th scope="col" class="right">Refunds</th><th scope="col" class="right">Net</th><th scope="col" style="width:30%"><span class="visually-hidden">Net sales bar</span></th></tr></thead>
    <tbody>
    <?php foreach ($byMonth as $month => $m): $mNet = $m['gross'] - $m['refunds']; ?>
      <tr><td><?= h(date('M Y', strtotime($month . '-01'))) ?></td><td class="right"><?= $m['orders'] ?></td><td class="right"><?= $m['pairs'] ?></td>
        <td class="right"><?= money($m['gross']) ?></td><td class="right"><?= $m['refunds'] ? '−' . money($m['refunds']) : money(0) ?></td>
        <td class="right"><strong><?= money($mNet) ?></strong></td>
        <td aria-hidden="true"><?php if ($mNet > 0): ?><span class="bar" style="width:<?= round($mNet / $maxNet * 100, 1) ?>%"></span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th scope="row">Total</th><td class="right"><?= (int) $sales['orders'] ?></td><td class="right"><?= (int) $sales['pairs'] ?></td>
      <td class="right"><?= money($sales['gross']) ?></td><td class="right">−<?= money($refunds['amount']) ?></td><td class="right"><strong><?= money($net) ?></strong></td><td></td></tr></tfoot>
  </table></div>
</section>

<div class="report-grid">
  <section class="panel"><h2 class="section-title">Most popular products</h2>
    <div class="table-wrap"><table><caption class="visually-hidden">Top 5 products by net pairs sold</caption><?= $head ?><tbody><?= product_rows($most) ?></tbody></table></div>
  </section>
  <section class="panel"><h2 class="section-title">Least popular active products</h2>
    <div class="table-wrap"><table><caption class="visually-hidden">Bottom 5 active products by net pairs sold</caption><?= $head ?><tbody><?= product_rows($least) ?></tbody></table></div>
  </section>
</div>

<details class="panel all-products"><summary>All products in this period (<?= count($products) ?>)</summary>
  <div class="table-wrap"><table><caption class="visually-hidden">Every active product, plus inactive products with sales, ranked by net pairs</caption><?= $head ?><tbody><?= product_rows($products) ?></tbody></table></div>
</details>

<p class="muted"><small>Sales count Paid, Shipped, and Delivered orders by order date, at the price charged on each order line. Pending and cancelled orders are excluded.
  Refunds count returns by return date. Popularity ranks by net pairs sold (sold minus returned), then by revenue.</small></p>
<?php page_end('Sales Report'); ?>
