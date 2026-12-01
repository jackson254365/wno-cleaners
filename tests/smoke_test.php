<?php
/**
 * End-to-end test cases (run against a running site).
 *
 *   php -S 127.0.0.1:8000 -t public &        # start the site (uses .env)
 *   php tests/smoke_test.php                 # or:  BASE_URL=https://your-site php tests/smoke_test.php
 *
 * Needs a freshly installed database (php database/install.php) with the default admin account.
 * Tests TC01-TC06 map to the proposal; TC07-TC12 cover M-Pesa, locations, sessions and CSRF.
 */
require_once __DIR__ . '/../src/bootstrap.php';

const DEFAULT_ADMIN_EMAIL = 'admin@wildnout.co.ke';
const DEFAULT_ADMIN_PASSWORD = 'ChangeMe@2026';

$base = rtrim((string) (getenv('BASE_URL') ?: 'http://127.0.0.1:8000'), '/');
$pass = 0; $fail = 0;
$jar = tempnam(sys_get_temp_dir(), 'wno');

function http(string $method, string $url, array|string|null $body = null, array $headers = [], string $jar = ''): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 30]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $raw = (string) curl_exec($ch);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $res = ['code' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE), 'head' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
    curl_close($ch);
    $res['location'] = preg_match('/^Location:\s*(.+)$/mi', $res['head'], $m) ? trim($m[1]) : '';
    return $res;
}
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  [%s] %s%s\n", $ok ? 'PASS' : 'FAIL', $name, $ok || $detail === '' ? '' : "  -> $detail");
}
function token(string $html): string
{
    return preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : (preg_match('/"csrf":"([a-f0-9]+)"/', $html, $m) ? $m[1] : '');
}

$loc = db_one("SELECT * FROM locations WHERE county = 'Kirinyaga' AND sub_county = 'Mwea' AND is_active = 1 ORDER BY id LIMIT 1");
$goodForm = fn(array $x = []) => array_merge([
    'request_type' => 'pickup', 'full_name' => 'Test Resident', 'phone' => '0712345678', 'email' => 'test@example.com',
    'county' => $loc['county'], 'sub_county' => $loc['sub_county'], 'location' => $loc['location'], 'ward' => $loc['ward'],
    'specifics' => 'Blue gate near the market', 'waste_type' => 'Recyclables', 'details' => 'Weekly pickup please', 'website' => '',
], $x);

echo "Wild N Out Cleaners - test run against $base\n";

echo "\nTC01 - valid pickup request is saved\n";
$before = (int) db_val('SELECT COUNT(*) FROM service_requests');
$page = http('GET', "$base/services.php", null, [], $jar);
check('services page loads', $page['code'] === 200);
check('dropdowns include Kirinyaga and Embu', str_contains($page['body'], 'location-picker') && str_contains($page['body'], 'Embu') && str_contains($page['body'], 'Kirinyaga'));
$r = http('POST', "$base/services.php", $goodForm(['_csrf' => token($page['body'])]), [], $jar);
check('redirects to confirmation', $r['code'] === 302 && str_contains($r['location'], 'done=1'), $r['location']);
check('exactly one row stored', (int) db_val('SELECT COUNT(*) FROM service_requests') === $before + 1);
$row = db_one('SELECT * FROM service_requests ORDER BY id DESC LIMIT 1');
check('row has normalised phone and location chain', $row['phone'] === '254712345678' && $row['ward'] === $loc['ward'] && $row['sub_county'] === 'Mwea');

echo "\nTC02 - invalid input is rejected, nothing stored\n";
$before = (int) db_val('SELECT COUNT(*) FROM service_requests');
$page = http('GET', "$base/services.php", null, [], $jar);
$bad = http('POST', "$base/services.php", $goodForm(['_csrf' => token($page['body']), 'full_name' => '', 'phone' => '12345', 'email' => 'not-an-email']), [], $jar);
check('server redirects back with errors', $bad['code'] === 302 && !str_contains($bad['location'], 'done=1'));
check('no record stored', (int) db_val('SELECT COUNT(*) FROM service_requests') === $before);
$page = http('GET', "$base/services.php", null, [], $jar);
check('error messages are shown', str_contains($page['body'], 'valid Kenyan mobile number'));
$page = http('GET', "$base/services.php", null, [], $jar);
$fake = http('POST', "$base/services.php", $goodForm(['_csrf' => token($page['body']), 'ward' => 'Atlantis']), [], $jar);
check('made-up ward is rejected', (int) db_val('SELECT COUNT(*) FROM service_requests') === $before);
$noCsrf = http('POST', "$base/services.php", $goodForm(['_csrf' => 'wrong']), [], $jar);
check('missing/invalid CSRF token is refused (419)', $noCsrf['code'] === 419);

echo "\nTC03 - improper disposal report is saved with initial status\n";
$before = (int) db_val('SELECT COUNT(*) FROM waste_reports');
$page = http('GET', "$base/services.php", null, [], $jar);
$r = http('POST', "$base/services.php", $goodForm(['_csrf' => token($page['body']), 'request_type' => 'report', 'issue_type' => 'Illegal dumping', 'details' => 'Heaps of waste by the canal.']), [], $jar);
$rep = db_one('SELECT * FROM waste_reports ORDER BY id DESC LIMIT 1');
check('report stored', (int) db_val('SELECT COUNT(*) FROM waste_reports') === $before + 1);
check('initial status is "new" and type saved', $rep && $rep['status'] === 'new' && $rep['issue_type'] === 'Illegal dumping');

echo "\nTC04 - cart total uses authoritative database prices\n";
$p1 = get_product(1); $p2 = db_one('SELECT * FROM products WHERE id = 2');
$page = http('GET', "$base/shop.php", null, [], $jar); $csrf = token($page['body']);
$hdr = ['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-Token: ' . $csrf];
$o = http('POST', "$base/api/checkout.php", json_encode(['full_name' => 'Cart Tester', 'phone' => '0722000111', 'items' => [['id' => 1, 'qty' => 2, 'price' => 1], ['id' => 2, 'qty' => 3, 'price' => 1]]]), $hdr, $jar);
$j = json_decode($o['body'], true);
$expected = 2 * (int) $p1['unit_price'] + 3 * (int) $p2['unit_price'];
check('order created', ($j['ok'] ?? false) === true, $o['body']);
check('total = DB price x qty (browser price ignored)', ($j['total'] ?? 0) === $expected, 'got ' . ($j['total'] ?? 'none') . ' expected ' . $expected);
$neg = http('POST', "$base/api/checkout.php", json_encode(['full_name' => 'Cart Tester', 'phone' => '0722000111', 'items' => [['id' => 1, 'qty' => -5]]]), $hdr, $jar);
check('negative quantity rejected', $neg['code'] === 422);
$prices = db_one('SELECT MIN(unit_price) mn, MAX(unit_price) mx, COUNT(*) n FROM products');
check('catalogue spans KES 20 to KES 2,500', (int) $prices['mn'] === 20 && (int) $prices['mx'] === 2500, json_encode($prices));
check('all four categories present', (int) db_val("SELECT COUNT(DISTINCT category) FROM products") === 4);

echo "\nTC05 - purchase with M-Pesa prompt for a custom amount\n";
$orderRef = $j['order_ref'] ?? '';
$amount = 777; // deliberately not the total: any amount must be accepted
$s = http('POST', "$base/api/mpesa-stk.php", json_encode(['phone' => '0722 000 111', 'amount' => $amount, 'order_ref' => $orderRef, 'payer_name' => 'Cart Tester']), $hdr, $jar);
$sj = json_decode($s['body'], true);
check('prompt accepted for custom amount', ($sj['ok'] ?? false) === true, $s['body']);
$pay = db_one('SELECT * FROM payments WHERE public_ref = ?', [$sj['public_ref'] ?? '']);
check('pending payment saved with exact amount', $pay && (int) $pay['amount'] === $amount && $pay['status'] === 'pending');
$again = http('POST', "$base/api/mpesa-stk.php", json_encode(['phone' => '0722000111', 'amount' => 50]), $hdr, $jar);
check('second prompt to same phone within a minute is throttled', $again['code'] === 422);
$bad = http('POST', "$base/api/mpesa-stk.php", json_encode(['phone' => '0733000222', 'amount' => '12abc']), $hdr, $jar);
check('non-numeric amount rejected', $bad['code'] === 422);
$bad = http('POST', "$base/api/mpesa-stk.php", json_encode(['phone' => '0733000222', 'amount' => 999999]), $hdr, $jar);
check('amount above limit rejected', $bad['code'] === 422);
$bad = http('POST', "$base/api/mpesa-stk.php", json_encode(['phone' => '0123', 'amount' => 100]), $hdr, $jar);
check('invalid phone rejected', $bad['code'] === 422);
if (mpesa_mode() === 'simulation') {
    sleep(7);
    $st = json_decode(http('GET', "$base/api/mpesa-status.php?ref=" . urlencode($sj['public_ref'] ?? 'PAY-000000000000'), null, [], $jar)['body'], true);
    check('simulated prompt completes with a receipt', ($st['status'] ?? '') === 'success' && !empty($st['receipt']), json_encode($st));
    $ord = get_order_by_ref($orderRef);
    check('order records a part payment of the typed amount', (int) $ord['amount_paid'] === $amount && $ord['status'] === 'partially_paid', json_encode($ord));
} else {
    echo "  [SKIP] simulation-only completion check (MPESA_ENV is " . mpesa_mode() . ")\n";
}

echo "\nTC06 - staff area: access control, sessions and updates\n";
$anon = http('GET', "$base/admin/index.php", null, [], tempnam(sys_get_temp_dir(), 'wno'));
check('visitor is redirected to login', $anon['code'] === 302 && str_contains($anon['location'], 'login.php'));
$anonSrc = http('GET', "$base/admin/source.php", null, [], tempnam(sys_get_temp_dir(), 'wno'));
check('visitor cannot read the source viewer', $anonSrc['code'] === 302);
$ajar = tempnam(sys_get_temp_dir(), 'wno');
$lp = http('GET', "$base/admin/login.php", null, [], $ajar);
$wrong = http('POST', "$base/admin/login.php", ['_csrf' => token($lp['body']), 'email' => DEFAULT_ADMIN_EMAIL, 'password' => 'wrong-password'], [], $ajar);
check('wrong password is refused', str_contains($wrong['body'], 'Wrong email or password'));
$lp = http('GET', "$base/admin/login.php", null, [], $ajar);
$in = http('POST', "$base/admin/login.php", ['_csrf' => token($lp['body']), 'email' => DEFAULT_ADMIN_EMAIL, 'password' => DEFAULT_ADMIN_PASSWORD], [], $ajar);
check('default admin can sign in', $in['code'] === 302);
$dash = http('GET', "$base/admin/index.php", null, [], $ajar);
check('first login forces a password change', $dash['code'] === 302 && str_contains($dash['location'], 'password.php'), $dash['location']);
$pw = http('GET', "$base/admin/password.php", null, [], $ajar);
$newPw = 'Test-Pass-2026x';
$chg = http('POST', "$base/admin/password.php", ['_csrf' => token($pw['body']), 'current' => DEFAULT_ADMIN_PASSWORD, 'new' => $newPw, 'confirm' => $newPw], [], $ajar);
check('password changed', $chg['code'] === 302 && str_contains($chg['location'], 'index.php'), $chg['body']);
foreach (['index', 'requests', 'problem-reports', 'orders', 'payments', 'products', 'education', 'locations', 'analytics', 'users', 'source'] as $pg) {
    $x = http('GET', "$base/admin/$pg.php", null, [], $ajar);
    check("admin/$pg.php loads", $x['code'] === 200 && str_contains($x['body'], 'admin-shell'), "HTTP {$x['code']}");
}
$src = http('GET', "$base/admin/source.php?path=src/lib/mpesa.php", null, [], $ajar);
check('admin can read source code', $src['code'] === 200 && str_contains($src['body'], 'mpesa_initiate'));
$env = http('GET', "$base/admin/source.php?path=.env", null, [], $ajar);
check('.env is NOT exposed in the viewer', !str_contains($env['body'], 'DB_DRIVER'));
$trav = http('GET', "$base/admin/source.php?path=" . urlencode('../../etc/passwd'), null, [], $ajar);
check('path traversal blocked', !str_contains($trav['body'], 'root:'));

$rid = (int) db_val('SELECT id FROM service_requests ORDER BY id DESC LIMIT 1');
$det = http('GET', "$base/admin/requests.php?id=$rid", null, [], $ajar);
$u = http('POST', "$base/admin/requests.php", ['_csrf' => token($det['body']), 'action' => 'update', 'id' => $rid, 'status' => 'scheduled', 'assigned_to' => 1, 'admin_notes' => 'Crew A on Friday'], [], $ajar);
$row = db_one('SELECT * FROM service_requests WHERE id = ?', [$rid]);
check('staff can update status, assignee and notes', $row['status'] === 'scheduled' && (int) $row['assigned_to'] === 1 && $row['admin_notes'] === 'Crew A on Friday');
$noTok = http('POST', "$base/admin/requests.php", ['action' => 'delete', 'id' => $rid], [], $ajar);
check('admin POST without CSRF token refused', $noTok['code'] === 419 && db_val('SELECT 1 FROM service_requests WHERE id = ?', [$rid]));

echo "\nTC07 - admin can send an M-Pesa prompt for any amount\n";
$pp = http('GET', "$base/admin/payments.php", null, [], $ajar);
$ah = ['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-Token: ' . token($pp['body'])];
$a = http('POST', "$base/api/mpesa-stk.php", json_encode(['phone' => '0700111222', 'amount' => '1,250', 'account_ref' => 'Admin test']), $ah, $ajar);
$aj = json_decode($a['body'], true);
check('admin prompt with "1,250" accepted as KES 1250', ($aj['ok'] ?? false) && (int) db_val('SELECT amount FROM payments WHERE public_ref = ?', [$aj['public_ref'] ?? '']) === 1250, $a['body']);

echo "\nTC08 - product CRUD keeps prices inside KES 20 - 2,500\n";
$pr = http('GET', "$base/admin/products.php?new=1", null, [], $ajar); $t = token($pr['body']);
$pf = ['_csrf' => $t, 'action' => 'save', 'id' => 0, 'name' => 'Test item', 'category' => 'Health & safety', 'purpose' => 'Testing', 'description' => 'Test', 'unit_price' => 9999, 'stock' => 5, 'is_available' => 1, 'color' => 'yellow', 'icon' => 'shield'];
http('POST', "$base/admin/products.php", $pf, [], $ajar);
check('price above KES 2,500 rejected', !db_val("SELECT 1 FROM products WHERE name = 'Test item'"));
$pf['unit_price'] = 15; http('POST', "$base/admin/products.php", $pf, [], $ajar);
check('price below KES 20 rejected', !db_val("SELECT 1 FROM products WHERE name = 'Test item'"));
$pf['unit_price'] = 20; http('POST', "$base/admin/products.php", $pf, [], $ajar);
$np = db_one("SELECT * FROM products WHERE name = 'Test item'");
check('valid product created (KES 20)', $np && (int) $np['unit_price'] === 20);
$pf['id'] = $np['id']; $pf['unit_price'] = 2500; $pf['name'] = 'Test item edited'; http('POST', "$base/admin/products.php", $pf, [], $ajar);
check('product updated (KES 2,500)', (int) db_val('SELECT unit_price FROM products WHERE id = ?', [$np['id']]) === 2500);
$dp = http('GET', "$base/admin/products.php", null, [], $ajar);
http('POST', "$base/admin/products.php", ['_csrf' => token($dp['body']), 'action' => 'delete', 'id' => $np['id']], [], $ajar);
check('product deleted', !db_val('SELECT 1 FROM products WHERE id = ?', [$np['id']]));

echo "\nTC09 - reports and CSV export\n";
$an = http('GET', "$base/admin/analytics.php", null, [], $ajar);
check('analytics shows 5 reports', substr_count($an['body'], '<h2>') >= 5 && str_contains($an['body'], 'Service requests by type'));
$csv = http('GET', "$base/admin/analytics.php?export=requests", null, [], $ajar);
check('CSV export works', $csv['code'] === 200 && str_contains($csv['head'], 'text/csv'));

echo "\nTC10 - education content covers safety and e-waste\n";
$lp = http('GET', "$base/learn.php", null, [], $jar);
check('learn page lists hazard topics and the waste-stream table', str_contains($lp['body'], 'Electronic waste') && str_contains($lp['body'], 'Household waste'));
check('at least 10 education topics', (int) db_val('SELECT COUNT(*) FROM education_topics WHERE is_published = 1') >= 10);

echo "\nTC11 - location tree covers Kirinyaga and Embu\n";
foreach (['Kirinyaga', 'Embu'] as $c) {
    check("$c has districts, locations and wards", (int) db_val('SELECT COUNT(DISTINCT sub_county) FROM locations WHERE county = ?', [$c]) >= 3 && (int) db_val('SELECT COUNT(DISTINCT ward) FROM locations WHERE county = ?', [$c]) >= 15);
}

echo "\nTC12 - sign out ends the session\n";
$lo = http('GET', "$base/admin/logout.php", null, [], $ajar);
$after = http('GET', "$base/admin/index.php", null, [], $ajar);
check('admin pages locked after logout', $after['code'] === 302 && str_contains($after['location'], 'login.php'));

printf("\n%d passed, %d failed\n", $pass, $fail);
exit($fail === 0 ? 0 : 1);
