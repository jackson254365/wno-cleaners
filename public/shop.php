<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/views/partials.php';

$products = get_products();
$active = (string) ($_GET['cat'] ?? 'All products');
if ($active !== 'All products' && !in_array($active, PRODUCT_CATEGORIES, true)) $active = 'All products';
$counts = array_count_values(array_column($products, 'category'));

page_start(['title' => 'Clean living shop', 'nav' => 'shop']);
?>
      <section class="section shop-section" id="shop">
        <div class="section-heading shop-heading"><div><span class="section-kicker">02 / Clean living shop</span><h2>Good tools for<br><em>good habits.</em></h2></div><p>Simple, affordable products that make sorting, cleaning, protection and water care easier. Everything from <?= e(kes(PRODUCT_MIN_PRICE)) ?> to <?= e(kes(PRODUCT_MAX_PRICE)) ?>.</p></div>

        <div class="purpose-row">
          <?php foreach (category_blurbs() as $cat => $blurb): $ic = ['Waste tools' => 'trash', 'Sanitary care' => 'sparkles', 'Health & safety' => 'shield', 'Water care' => 'droplets'][$cat]; $tone = ['Waste tools' => 'green-icon', 'Sanitary care' => 'blue-icon', 'Health & safety' => 'yellow-icon', 'Water care' => 'blue-icon'][$cat]; ?>
            <button type="button" class="purpose-card" data-filter-cat="<?= e($cat) ?>"><span class="service-icon <?= $tone ?>"><?= icon($ic, 22) ?></span><span><strong><?= e($cat) ?></strong><small><?= e($blurb) ?> &middot; <?= (int) ($counts[$cat] ?? 0) ?> items</small></span></button>
          <?php endforeach; ?>
        </div>

        <div class="shop-toolbar">
          <div class="category-tabs" role="tablist">
            <?php foreach (array_merge(['All products'], PRODUCT_CATEGORIES) as $category): ?>
              <button type="button" data-filter-cat="<?= e($category) ?>" class="<?= $active === $category ? 'active' : '' ?>"><?= e($category) ?></button>
            <?php endforeach; ?>
          </div>
          <button class="cart-summary" type="button" data-open-cart><?= icon('shopping-bag', 17) ?> <span data-cart-count-text-plain>0 items</span> <strong data-cart-total>KES 0</strong></button>
        </div>
        <div class="shop-filters">
          <input type="search" id="product-search" placeholder="Search products or what they are used for..." aria-label="Search products">
          <select id="product-sort" aria-label="Sort products"><option value="">Sort: category</option><option value="low">Price: low to high</option><option value="high">Price: high to low</option></select>
          <span class="muted" id="product-count"></span>
        </div>

        <div class="product-grid" id="product-grid">
          <?php foreach ($products as $p) echo render_product_card($p); ?>
        </div>
        <p class="empty-note" id="no-products" hidden>No products match your search.</p>
        <p class="pay-note"><?= icon('smartphone', 16) ?> Pay securely with M-Pesa at checkout. You choose how much to pay now. <a href="<?= e(url('pay.php')) ?>">Make a standalone payment</a></p>
      </section>
<?php $GLOBALS['__page_js'] = ['assets/js/shop.js']; $GLOBALS['__shop_active'] = $active; page_end();
