<?php
/**
 * Safaricom Daraja posts the STK Push result here (server-to-server, no cookies/CSRF).
 * Protect it with the ?secret=... token configured in MPESA_CALLBACK_SECRET.
 */
require_once __DIR__ . '/../../src/bootstrap.php';
header('Content-Type: application/json');

$secret = (string) env('MPESA_CALLBACK_SECRET', '');
if ($secret !== '' && !hash_equals($secret, (string) ($_GET['secret'] ?? ''))) {
    app_log('Callback rejected: bad secret from ' . client_ip(), 'mpesa');
    http_response_code(403);
    echo json_encode(['ResultCode' => 1, 'ResultDesc' => 'Forbidden']);
    exit;
}
$raw = (string) file_get_contents('php://input');
app_log('Callback: ' . $raw, 'mpesa');
$payload = json_decode($raw, true);
$ok = is_array($payload) && mpesa_handle_callback($payload);
// Always acknowledge so Safaricom does not keep retrying
echo json_encode(['ResultCode' => 0, 'ResultDesc' => $ok ? 'Accepted' : 'Ignored']);
