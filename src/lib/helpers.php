<?php
declare(strict_types=1);

/** Escape for HTML output. Use on EVERY dynamic value printed into a page. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format an amount as Kenyan shillings. */
function kes(int|float|string $amount): string
{
    return 'KES ' . number_format((float) $amount, 0);
}

/** Build a URL relative to the site root (works in a sub-folder too). */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
        // strip trailing /admin or /api so the base always points at the public root
        $dir = preg_replace('#/(admin|api)$#', '', $dir);
        $base = $dir === '/' ? '' : $dir;
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed POST/GET input. */
function input(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Read a JSON request body (falls back to form fields). */
function request_data(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '' && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'json')) {
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

function app_log(string $message, string $channel = 'app'): void
{
    $line = sprintf("[%s] %s\n", date('c'), $message);
    @file_put_contents(STORAGE_PATH . "/logs/$channel.log", $line, FILE_APPEND | LOCK_EX);
}

function status_badge(string $status): string
{
    $map = [
        'new' => 'badge-blue', 'pending' => 'badge-yellow', 'scheduled' => 'badge-blue',
        'in_progress' => 'badge-yellow', 'investigating' => 'badge-yellow', 'processing' => 'badge-yellow',
        'partially_paid' => 'badge-yellow',
        'completed' => 'badge-green', 'resolved' => 'badge-green', 'success' => 'badge-green',
        'paid' => 'badge-green', 'delivered' => 'badge-green',
        'cancelled' => 'badge-grey', 'dismissed' => 'badge-grey',
        'failed' => 'badge-red', 'timeout' => 'badge-red',
    ];
    $cls = $map[$status] ?? 'badge-grey';
    return '<span class="badge ' . $cls . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function time_ago(string $datetime): string
{
    $diff = time() - (int) strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' h ago';
    return floor($diff / 86400) . ' d ago';
}
