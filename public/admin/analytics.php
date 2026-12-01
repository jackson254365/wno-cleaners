<?php
/**
 * Admin: reports and analytics (tables + charts) with CSV export.
 *   1. Service requests by type and status
 *   2. Problem reports by county / district and status
 *   3. Sales by product and category
 *   4. Monthly orders vs M-Pesa money collected
 *   5. M-Pesa payments by status
 */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login();

[$from, $to, $fromDate, $toDate] = report_range();

if (isset($_GET['export'])) {
    $name = $_GET['export'];
    $stamp = $fromDate . '_to_' . $toDate;
    switch ($name) {
        case 'requests':
            csv_download("requests-by-type-status-$stamp.csv", ['Service', 'Status', 'Total'], report_requests_by_type_status($from, $to));
        case 'problems':
            csv_download("problems-by-location-status-$stamp.csv", ['County', 'District', 'Status', 'Total'], report_problems_by_location_status($from, $to));
        case 'sales':
            csv_download("sales-by-product-$stamp.csv", ['Category', 'Product', 'Units', 'Revenue (KES)'], report_sales_by_product($from, $to));
        case 'monthly':
            csv_download("monthly-sales-$stamp.csv", ['Month', 'Orders', 'Ordered (KES)', 'Collected (KES)'], report_monthly_sales($from, $to));
        case 'payments':
            csv_download("mpesa-by-status-$stamp.csv", ['Status', 'Count', 'Amount (KES)'], report_payments_by_status($from, $to));
    }
}

$r1 = report_requests_by_type_status($from, $to);
$r2 = report_problems_by_location_status($from, $to);
$r3 = report_sales_by_product($from, $to);
$r3c = report_sales_by_category($from, $to);
$r4 = report_monthly_sales($from, $to);
$r5 = report_payments_by_status($from, $to);

$chart1 = [];
foreach ($r1 as $r) $chart1[REQUEST_TYPES[$r['request_type']] ?? $r['request_type']] = ($chart1[REQUEST_TYPES[$r['request_type']] ?? $r['request_type']] ?? 0) + (int) $r['total'];
$chart2 = [];
foreach ($r2 as $r) $chart2[$r['county'] . ' / ' . $r['sub_county']] = ($chart2[$r['county'] . ' / ' . $r['sub_county']] ?? 0) + (int) $r['total'];
$chart3 = [];
foreach ($r3c as $r) $chart3[$r['category']] = (int) $r['revenue'];
$chart4 = [];
foreach ($r4 as $r) $chart4[$r['period']] = (int) $r['collected'];

$exportLink = fn(string $k) => '?' . e(http_build_query(['from' => $fromDate, 'to' => $toDate, 'export' => $k]));

admin_start('Reports & analytics', 'analytics');
?>
<div class="panel">
  <form class="toolbar" method="get" style="margin:0">
    <label style="font-size:12px">From <input type="date" name="from" value="<?= e($fromDate) ?>"></label>
    <label style="font-size:12px">To <input type="date" name="to" value="<?= e($toDate) ?>"></label>
    <button class="btn btn-small" type="submit">Apply</button>
    <button class="btn btn-small btn-outline" type="button" onclick="window.print()">Print</button>
  </form>
</div>

<div class="panel"><div class="panel-head"><h2>1. Service requests by type and status</h2><a class="btn btn-small btn-outline" href="<?= $exportLink('requests') ?>"><?= icon('download', 13) ?> CSV</a></div>
  <div class="two-col"><div class="table-wrap"><table class="data-table"><thead><tr><th>Service</th><th>Status</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($r1 as $r): ?><tr><td><?= e(REQUEST_TYPES[$r['request_type']] ?? $r['request_type']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= (int) $r['total'] ?></td></tr><?php endforeach; ?>
    <?php if (!$r1): ?><tr><td colspan="3" class="muted">No requests in this period.</td></tr><?php endif; ?></tbody></table></div>
  <div><?= bar_chart($chart1) ?></div></div></div>

<div class="panel"><div class="panel-head"><h2>2. Problem reports by county / district and status</h2><a class="btn btn-small btn-outline" href="<?= $exportLink('problems') ?>"><?= icon('download', 13) ?> CSV</a></div>
  <div class="two-col"><div class="table-wrap"><table class="data-table"><thead><tr><th>County</th><th>District</th><th>Status</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($r2 as $r): ?><tr><td><?= e($r['county']) ?></td><td><?= e($r['sub_county']) ?></td><td><?= status_badge($r['status']) ?></td><td><?= (int) $r['total'] ?></td></tr><?php endforeach; ?>
    <?php if (!$r2): ?><tr><td colspan="4" class="muted">No problem reports in this period.</td></tr><?php endif; ?></tbody></table></div>
  <div><?= bar_chart($chart2, '', 'var(--blue)') ?></div></div></div>

<div class="panel"><div class="panel-head"><h2>3. Sales by product and category</h2><a class="btn btn-small btn-outline" href="<?= $exportLink('sales') ?>"><?= icon('download', 13) ?> CSV</a></div>
  <div class="two-col"><div class="table-wrap"><table class="data-table"><thead><tr><th>Category</th><th>Product</th><th>Units</th><th>Revenue</th></tr></thead><tbody>
    <?php foreach ($r3 as $r): ?><tr><td><?= e($r['category']) ?></td><td><?= e($r['product_name']) ?></td><td><?= (int) $r['units'] ?></td><td><?= e(kes($r['revenue'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$r3): ?><tr><td colspan="4" class="muted">No sales in this period.</td></tr><?php endif; ?></tbody></table></div>
  <div><p class="muted" style="font-size:12px;margin-top:0">Revenue by category (KES)</p><?= bar_chart($chart3, '', '#d9a400') ?></div></div></div>

<div class="panel"><div class="panel-head"><h2>4. Monthly orders and M-Pesa collected</h2><a class="btn btn-small btn-outline" href="<?= $exportLink('monthly') ?>"><?= icon('download', 13) ?> CSV</a></div>
  <div class="two-col"><div class="table-wrap"><table class="data-table"><thead><tr><th>Month</th><th>Orders</th><th>Ordered</th><th>Collected</th></tr></thead><tbody>
    <?php foreach ($r4 as $r): ?><tr><td><?= e($r['period']) ?></td><td><?= (int) $r['orders'] ?></td><td><?= e(kes($r['ordered'])) ?></td><td><?= e(kes($r['collected'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$r4): ?><tr><td colspan="4" class="muted">No orders in this period.</td></tr><?php endif; ?></tbody></table></div>
  <div><p class="muted" style="font-size:12px;margin-top:0">Collected per month (KES)</p><?= bar_chart($chart4) ?></div></div></div>

<div class="panel"><div class="panel-head"><h2>5. M-Pesa payments by status</h2><a class="btn btn-small btn-outline" href="<?= $exportLink('payments') ?>"><?= icon('download', 13) ?> CSV</a></div>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Status</th><th>Prompts</th><th>Amount</th></tr></thead><tbody>
    <?php foreach ($r5 as $r): ?><tr><td><?= status_badge($r['status']) ?></td><td><?= (int) $r['total'] ?></td><td><?= e(kes($r['amount'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$r5): ?><tr><td colspan="3" class="muted">No M-Pesa activity in this period.</td></tr><?php endif; ?></tbody></table></div></div>
<?php admin_end();
