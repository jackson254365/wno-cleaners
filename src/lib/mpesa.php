<?php
declare(strict_types=1);

/**
 * M-Pesa STK Push (Safaricom Daraja "Lipa na M-Pesa Online").
 *
 * Flow:  initiate (validate + save pending payment + push prompt to phone)
 *        -> customer enters PIN on phone
 *        -> Safaricom POSTs the result to /api/mpesa-callback.php   (primary)
 *        -> browser/admin poll /api/mpesa-status.php, which can also run an STK Query (fallback)
 *
 * MPESA_ENV = simulation  : no network call; a demo receipt is generated after a few seconds (NO money moves)
 *             sandbox     : Daraja sandbox (test shortcode 174379 and test numbers)
 *             live        : real payments (needs an approved Paybill/Till and a public HTTPS callback)
 * The amount is whatever the payer or admin types (whole shillings, KES 1 - 250,000 by default).
 */

function mpesa_mode(): string
{
    $m = strtolower((string) env('MPESA_ENV', 'simulation'));
    if (!in_array($m, ['simulation', 'sandbox', 'live'], true)) {
        return 'simulation';
    }
    if ($m !== 'simulation' && (!env('MPESA_CONSUMER_KEY') || !env('MPESA_CONSUMER_SECRET'))) {
        return 'simulation'; // keys missing: fail safe into demo mode instead of erroring
    }
    return $m;
}

function mpesa_base_url(): string
{
    return mpesa_mode() === 'live' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
}

function mpesa_limits(): array
{
    return [(int) env('MPESA_MIN_AMOUNT', 1), (int) env('MPESA_MAX_AMOUNT', 250000)];
}

function mpesa_callback_url(): string
{
    $configured = (string) env('MPESA_CALLBACK_URL', '');
    $secret = (string) env('MPESA_CALLBACK_SECRET', '');
    $base = $configured !== '' ? $configured : app_url() . '/api/mpesa-callback.php';
    return $secret !== '' ? $base . (str_contains($base, '?') ? '&' : '?') . 'secret=' . rawurlencode($secret) : $base;
}

/** Parse the amount a person typed: "1,500", "KES 250", " 75 " -> int. Returns null when not a whole positive number. */
function parse_amount(mixed $raw): ?int
{
    $s = strtolower(trim((string) $raw));
    $s = preg_replace('/^(kes|ksh|kshs)\.?\s*/', '', $s);
    $s = str_replace([',', ' '], '', (string) $s);
    if (!preg_match('/^\d+(\.0+)?$/', $s)) {
        return null;
    }
    return (int) $s;
}

function mpesa_http(string $method, string $url, array $headers, ?array $json = null, ?string $basic = null): array
{
    $ch = curl_init($url);
    $headers[] = 'Accept: application/json';
    if ($json !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($json));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    if ($basic !== null) {
        curl_setopt($ch, CURLOPT_USERPWD, $basic);
    }
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'error' => $err ?: 'Network error', 'data' => []];
    }
    $data = json_decode((string) $body, true);
    return ['ok' => $code >= 200 && $code < 300, 'status' => $code, 'error' => '', 'data' => is_array($data) ? $data : []];
}

function mpesa_token(): ?string
{
    $cache = STORAGE_PATH . '/cache/mpesa_token_' . mpesa_mode() . '.json';
    if (is_readable($cache)) {
        $c = json_decode((string) file_get_contents($cache), true);
        if (is_array($c) && ($c['expires'] ?? 0) > time() + 30) {
            return (string) $c['token'];
        }
    }
    $res = mpesa_http('GET', mpesa_base_url() . '/oauth/v1/generate?grant_type=client_credentials', [], null,
        env('MPESA_CONSUMER_KEY') . ':' . env('MPESA_CONSUMER_SECRET'));
    $token = $res['data']['access_token'] ?? null;
    if (!$token) {
        app_log('Daraja token failed: HTTP ' . $res['status'] . ' ' . $res['error'], 'mpesa');
        return null;
    }
    @file_put_contents($cache, json_encode(['token' => $token, 'expires' => time() + (int) ($res['data']['expires_in'] ?? 3300)]), LOCK_EX);
    return (string) $token;
}

function mpesa_password(string $timestamp): string
{
    return base64_encode((string) env('MPESA_SHORTCODE', '174379') . (string) env('MPESA_PASSKEY', '') . $timestamp);
}

/** Daraja limits: account reference 12 chars, description 13 chars, alphanumeric-safe. */
function mpesa_account_ref(string $ref): string
{
    $clean = preg_replace('/[^A-Za-z0-9]/', '', $ref) ?? '';
    return substr($clean !== '' ? $clean : 'WILDNOUT', -12);
}

/**
 * Validate input, store a PENDING payment and send the prompt to the phone.
 * $in: phone, amount, payer_name?, account_ref?, description?, order_ref?
 * Returns ['ok'=>bool, 'error'=>string, 'public_ref'=>string, 'mode'=>string, 'message'=>string]
 */
function mpesa_initiate(array $in, ?int $userId = null): array
{
    [$min, $max] = mpesa_limits();
    $phone = normalize_phone((string) ($in['phone'] ?? ''));
    if ($phone === null) {
        return ['ok' => false, 'error' => 'Enter a valid Safaricom number, e.g. 0712 345 678.'];
    }
    $amount = parse_amount($in['amount'] ?? '');
    if ($amount === null) {
        return ['ok' => false, 'error' => 'Enter the amount in whole shillings, e.g. 250.'];
    }
    if ($amount < $min || $amount > $max) {
        return ['ok' => false, 'error' => sprintf('Amount must be between KES %s and KES %s.', number_format($min), number_format($max))];
    }

    $order = null;
    $orderRef = trim((string) ($in['order_ref'] ?? ''));
    if ($orderRef !== '') {
        $order = get_order_by_ref($orderRef);
        if (!$order) {
            return ['ok' => false, 'error' => 'We could not find that order.'];
        }
        if ($order['status'] === 'cancelled') {
            return ['ok' => false, 'error' => 'That order was cancelled.'];
        }
    }

    // Anti-spam: one prompt per phone per minute (staff are exempt)
    if ($userId === null) {
        $since = date('Y-m-d H:i:s', time() - 60);
        if (db_val("SELECT COUNT(*) FROM payments WHERE phone = ? AND created_at >= ?", [$phone, $since]) > 0) {
            return ['ok' => false, 'error' => 'A prompt was just sent to this number. Please wait a minute, check your phone, then try again.'];
        }
    }

    $account = $order ? $order['ref_code'] : clean_text((string) ($in['account_ref'] ?? ''), 30);
    $account = $account !== '' ? $account : 'WILD-N-OUT';
    $desc = clean_text((string) ($in['description'] ?? ($order ? 'Order payment' : 'Payment')), 80);
    $now = now();
    $publicRef = 'PAY-' . strtoupper(bin2hex(random_bytes(6)));
    $mode = mpesa_mode();

    $payId = db_insert('payments', [
        'public_ref' => $publicRef, 'order_id' => $order['id'] ?? null,
        'payer_name' => clean_text((string) ($in['payer_name'] ?? ''), 120) ?: null,
        'phone' => $phone, 'amount' => $amount, 'account_ref' => $account, 'description' => $desc,
        'status' => 'pending', 'mode' => $mode, 'initiated_by' => $userId,
        'created_at' => $now, 'updated_at' => $now,
    ]);

    if ($mode === 'simulation') {
        db_update('payments', $payId, [
            'merchant_request_id' => 'SIM-M-' . strtoupper(bin2hex(random_bytes(4))),
            'checkout_request_id' => 'SIM-C-' . strtoupper(bin2hex(random_bytes(6))),
        ]);
        return ['ok' => true, 'public_ref' => $publicRef, 'mode' => $mode,
                'message' => 'Demo mode: a simulated M-Pesa prompt was created. No money will move.'];
    }

    $token = mpesa_token();
    if (!$token) {
        db_update('payments', $payId, ['status' => 'failed', 'result_desc' => 'Could not authenticate with Daraja', 'updated_at' => now()]);
        return ['ok' => false, 'error' => 'M-Pesa is temporarily unavailable. Please try again shortly.'];
    }
    $ts = date('YmdHis');
    $txnType = (string) env('MPESA_TXN_TYPE', 'CustomerPayBillOnline');
    $partyB = (string) (env('MPESA_PARTY_B') ?: env('MPESA_SHORTCODE', '174379'));
    $payload = [
        'BusinessShortCode' => (string) env('MPESA_SHORTCODE', '174379'),
        'Password'          => mpesa_password($ts),
        'Timestamp'         => $ts,
        'TransactionType'   => $txnType,
        'Amount'            => $amount,
        'PartyA'            => $phone,
        'PartyB'            => $partyB,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => mpesa_callback_url(),
        'AccountReference'  => mpesa_account_ref($account),
        'TransactionDesc'   => substr(preg_replace('/[^A-Za-z0-9 ]/', '', $desc) ?: 'Payment', 0, 13),
    ];
    $res = mpesa_http('POST', mpesa_base_url() . '/mpesa/stkpush/v1/processrequest', ['Authorization: Bearer ' . $token], $payload);
    $d = $res['data'];
    if (($d['ResponseCode'] ?? '') === '0') {
        db_update('payments', $payId, [
            'merchant_request_id' => $d['MerchantRequestID'] ?? null,
            'checkout_request_id' => $d['CheckoutRequestID'] ?? null,
            'updated_at' => now(),
        ]);
        return ['ok' => true, 'public_ref' => $publicRef, 'mode' => $mode,
                'message' => $d['CustomerMessage'] ?? 'Check your phone and enter your M-Pesa PIN.'];
    }
    $why = (string) ($d['errorMessage'] ?? $d['ResponseDescription'] ?? $res['error'] ?? 'Request rejected');
    app_log("STK push failed ($publicRef): HTTP {$res['status']} $why", 'mpesa');
    db_update('payments', $payId, ['status' => 'failed', 'result_desc' => mb_substr($why, 0, 250), 'updated_at' => now()]);
    return ['ok' => false, 'error' => 'M-Pesa could not send the prompt: ' . $why];
}

/** Apply a final result to a payment row (idempotent) and refresh the linked order. */
function mpesa_finalize(array $payment, string $status, ?int $code, string $desc, ?string $receipt = null): void
{
    if ($payment['status'] !== 'pending') {
        return; // already final - callbacks can be delivered more than once
    }
    db_update('payments', (int) $payment['id'], [
        'status' => $status, 'result_code' => $code, 'result_desc' => mb_substr($desc, 0, 250),
        'mpesa_receipt' => $receipt, 'updated_at' => now(), 'completed_at' => now(),
    ]);
    if ($payment['order_id']) {
        refresh_order_payment((int) $payment['order_id']);
    }
}

function mpesa_result_status(int $code): string
{
    return match ($code) {
        0 => 'success',
        1032 => 'cancelled',
        1037 => 'timeout',
        default => 'failed',
    };
}

/** Handle the JSON body Safaricom POSTs to the callback URL. */
function mpesa_handle_callback(array $payload): bool
{
    $cb = $payload['Body']['stkCallback'] ?? null;
    if (!is_array($cb) || empty($cb['CheckoutRequestID'])) {
        return false;
    }
    $p = db_one('SELECT * FROM payments WHERE checkout_request_id = ?', [(string) $cb['CheckoutRequestID']]);
    if (!$p) {
        app_log('Callback for unknown CheckoutRequestID ' . $cb['CheckoutRequestID'], 'mpesa');
        return false;
    }
    $code = (int) ($cb['ResultCode'] ?? -1);
    $receipt = null;
    if ($code === 0) {
        foreach ((array) ($cb['CallbackMetadata']['Item'] ?? []) as $item) {
            if (($item['Name'] ?? '') === 'MpesaReceiptNumber') {
                $receipt = (string) ($item['Value'] ?? '');
            }
        }
    }
    mpesa_finalize($p, mpesa_result_status($code), $code, (string) ($cb['ResultDesc'] ?? ''), $receipt);
    return true;
}

/**
 * Status used by the browser (polling). In simulation mode it completes the demo payment after ~6 s;
 * in sandbox/live it falls back to an STK Query when the callback is late.
 */
function mpesa_status(string $publicRef): ?array
{
    $p = db_one('SELECT * FROM payments WHERE public_ref = ?', [$publicRef]);
    if (!$p) {
        return null;
    }
    if ($p['status'] === 'pending') {
        $age = time() - (int) strtotime($p['created_at']);
        if ($p['mode'] === 'simulation') {
            if ($age >= 6) {
                mpesa_finalize($p, 'success', 0, 'Simulated payment (demo mode)', 'SIM' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8)));
            }
        } elseif ($age >= 20 && (time() - (int) strtotime($p['updated_at'])) >= 8) {
            mpesa_query_fallback($p);
        }
        if ($p['mode'] !== 'simulation' && $age > 180) {
            $fresh = db_one('SELECT * FROM payments WHERE id = ?', [$p['id']]);
            if ($fresh && $fresh['status'] === 'pending') {
                mpesa_finalize($fresh, 'timeout', 1037, 'No response from customer within 3 minutes');
            }
        }
        $p = db_one('SELECT * FROM payments WHERE public_ref = ?', [$publicRef]);
    }
    return [
        'public_ref' => $p['public_ref'], 'status' => $p['status'], 'amount' => (int) $p['amount'],
        'receipt' => $p['mpesa_receipt'], 'message' => $p['result_desc'], 'mode' => $p['mode'],
        'phone' => $p['phone'], 'order_id' => $p['order_id'],
    ];
}

function mpesa_query_fallback(array $p): void
{
    if (!$p['checkout_request_id'] || ($token = mpesa_token()) === null) {
        return;
    }
    db_update('payments', (int) $p['id'], ['updated_at' => now()]); // throttle repeated queries
    $ts = date('YmdHis');
    $res = mpesa_http('POST', mpesa_base_url() . '/mpesa/stkpushquery/v1/query', ['Authorization: Bearer ' . $token], [
        'BusinessShortCode' => (string) env('MPESA_SHORTCODE', '174379'),
        'Password' => mpesa_password($ts), 'Timestamp' => $ts, 'CheckoutRequestID' => $p['checkout_request_id'],
    ]);
    $d = $res['data'];
    if (isset($d['ResultCode']) && $d['ResultCode'] !== '') {
        $code = (int) $d['ResultCode'];
        mpesa_finalize($p, mpesa_result_status($code), $code, (string) ($d['ResultDesc'] ?? ''));
    }
}
