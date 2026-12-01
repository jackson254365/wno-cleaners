<?php
declare(strict_types=1);

/** Environment variables loaded from .env (falls back to real environment variables). */
function env_store(?array $set = null): array
{
    static $store = [];
    if ($set !== null) {
        $store = $set;
    }
    return $store;
}

function load_env(string $file): void
{
    $values = [];
    if (is_readable($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $val] = explode('=', $line, 2);
            $val = trim($val);
            // strip inline comments (only when preceded by whitespace) and quotes
            if ($val !== '' && $val[0] !== '"' && $val[0] !== "'") {
                $val = preg_replace('/\s+#.*$/', '', $val);
            }
            $val = trim((string) $val, " \t\"'");
            $values[trim($key)] = $val;
        }
    }
    env_store($values);
}

function env(string $key, mixed $default = null): mixed
{
    $store = env_store();
    if (array_key_exists($key, $store) && $store[$key] !== '') {
        return $store[$key];
    }
    $real = getenv($key);
    if ($real !== false && $real !== '') {
        return $real;
    }
    return $default;
}

function app_name(): string
{
    return (string) env('APP_NAME', 'Wild N Out Cleaners');
}

/** Absolute site URL without trailing slash. */
function app_url(): string
{
    $configured = (string) env('APP_URL', '');
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/** Business constants used across the site. */
const PRODUCT_MIN_PRICE = 20;    // KES - motto: reliable & affordable
const PRODUCT_MAX_PRICE = 2500;  // KES
const CONTACT_PHONE = '+254 700 000 000';
const CONTACT_EMAIL = 'hello@wildnout.co.ke';
