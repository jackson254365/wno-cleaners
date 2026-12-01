<?php
/** Staff / administrator sign-in (PHP session + cookie). */
require_once __DIR__ . '/../../src/bootstrap.php';

if (current_user()) {
    redirect('admin/index.php');
}

/** Only allow redirects back into the admin area. */
function safe_next(string $next): string
{
    if ($next !== '' && $next[0] === '/' && !str_starts_with($next, '//') && str_contains($next, '/admin/') && !str_contains($next, 'login.php')) {
        return $next;
    }
    return '';
}

$error = '';
$next = safe_next(input('next'));
$email = $_COOKIE['wno_last_email'] ?? '';

if (is_post()) {
    csrf_require();
    $email = strtolower(input('email'));
    $password = (string) ($_POST['password'] ?? '');
    if ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } elseif (login_blocked($email)) {
        $error = 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MINUTES . ' minutes and try again.';
    } elseif (attempt_login($email, $password, isset($_POST['remember']))) {
        header('Location: ' . ($next !== '' ? $next : url('admin/index.php')));
        exit;
    } else {
        $error = 'Wrong email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Staff sign-in | Wild N out cleaners</title>
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/extra.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" action="<?= e(url('admin/login.php')) ?>" data-validate novalidate>
    <a class="brand" href="<?= e(url('index.php')) ?>"><?= brand_mark() ?><span><strong>Wild N out</strong><small>cleaners</small></span></a>
    <h1>Staff sign-in</h1>
    <p class="muted" style="margin:0;font-size:13px">Administrators and staff only.</p>
    <?php foreach (flash_pull() as $f): ?><div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <label>Email<input name="email" type="email" required autocomplete="username" value="<?= e($email) ?>" autofocus></label>
    <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
    <label class="check"><input type="checkbox" name="remember" value="1"<?= $email !== '' ? ' checked' : '' ?>> Remember my email on this device</label>
    <button class="button button-primary" type="submit">Sign in <?= icon('arrow-right', 16) ?></button>
    <a class="text-button" href="<?= e(url('index.php')) ?>">&larr; Back to website</a>
  </form>
</div>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
</body>
</html>
