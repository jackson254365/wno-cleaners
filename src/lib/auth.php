<?php
declare(strict_types=1);

/**
 * Staff / administrator authentication (sessions + cookies).
 * Passwords are stored with password_hash(); login attempts are rate limited.
 */
const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $cache = null;
    }
    $u = db_one('SELECT id, full_name, email, phone, role, is_active, must_change_password FROM users WHERE id = ?', [$id]);
    if (!$u || !(int) $u['is_active']) {
        unset($_SESSION['user_id']);
        return $cache = null;
    }
    return $cache = $u;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/** Gate for admin pages. $role = 'staff' (any signed-in staff) or 'admin' (admins only). */
function require_login(string $role = 'staff'): array
{
    $u = current_user();
    if (!$u) {
        redirect('admin/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($u['must_change_password'] && !str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'password.php') && !str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'logout.php')) {
        flash('info', 'For your security, please set a new password before continuing.');
        redirect('admin/password.php');
    }
    if ($role === 'admin' && $u['role'] !== 'admin') {
        http_response_code(403);
        exit('403 - Administrator access required.');
    }
    return $u;
}

function login_blocked(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
    $n = (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE created_at >= ? AND (email = ? OR ip = ?)', [$since, $email, client_ip()]);
    return $n >= MAX_LOGIN_ATTEMPTS;
}

function attempt_login(string $email, string $password, bool $remember = false): bool
{
    $email = strtolower(trim($email));
    if (login_blocked($email)) {
        return false;
    }
    $u = db_one('SELECT * FROM users WHERE email = ? AND is_active = 1', [$email]);
    // Always run a hash check so timing does not reveal whether the email exists.
    $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltuQ3eCzy3o0kFhYk2x9Ge0zQeB5bOe';
    $ok = password_verify($password, $hash) && $u;
    if (!$ok) {
        db_insert('login_attempts', ['email' => $email, 'ip' => client_ip(), 'created_at' => now()]);
        return false;
    }
    db_exec('DELETE FROM login_attempts WHERE email = ?', [$email]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $u['id'];
    db_update('users', (int) $u['id'], ['last_login_at' => now()]);
    if ($remember) {
        // Convenience cookie: remembers the e-mail on the login form only (never a password or token).
        set_plain_cookie('wno_last_email', $email, 30);
    }
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}

function validate_password_strength(string $pw): ?string
{
    if (strlen($pw) < 10) return 'Use at least 10 characters.';
    if (!preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Include upper-case, lower-case and a number.';
    }
    return null;
}
