<?php
/** POST (JSON): create an order from the cart. Prices are recomputed from the database. */
require_once __DIR__ . '/../../src/bootstrap.php';
if (!is_post()) json_response(['ok' => false, 'error' => 'POST required'], 405);
csrf_require();

[$ok, $errors, $order] = create_order(request_data());
if (!$ok) {
    json_response(['ok' => false, 'errors' => $errors, 'error' => implode(' ', $errors)], 422);
}
json_response(['ok' => true, 'order_ref' => $order['ref_code'], 'total' => $order['total']]);
