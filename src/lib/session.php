<?php
declare(strict_types=1);

/** Hardened PHP session (cookie flags, strict mode). */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('wno_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/* ---------- Flash messages (shown once after a redirect) ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- Sticky form values / errors ---------- */
function old_set(array $data, array $errors = []): void
{
    $_SESSION['old'] = $data;
    $_SESSION['errors'] = $errors;
}

function old(string $key, string $default = ''): string
{
    $v = $_SESSION['old'][$key] ?? $default;
    return is_string($v) ? $v : $default;
}

function field_error(string $key): string
{
    return (string) ($_SESSION['errors'][$key] ?? '');
}

function old_clear(): void
{
    unset($_SESSION['old'], $_SESSION['errors']);
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token = null): bool
{
    $token ??= (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return $token !== '' && hash_equals((string) ($_SESSION['csrf'] ?? ''), $token);
}

function csrf_require(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'json') || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            json_response(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.'], 419);
        }
        exit('Session expired. Please go back, refresh the page and try again.');
    }
}

/* ---------- Simple cookie helper (used for the "remember my details" convenience) ---------- */
function set_plain_cookie(string $name, string $value, int $days = 30): void
{
    setcookie($name, $value, [
        'expires'  => time() + $days * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}
