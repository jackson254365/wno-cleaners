<?php
/** GET ?ref=PAY-XXXX : current status of a payment (polled by the browser). */
require_once __DIR__ . '/../../src/bootstrap.php';
$ref = (string) ($_GET['ref'] ?? '');
if (!preg_match('/^PAY-[A-F0-9]{12}$/', $ref)) json_response(['ok' => false, 'error' => 'Bad reference'], 400);
$s = mpesa_status($ref);
if (!$s) json_response(['ok' => false, 'error' => 'Not found'], 404);
// Public response: no phone number or order id
unset($s['phone'], $s['order_id']);
json_response(['ok' => true] + $s);
