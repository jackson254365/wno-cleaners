<?php
declare(strict_types=1);

const MAX_QTY_PER_ITEM = 100;

/**
 * Recompute a cart from the DATABASE prices (never trust prices sent by the browser).
 * $items = [ productId => quantity ]. Returns [lines[], total, errors[]].
 */
function price_cart(array $items): array
{
    $lines = [];
    $total = 0;
    $errors = [];
    foreach ($items as $id => $qty) {
        $id = (int) $id;
        $qty = (int) $qty;
        if ($qty < 1 || $qty > MAX_QTY_PER_ITEM) {
            $errors[] = 'Quantities must be between 1 and ' . MAX_QTY_PER_ITEM . '.';
            continue;
        }
        $p = get_product($id);
        if (!$p || !(int) $p['is_available']) {
            $errors[] = 'One of the products is no longer available.';
            continue;
        }
        $line = (int) $p['unit_price'] * $qty;
        $lines[] = ['product_id' => $id, 'name' => $p['name'], 'quantity' => $qty, 'unit_price' => (int) $p['unit_price'], 'line_total' => $line];
        $total += $line;
    }
    if (!$lines && !$errors) {
        $errors[] = 'Your cart is empty.';
    }
    return [$lines, $total, array_values(array_unique($errors))];
}

/** Create an order (and items) from a validated customer + cart. Returns [ok, errors, order]. */
function create_order(array $in): array
{
    $errors = [];
    $c = validate_contact($in, $errors);
    $items = [];
    foreach ((array) ($in['items'] ?? []) as $row) {
        if (is_array($row) && isset($row['id'], $row['qty'])) {
            $items[(int) $row['id']] = ($items[(int) $row['id']] ?? 0) + (int) $row['qty'];
        }
    }
    [$lines, $total, $cartErrors] = price_cart($items);
    if ($cartErrors) $errors['items'] = implode(' ', $cartErrors);
    if ($errors) {
        return [false, $errors, null];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ref = make_ref('OR');
        $oid = db_insert('orders', [
            'ref_code' => $ref, 'customer_name' => $c['full_name'], 'phone' => $c['phone'],
            'email' => $c['email'] !== '' ? $c['email'] : null,
            'delivery_location' => clean_text((string) ($in['delivery_location'] ?? ''), 255) ?: null,
            'notes' => clean_text((string) ($in['notes'] ?? ''), 255) ?: null,
            'total_amount' => $total, 'amount_paid' => 0, 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($lines as $l) {
            db_insert('order_items', ['order_id' => $oid, 'product_id' => $l['product_id'], 'product_name' => $l['name'], 'quantity' => $l['quantity'], 'unit_price' => $l['unit_price']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        app_log('create_order failed: ' . $e->getMessage(), 'error');
        return [false, ['items' => 'We could not save your order. Please try again.'], null];
    }
    return [true, [], ['id' => $oid, 'ref_code' => $ref, 'total' => $total, 'phone' => $c['phone'], 'lines' => $lines]];
}

function get_order_by_ref(string $ref): ?array
{
    return db_one('SELECT * FROM orders WHERE ref_code = ?', [$ref]);
}

/** Recompute amount_paid from successful M-Pesa payments and derive the order status. */
function refresh_order_payment(int $orderId): void
{
    $o = db_one('SELECT * FROM orders WHERE id = ?', [$orderId]);
    if (!$o) return;
    $paid = (int) db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id = ? AND status = 'success'", [$orderId]);
    $status = $o['status'];
    if (in_array($status, ['pending', 'partially_paid', 'paid'], true)) {
        $status = $paid >= (int) $o['total_amount'] ? 'paid' : ($paid > 0 ? 'partially_paid' : 'pending');
    }
    db_update('orders', $orderId, ['amount_paid' => $paid, 'status' => $status, 'updated_at' => now()]);
}
