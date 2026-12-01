<?php
/** Admin: M-Pesa payments. Staff can prompt ANY phone (including their own) for ANY amount. */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login();

$status = pick('status', ['pending', 'success', 'failed', 'cancelled', 'timeout']);
$where = $status !== '' ? 'WHERE p.status = ?' : '';
$params = $status !== '' ? [$status] : [];

if (isset($_GET['export'])) {
    csv_download('mpesa-payments-' . date('Ymd') . '.csv', ['Reference', 'Receipt', 'Phone', 'Amount', 'Status', 'Mode', 'Account', 'Created'],
        db_all("SELECT p.public_ref, p.mpesa_receipt, p.phone, p.amount, p.status, p.mode, p.account_ref, p.created_at FROM payments p $where ORDER BY p.created_at DESC", $params));
}

$total = (int) db_val("SELECT COUNT(*) FROM payments p $where", $params);
[$offset, $pages, $page] = paginate($total, 15);
$rows = db_all("SELECT p.*, o.ref_code AS order_ref FROM payments p LEFT JOIN orders o ON o.id = p.order_id $where ORDER BY p.created_at DESC, p.id DESC LIMIT 15 OFFSET " . (int) $offset, $params);
$sum = db_all('SELECT status, COUNT(*) AS n, COALESCE(SUM(amount),0) AS amt FROM payments GROUP BY status');
$user = current_user();
[$min, $max] = mpesa_limits();

admin_start('M-Pesa payments', 'payments');
?>
<?php if (mpesa_mode() === 'simulation'): ?><div class="flash flash-info"><b>Demo mode.</b> M-Pesa keys are not set in <code>.env</code>, so prompts are simulated and no money moves. Set <code>MPESA_ENV=sandbox</code> or <code>live</code> with your Daraja keys to send real prompts (see docs/DEPLOYMENT.md).</div><?php endif; ?>
<div class="two-col">
  <div class="panel" id="send"><h2>Send an M-Pesa prompt</h2>
    <p class="muted" style="font-size:12px;margin-top:-6px">Type any phone number and any amount (KES <?= number_format($min) ?> to KES <?= number_format($max) ?>). The phone receives an STK push to enter its PIN.</p>
    <form class="admin-form" data-stk-form>
      <label>Phone to prompt<input name="phone" type="tel" required inputmode="tel" placeholder="07XX XXX XXX"></label>
      <label>Amount (KES)<input name="amount" required inputmode="numeric" placeholder="Any amount, e.g. 250">
        <span class="amount-chips"><?php foreach ([20, 100, 500, 1000, 2500] as $q): ?><button type="button" data-set-amount="<?= $q ?>">KES <?= number_format($q) ?></button><?php endforeach; ?></span></label>
      <label>Payer name (optional)<input name="payer_name" maxlength="120" value="<?= e($user['full_name'] ?? '') ?>"></label>
      <label>Reason / account reference (optional)<input name="account_ref" maxlength="30" placeholder="e.g. Pickup fee, Test payment"></label>
      <p class="form-error" data-stk-error hidden></p>
      <div><button class="btn" type="submit"><?= icon('smartphone', 15) ?> Send M-Pesa prompt</button></div>
    </form>
    <div data-stk-status hidden></div>
  </div>
  <div class="panel"><h2>Summary</h2>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Status</th><th>Count</th><th>Amount</th></tr></thead><tbody>
      <?php foreach ($sum as $s): ?><tr><td><?= status_badge($s['status']) ?></td><td><?= (int) $s['n'] ?></td><td><?= e(kes($s['amt'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$sum): ?><tr><td colspan="3" class="muted">No payments yet.</td></tr><?php endif; ?></tbody></table></div>
    <p class="muted" style="font-size:12px;margin-top:14px">Money counts as collected only when the status is <b>Success</b> (confirmed by Safaricom).</p>
  </div>
</div>

<div class="panel"><div class="panel-head"><h2>All payments</h2>
  <form class="toolbar" method="get" style="margin:0"><select name="status"><option value="">All statuses</option><?= select_options(['pending', 'success', 'failed', 'cancelled', 'timeout'], $status) ?></select><button class="btn btn-small" type="submit">Filter</button><a class="btn btn-small btn-outline" href="?<?= e(query_without(['page']) . '&export=1') ?>"><?= icon('download', 13) ?> CSV</a></form></div>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Phone</th><th>Amount</th><th>Status</th><th>Receipt</th><th>For</th><th>When</th></tr></thead><tbody>
  <?php foreach ($rows as $p): ?><tr><td><span class="ref-code"><?= e($p['public_ref']) ?></span><?= $p['mode'] === 'simulation' ? ' <span class="badge badge-grey">demo</span>' : '' ?></td><td><?= e(display_phone($p['phone'])) ?></td><td><?= e(kes($p['amount'])) ?></td><td><?= status_badge($p['status']) ?><?= $p['result_desc'] && $p['status'] !== 'success' ? '<br><span class="muted">' . e($p['result_desc']) . '</span>' : '' ?></td><td><?= e($p['mpesa_receipt'] ?? '-') ?></td><td><?= $p['order_ref'] ? '<a href="' . e(url('admin/orders.php?id=' . $p['order_id'])) . '">' . e($p['order_ref']) . '</a>' : e($p['account_ref']) ?></td><td><?= e(time_ago($p['created_at'])) ?></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No payments yet.</td></tr><?php endif; ?></tbody></table></div>
  <?= render_pager($page, $pages) ?>
</div>
<?php admin_end();
