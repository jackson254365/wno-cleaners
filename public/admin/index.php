<?php
/** Admin dashboard: key numbers, latest activity and quick links. */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login();

$s = dashboard_stats();
$latestRequests = db_all('SELECT id, ref_code, request_type, full_name, ward, status, created_at FROM service_requests ORDER BY created_at DESC, id DESC LIMIT 5');
$latestReports = db_all('SELECT id, ref_code, issue_type, full_name, ward, status, created_at FROM waste_reports ORDER BY created_at DESC, id DESC LIMIT 5');
$latestOrders = db_all('SELECT id, ref_code, customer_name, total_amount, amount_paid, status, created_at FROM orders ORDER BY created_at DESC, id DESC LIMIT 5');
$byStatus = [];
foreach (db_all('SELECT status, COUNT(*) AS n FROM service_requests GROUP BY status') as $r) $byStatus[ucwords(str_replace('_', ' ', $r['status']))] = (int) $r['n'];

admin_start('Dashboard', 'dashboard');
?>
<div class="stat-grid">
  <div class="stat-card"><a href="<?= e(url('admin/requests.php?status=new')) ?>"><span class="service-icon green-icon"><?= icon('truck', 22) ?></span><div><strong><?= $s['new_requests'] ?></strong><span>New service requests</span></div></a></div>
  <div class="stat-card"><a href="<?= e(url('admin/problem-reports.php?status=new')) ?>"><span class="service-icon blue-icon"><?= icon('circle-alert', 22) ?></span><div><strong><?= $s['new_reports'] ?></strong><span>New problem reports</span></div></a></div>
  <div class="stat-card"><a href="<?= e(url('admin/orders.php')) ?>"><span class="service-icon yellow-icon"><?= icon('shopping-bag', 22) ?></span><div><strong><?= $s['open_orders'] ?></strong><span>Open orders</span></div></a></div>
  <div class="stat-card"><a href="<?= e(url('admin/payments.php')) ?>"><span class="service-icon green-icon"><?= icon('banknote', 22) ?></span><div><strong><?= e(kes($s['collected'])) ?></strong><span>M-Pesa collected (<?= e(kes($s['collected_today'])) ?> today)</span></div></a></div>
</div>

<div class="two-col">
  <div class="panel"><div class="panel-head"><h2>Latest service requests</h2><a class="btn btn-small btn-outline" href="<?= e(url('admin/requests.php')) ?>">View all</a></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Ref</th><th>Customer</th><th>Service</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($latestRequests as $r): ?><tr><td><a href="<?= e(url('admin/requests.php?id=' . $r['id'])) ?>"><span class="ref-code"><?= e($r['ref_code']) ?></span></a></td><td><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['ward']) ?></span></td><td><?= e(REQUEST_TYPES[$r['request_type']] ?? $r['request_type']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$latestRequests): ?><tr><td colspan="4" class="muted">No requests yet.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="panel"><div class="panel-head"><h2>Latest problem reports</h2><a class="btn btn-small btn-outline" href="<?= e(url('admin/problem-reports.php')) ?>">View all</a></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Ref</th><th>Reporter</th><th>Problem</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($latestReports as $r): ?><tr><td><a href="<?= e(url('admin/problem-reports.php?id=' . $r['id'])) ?>"><span class="ref-code"><?= e($r['ref_code']) ?></span></a></td><td><?= e($r['full_name']) ?><br><span class="muted"><?= e($r['ward']) ?></span></td><td><?= e($r['issue_type']) ?></td><td><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$latestReports): ?><tr><td colspan="4" class="muted">No reports yet.</td></tr><?php endif; ?></tbody></table></div></div>
</div>

<div class="two-col">
  <div class="panel"><div class="panel-head"><h2>Latest orders</h2><a class="btn btn-small btn-outline" href="<?= e(url('admin/orders.php')) ?>">View all</a></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Ref</th><th>Customer</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($latestOrders as $o): ?><tr><td><a href="<?= e(url('admin/orders.php?id=' . $o['id'])) ?>"><span class="ref-code"><?= e($o['ref_code']) ?></span></a></td><td><?= e($o['customer_name']) ?></td><td><?= e(kes($o['total_amount'])) ?></td><td><?= e(kes($o['amount_paid'])) ?></td><td><?= status_badge($o['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$latestOrders): ?><tr><td colspan="5" class="muted">No orders yet.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="panel"><h2>Requests by status</h2><?= bar_chart($byStatus) ?>
    <h2 style="margin-top:22px">Quick actions</h2>
    <div class="toolbar" style="margin:0">
      <a class="btn btn-small" href="<?= e(url('admin/payments.php#send')) ?>"><?= icon('smartphone', 14) ?> Send M-Pesa prompt</a>
      <a class="btn btn-small btn-outline" href="<?= e(url('admin/products.php?new=1')) ?>">Add product</a>
      <a class="btn btn-small btn-outline" href="<?= e(url('admin/education.php?new=1')) ?>">Add education topic</a>
      <a class="btn btn-small btn-outline" href="<?= e(url('admin/analytics.php')) ?>">View reports</a>
    </div>
    <p class="muted" style="font-size:12px;margin-top:16px"><?= $s['products'] ?> products live &middot; <?= $s['topics'] ?> education topics &middot; <?= $s['locations'] ?> location rows &middot; M-Pesa mode: <strong><?= e(mpesa_mode()) ?></strong></p>
  </div>
</div>
<?php admin_end();
