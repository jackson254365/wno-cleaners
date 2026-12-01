<?php
/** POST (JSON): send an M-Pesa STK Push prompt to a phone for ANY amount. Used by shop checkout, pay.php and the admin panel. */
require_once __DIR__ . '/../../src/bootstrap.php';
if (!is_post()) json_response(['ok' => false, 'error' => 'POST required'], 405);
csrf_require();

$user = current_user();                       // staff sending a prompt are exempt from the per-phone throttle
$res = mpesa_initiate(request_data(), $user['id'] ?? null);
json_response($res, $res['ok'] ? 200 : 422);
