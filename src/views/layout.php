<?php
declare(strict_types=1);

/** Public site layout. Usage: page_start(['title'=>..., 'nav'=>'shop']); ... page_end(); */
function nav_items(): array
{
    return [
        'home'     => ['Home', 'index.php'],
        'services' => ['Services', 'services.php'],
        'shop'     => ['Shop', 'shop.php'],
        'learn'    => ['Learn', 'learn.php'],
        'pay'      => ['Pay via M-Pesa', 'pay.php'],
        'contact'  => ['Contact', 'contact.php'],
    ];
}

function brand_mark(int $size = 19, bool $dots = true): string
{
    return '<span class="brand-mark">' . ($dots ? '<span class="mark-dot dot-one"></span><span class="mark-dot dot-two"></span><span class="mark-dot dot-three"></span>' : '') . icon('trash', $size) . '</span>';
}

function render_flash(): void
{
    foreach (flash_pull() as $f) {
        echo '<div class="flash flash-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
}

function page_start(array $opt = []): void
{
    $title = $opt['title'] ?? 'Smart waste, cleaner communities';
    $nav = $opt['nav'] ?? '';
    $desc = $opt['description'] ?? 'Smart waste collection, sanitation products, and practical education for cleaner homes, schools, and neighborhoods.';
    $products = array_map(fn($p) => [
        'id' => (int) $p['id'], 'name' => $p['name'], 'price' => (int) $p['unit_price'], 'color' => $p['color'],
        'svg' => icon($p['icon'], 25),
    ], get_products());
    [$min, $max] = mpesa_limits();
    $cfg = [
        'csrf' => csrf_token(), 'base' => rtrim(url(''), '/'), 'products' => $products,
        'mpesaMode' => mpesa_mode(), 'minAmount' => $min, 'maxAmount' => $max,
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Wild N out cleaners</title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#13533d">
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/extra.css')) ?>">
</head>
<body>
<main class="site-shell" id="top">
  <div class="top-strip"><span><?= icon('zap', 14) ?> Same-day collection in selected areas</span><span class="top-strip-location"><?= icon('map-pin', 14) ?> Serving Kirinyaga &amp; Embu: homes, schools &amp; local businesses</span></div>
  <header class="site-header">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="Wild N out cleaners home">
      <?= brand_mark() ?>
      <span><strong>Wild N out</strong><small>cleaners</small></span>
    </a>
    <nav class="main-nav" id="main-nav" aria-label="Main navigation">
      <?php foreach (nav_items() as $key => [$label, $href]): ?>
        <a href="<?= e(url($href)) ?>"<?= $nav === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="header-actions">
      <button class="cart-button" type="button" data-open-cart aria-label="Open cart"><?= icon('shopping-bag', 18) ?><span>Cart</span><b data-cart-count hidden>0</b></button>
      <button class="menu-button" type="button" id="menu-button" aria-label="Toggle menu" aria-expanded="false"><?= icon('menu', 22) ?></button>
    </div>
  </header>
  <?php if (!empty($_SESSION['flash'])): ?><div class="flash-wrap"><?php render_flash(); ?></div><?php endif; ?>
<?php
    $GLOBALS['__cfg'] = $cfg;
}

function page_end(): void
{
    $cfg = $GLOBALS['__cfg'] ?? [];
    ?>
  <footer class="site-footer" id="contact">
    <div class="footer-top">
      <div class="brand footer-brand"><?= brand_mark(19, false) ?><span><strong>Wild N out</strong><small>cleaners</small></span></div>
      <p>Making the everyday act of caring for our spaces feel simple, shared, and worthwhile.</p>
      <div class="footer-contact">
        <span><?= icon('phone', 15) ?> <?= e(CONTACT_PHONE) ?></span>
        <span><?= icon('send', 15) ?> <?= e(CONTACT_EMAIL) ?></span>
        <span><a href="<?= e(url('admin/login.php')) ?>" class="staff-link"><?= icon('lock', 14) ?> Staff login</a></span>
      </div>
    </div>
    <div class="footer-bottom"><span>&copy; <?= date('Y') ?> Wild N out cleaners</span><span>Smart waste management for brighter places.</span><span class="hazard-label"><?= icon('alert', 13) ?> Handle hazardous waste safely</span></div>
  </footer>

  <!-- Cart drawer + M-Pesa checkout (behaviour in assets/js/cart.js) -->
  <div class="cart-overlay" id="cart-overlay" hidden>
    <aside class="cart-drawer" role="dialog" aria-modal="true" aria-label="Shopping cart">
      <div class="cart-header"><div><span class="section-kicker">Your selection</span><h2 id="cart-title">Your cart <span data-cart-count-text>(0)</span></h2></div><button type="button" data-close-cart aria-label="Close cart"><?= icon('x', 21) ?></button></div>
      <div id="cart-view-items" class="cart-view"></div>
      <div id="cart-view-checkout" class="cart-view" hidden>
        <form id="checkout-form" class="checkout-form" novalidate>
          <p class="mini-title">Pay with M-Pesa</p>
          <label>Full name<input name="full_name" required autocomplete="name" placeholder="e.g. Amina Wanjiku"></label>
          <label>M-Pesa phone number<input name="phone" type="tel" required inputmode="tel" autocomplete="tel" placeholder="07XX XXX XXX"></label>
          <label>Delivery location / landmark<input name="delivery_location" maxlength="255" placeholder="Estate, town, landmark"></label>
          <label>Amount to pay now (KES)
            <input name="amount" required inputmode="numeric" placeholder="e.g. 500">
            <span class="amount-chips"><button type="button" data-amount="full">Full total</button><button type="button" data-amount="half">Half</button></span>
            <small class="hint">You can enter any amount. Anything less than the total is recorded as a part payment.</small>
          </label>
          <p class="form-error" id="checkout-error" role="alert" hidden></p>
          <button class="button button-primary checkout-button" type="submit"><?= icon('smartphone', 17) ?> Send M-Pesa prompt</button>
          <button class="text-button" type="button" data-back-to-cart>&larr; Back to cart</button>
        </form>
      </div>
      <div id="cart-view-status" class="cart-view" hidden></div>
    </aside>
  </div>
</main>
<script>window.WNO = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= e(url('assets/js/site.js')) ?>"></script>
<script src="<?= e(url('assets/js/mpesa.js')) ?>"></script>
<script src="<?= e(url('assets/js/cart.js')) ?>"></script>
<?php if (!empty($GLOBALS['__page_js'])): foreach ($GLOBALS['__page_js'] as $js): ?><script src="<?= e(url($js)) ?>"></script><?php endforeach; endif; ?>
</body>
</html>
<?php
}
