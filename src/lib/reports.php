<?php
declare(strict_types=1);

/** Reporting queries. All take an inclusive date range (YYYY-MM-DD) and use prepared statements. */
function report_range(): array
{
    $from = input('from');
    $to = input('to');
    $ok = fn(string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
    $from = $ok($from) ? $from : date('Y-m-d', strtotime('-90 days'));
    $to = $ok($to) ? $to : date('Y-m-d');
    return [$from . ' 00:00:00', $to . ' 23:59:59', $from, $to];
}

/** REPORT 1 - service requests by type and status */
function report_requests_by_type_status(string $from, string $to): array
{
    return db_all('SELECT request_type, status, COUNT(*) AS total FROM service_requests WHERE created_at BETWEEN ? AND ? GROUP BY request_type, status ORDER BY request_type, status', [$from, $to]);
}

/** REPORT 2 - problem reports by county / sub-county and status */
function report_problems_by_location_status(string $from, string $to): array
{
    return db_all('SELECT county, sub_county, status, COUNT(*) AS total FROM waste_reports WHERE created_at BETWEEN ? AND ? GROUP BY county, sub_county, status ORDER BY county, sub_county, status', [$from, $to]);
}

/** REPORT 3 - sales by product and category (orders that are not cancelled) */
function report_sales_by_product(string $from, string $to): array
{
    return db_all("SELECT COALESCE(p.category, 'Removed product') AS category, i.product_name, SUM(i.quantity) AS units, SUM(i.quantity * i.unit_price) AS revenue
        FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id
        WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?
        GROUP BY category, i.product_name ORDER BY revenue DESC", [$from, $to]);
}

function report_sales_by_category(string $from, string $to): array
{
    return db_all("SELECT COALESCE(p.category, 'Removed product') AS category, SUM(i.quantity) AS units, SUM(i.quantity * i.unit_price) AS revenue
        FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id
        WHERE o.status <> 'cancelled' AND o.created_at BETWEEN ? AND ?
        GROUP BY category ORDER BY revenue DESC", [$from, $to]);
}

/** REPORT 4 - monthly orders and collected M-Pesa money */
function report_monthly_sales(string $from, string $to): array
{
    $m = sql_month('created_at');
    return db_all("SELECT $m AS period, COUNT(*) AS orders, SUM(total_amount) AS ordered, SUM(amount_paid) AS collected FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ? GROUP BY period ORDER BY period", [$from, $to]);
}

function report_payments_by_status(string $from, string $to): array
{
    return db_all('SELECT status, COUNT(*) AS total, SUM(amount) AS amount FROM payments WHERE created_at BETWEEN ? AND ? GROUP BY status ORDER BY status', [$from, $to]);
}

function dashboard_stats(): array
{
    $today = date('Y-m-d 00:00:00');
    return [
        'new_requests'  => (int) db_val("SELECT COUNT(*) FROM service_requests WHERE status = 'new'"),
        'new_reports'   => (int) db_val("SELECT COUNT(*) FROM waste_reports WHERE status = 'new'"),
        'open_orders'   => (int) db_val("SELECT COUNT(*) FROM orders WHERE status IN ('pending','partially_paid','paid','processing')"),
        'collected'     => (int) db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'success'"),
        'collected_today' => (int) db_val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'success' AND created_at >= ?", [$today]),
        'products'      => (int) db_val('SELECT COUNT(*) FROM products WHERE is_available = 1'),
        'topics'        => (int) db_val('SELECT COUNT(*) FROM education_topics WHERE is_published = 1'),
        'locations'     => (int) db_val('SELECT COUNT(*) FROM locations WHERE is_active = 1'),
    ];
}

/** Pure CSS horizontal bar chart. $rows = [label => number]. */
function bar_chart(array $rows, string $unit = '', string $color = 'var(--green)'): string
{
    if (!$rows) {
        return '<p class="muted">No data for this period.</p>';
    }
    $max = max(1, max($rows));
    $html = '<div class="bars">';
    foreach ($rows as $label => $value) {
        $w = max(2, (int) round($value / $max * 100));
        $html .= '<div class="bar-row"><span class="bar-label">' . e($label) . '</span><span class="bar-track"><span class="bar-fill" style="width:' . $w . '%;background:' . e($color) . '"></span></span><span class="bar-value">' . e(number_format((float) $value)) . e($unit) . '</span></div>';
    }
    return $html . '</div>';
}

/** Stream rows as a CSV download. */
function csv_download(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
    fputcsv($out, $header);
    foreach ($rows as $r) {
        // Neutralise spreadsheet formula injection
        $r = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, array_values($r));
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}
