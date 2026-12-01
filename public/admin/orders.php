<?php
/** Admin: shop orders. View items and payments, change fulfilment status, prompt the customer's phone for payment. */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login();

const ORDER_STATUSES = ['pending', 'partially_paid', 'paid', 'processing', 'delivered', 'cancelled'];

if (is_post()) {
    csrf_require();
    $id = (int) input('id');
    $o = db_one('SELECT * FROM orders WHERE id = ?', [$id]);
    if (!$o) { flash('error', 'Order not found.'); redirect('admin/orders.php'); }
    $action = input('action');
    if ($action === 'status') {
        $st = input('status');
        if (!in_array($st, ORDER_STATUSES, true)) { flash('error', 'Choose a valid status.'); redirect('admin/orders.php?id=' . $id); }
        db_update('orders', $id, ['status' => $st, 'updated_at' => now()]);
        if (in_array($st, ['pending', 'partially_paid', 'paid'], true)) refresh_order_payment($id); // keep paid-state consistent
        flash('success', 'Order ' . $o['ref_code'] . ' updated.');
        redirect('admin/orders.php?id=' . $id);
    }
    if ($action === 'delete') {
        require_login('admin');
        db_delete('orders', $id);
        flash('success', 'Deleted order ' . $o['ref_code'] . '.');
        redirect('admin/orders.php');
    }
    redirect('admin/orders.php');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $o = db_one('SELECT * FROM orders WHERE id = ?', [$id]);
    if (!$o) { flash('error', 'Order not found.'); redirect('admin/orders.php'); }
    $items = db_all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$id]);
    $pays = db_all('SELECT * FROM payments WHERE order_id = ? ORDER BY created_at DESC, id DESC', [$id]);
    $balance = max(0, (int) $o['total_amount'] - (int) $o['amount_paid']);
    admin_start($o['ref_code'], 'orders');
    ?>
    <p><a class="text-button" href="<?= e(url('admin/orders.php')) ?>">&larr; Back to orders</a></p>
    <div class="two-col">
      <div class="panel"><h2>Order</h2>
        <dl class="detail-grid">
          <dt>Reference</dt><dd><span class="ref-code"><?= e($o['ref_code']) ?></span></dd>
          <dt>Status</dt><dd><?= status_badge($o['status']) ?></dd>
          <dt>Customer</dt><dd><?= e($o['customer_name']) ?></dd>
          <dt>Phone</dt><dd><?= e(display_phone($o['phone'])) ?></dd>
          <dt>Delivery</dt><dd><?= $o['delivery_location'] ? e($o['delivery_location']) : '<span class="muted">-</span>' ?></dd>
          <dt>Placed</dt><dd><?= e($o['created_at']) ?></dd>
          <dt>Total</dt><dd><strong><?= e(kes($o['total_amount'])) ?></strong></dd>
          <dt>Paid</dt><dd><?= e(kes($o['amount_paid'])) ?></dd>
          <dt>Balance</dt><dd><strong><?= e(kes($balance)) ?></strong></dd>
        </dl>
        <div class="table-wrap" style="margin-top:16px"><table class="data-table"><thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Line</th></tr></thead><tbody>
          <?php foreach ($items as $i): ?><tr><td><?= e($i['product_name']) ?></td><td><?= (int) $i['quantity'] ?></td><td><?= e(kes($i['unit_price'])) ?></td><td><?= e(kes($i['unit_price'] * $i['quantity'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <form class="admin-form" method="post" style="margin-top:18px">
          <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
          <label>Order status<select name="status"><?= select_options(ORDER_STATUSES, $o['status']) ?></select></label>
          <div class="actions"><button class="btn" type="submit">Save status</button><?= is_admin() ? delete_form('delete', (int) $o['id'], 'Delete order') : '' ?></div>
        </form>
      </div>
      <div>
        <div class="panel" id="send"><h2>Prompt customer to pay (M-Pesa)</h2>
          <form class="admin-form" data-stk-form data-reload>
            <input type="hidden" name="order_ref" value="<?= e($o['ref_code']) ?>">
            <input type="hidden" name="payer_name" value="<?= e($o['customer_name']) ?>">
            <label>Phone to prompt<input name="phone" type="tel" required value="<?= e(display_phone($o['phone'])) ?>"></label>
            <label>Amount (KES) - type any amount<input name="amount" required inputmode="numeric" value="<?= $balance > 0 ? (int) $balance : '' ?>">
              <span class="amount-chips"><?php if ($balance > 0): ?><button type="button" data-set-amount="<?= (int) $balance ?>">Full balance</button><button type="button" data-set-amount="<?= max(1, (int) round($balance / 2)) ?>">Half</button><?php endif; ?></span></label>
            <p class="form-error" data-stk-error hidden></p>
            <div><button class="btn" type="submit"><?= icon('smartphone', 15) ?> Send M-Pesa prompt</button></div>
          </form>
          <div data-stk-status hidden></div>
        </div>
        <div class="panel"><h2>Payments on this order</h2>
          <div class="table-wrap"><table class="data-table"><thead><tr><th>When</th><th>Amount</th><th>Status</th><th>Receipt</th></tr></thead><tbody>
          <?php foreach ($pays as $p): ?><tr><td><?= e(time_ago($p['created_at'])) ?></td><td><?= e(kes($p['amount'])) ?></td><td><?= status_badge($p['status']) ?></td><td><?= e($p['mpesa_receipt'] ?? '-') ?></td></tr><?php endforeach; ?>
          <?php if (!$pays): ?><tr><td colspan="4" class="muted">No payment attempts yet.</td></tr><?php endif; ?></tbody></table></div></div>
      </div>
    </div>
    <?php
    admin_end();
    return;
}

$status = pick('status', ORDER_STATUSES);
$q = clean_text((string) ($_GET['q'] ?? ''), 60);
$where = ['1=1']; $params = [];
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($q !== '') { $where[] = '(ref_code LIKE ? OR customer_name LIKE ? OR phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
$w = implode(' AND ', $where);

if (isset($_GET['export'])) {
    csv_download('orders-' . date('Ymd') . '.csv', ['Reference', 'Customer', 'Phone', 'Total', 'Paid', 'Status', 'Created'],
        db_all("SELECT ref_code, customer_name, phone, total_amount, amount_paid, status, created_at FROM orders WHERE $w ORDER BY created_at DESC", $params));
}
$total = (int) db_val("SELECT COUNT(*) FROM orders WHERE $w", $params);
[$offset, $pages, $page] = paginate($total, 15);
$rows = db_all("SELECT * FROM orders WHERE $w ORDER BY created_at DESC, id DESC LIMIT 15 OFFSET " . (int) $offset, $params);

admin_start('Orders', 'orders');
?>
<div class="panel">
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search reference, name, phone...">
    <select name="status"><option value="">All statuses</option><?= select_options(ORDER_STATUSES, $status) ?></select>
    <button class="btn btn-small" type="submit">Filter</button>
    <a class="btn btn-small btn-outline" href="?<?= e(query_without(['page']) . '&export=1') ?>"><?= icon('download', 13) ?> CSV</a>
  </form>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Reference</th><th>Customer</th><th>Total</th><th>Paid</th><th>Status</th><th>Placed</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $o): ?><tr><td><span class="ref-code"><?= e($o['ref_code']) ?></span></td><td><strong><?= e($o['customer_name']) ?></strong><br><span class="muted"><?= e(display_phone($o['phone'])) ?></span></td><td><?= e(kes($o['total_amount'])) ?></td><td><?= e(kes($o['amount_paid'])) ?></td><td><?= status_badge($o['status']) ?></td><td><?= e(time_ago($o['created_at'])) ?></td><td class="actions"><a href="?id=<?= (int) $o['id'] ?>">Open</a></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No orders yet.</td></tr><?php endif; ?></tbody></table></div>
  <p class="muted" style="font-size:12px"><?= $total ?> order<?= $total === 1 ? '' : 's' ?></p>
  <?= render_pager($page, $pages) ?>
</div>
<?php admin_end();
