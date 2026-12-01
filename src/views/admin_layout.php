<?php
declare(strict_types=1);

function admin_nav(): array
{
    return [
        'dashboard' => ['Dashboard', 'admin/index.php', 'dashboard', 'staff'],
        'requests'  => ['Service requests', 'admin/requests.php', 'truck', 'staff'],
        'reports'   => ['Problem reports', 'admin/problem-reports.php', 'circle-alert', 'staff'],
        'orders'    => ['Orders', 'admin/orders.php', 'shopping-bag', 'staff'],
        'payments'  => ['M-Pesa payments', 'admin/payments.php', 'smartphone', 'staff'],
        'products'  => ['Products', 'admin/products.php', 'package', 'staff'],
        'education' => ['Education', 'admin/education.php', 'graduation', 'staff'],
        'locations' => ['Locations', 'admin/locations.php', 'map-pin', 'staff'],
        'analytics' => ['Reports & analytics', 'admin/analytics.php', 'chart', 'staff'],
        'users'     => ['Staff accounts', 'admin/users.php', 'users', 'admin'],
        'source'    => ['Source code', 'admin/source.php', 'code', 'admin'],
    ];
}

function admin_start(string $title, string $active, string $role = 'staff'): array
{
    $user = require_login($role);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> | Admin | Wild N out cleaners</title>
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/extra.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-side" id="admin-side">
    <a class="brand" href="<?= e(url('admin/index.php')) ?>"><?= brand_mark(19, false) ?><span><strong>Wild N out</strong><small>admin</small></span></a>
    <nav>
      <?php foreach (admin_nav() as $key => [$label, $href, $ic, $need]): if ($need === 'admin' && $user['role'] !== 'admin') continue; ?>
        <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= icon($ic, 17) ?> <?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-side-foot">
      <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('home', 16) ?> View website</a>
      <a href="<?= e(url('admin/password.php')) ?>"><?= icon('lock', 16) ?> Change password</a>
      <a href="<?= e(url('admin/logout.php')) ?>"><?= icon('log-out', 16) ?> Sign out</a>
    </div>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <button type="button" class="menu-button admin-menu" id="admin-menu" aria-label="Toggle menu"><?= icon('menu', 22) ?></button>
      <h1><?= e($title) ?></h1>
      <span class="admin-user"><?= icon('user', 16) ?> <?= e($user['full_name']) ?> <em><?= e($user['role']) ?></em></span>
    </header>
    <div class="admin-content">
      <?php foreach (flash_pull() as $f): ?><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div><?php endforeach; ?>
<?php
    return $user;
}

function admin_end(): void
{
    ?>
    </div>
  </div>
</div>
<script>window.WNO = <?= json_encode(['csrf' => csrf_token(), 'base' => rtrim(url(''), '/'), 'mpesaMode' => mpesa_mode(), 'minAmount' => mpesa_limits()[0], 'maxAmount' => mpesa_limits()[1]]) ?>;</script>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
<script src="<?= e(url('assets/js/mpesa.js')) ?>"></script>
<script src="<?= e(url('assets/js/admin.js')) ?>"></script>
</body>
</html>
<?php
}

/** Reusable confirm-delete form button (POST + CSRF). */
function delete_form(string $action, int $id, string $label = 'Delete', string $confirm = 'Delete this record? This cannot be undone.'): string
{
    return '<form method="post" class="inline-form" onsubmit="return confirm(' . e(json_encode($confirm)) . ')">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="link-danger">' . e($label) . '</button></form>';
}

function select_options(array $options, string $selected, bool $labelsFromKeys = false): string
{
    $html = '';
    foreach ($options as $k => $v) {
        $val = $labelsFromKeys ? $k : $v;
        $html .= '<option value="' . e($val) . '"' . ((string) $val === $selected ? ' selected' : '') . '>' . e(is_string($v) ? ucwords(str_replace('_', ' ', $v)) : $v) . '</option>';
    }
    return $html;
}

/** Pagination: returns [offset, pages, page]. */
function paginate(int $total, int $perPage = 15): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
    return [($page - 1) * $perPage, $pages, $page];
}

/** Current query string without "page" (and optional extra keys), for building links. */
function query_without(array $drop = ['page']): string
{
    $q = $_GET;
    foreach ($drop as $k) unset($q[$k]);
    return http_build_query($q);
}

function render_pager(int $page, int $pages): string
{
    if ($pages <= 1) return '';
    $base = query_without();
    $link = fn(int $p, string $label) => '<a href="?' . e($base . ($base ? '&' : '') . 'page=' . $p) . '">' . $label . '</a>';
    $html = '<div class="pager">';
    if ($page > 1) $html .= $link($page - 1, '&larr; Prev');
    $html .= '<span class="cur">Page ' . $page . ' of ' . $pages . '</span>';
    if ($page < $pages) $html .= $link($page + 1, 'Next &rarr;');
    return $html . '</div>';
}

/** Whitelist helper for filters taken from the query string. */
function pick(string $key, array $allowed, string $default = ''): string
{
    $v = (string) ($_GET[$key] ?? $default);
    return in_array($v, $allowed, true) ? $v : $default;
}

function field_msg(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<em class="field-error">' . e($errors[$key]) . '</em>' : '';
}
