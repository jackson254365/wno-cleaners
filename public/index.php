<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/views/partials.php';

$featured = array_slice(array_filter(get_products(), fn($p) => in_array($p['name'], [
    'Smart sorting bin', 'Heavy-duty trash bags', 'Reusable cleaning gloves', 'PureFlow tap filter', 'Chlorine water tabs', 'Soft hand towels'], true)), 0, 6);
$tips = array_slice(get_topics(), 0, 3);
$stats = ['products' => count(get_products()), 'topics' => count(get_topics())];

page_start(['title' => 'Smart waste, cleaner communities', 'nav' => 'home']);
?>
      <section class="hero">
        <div class="hero-copy">
          <div class="eyebrow"><span class="eyebrow-line"></span> Cleaner places. Healthier lives.</div>
          <h1>Good waste habits make <em>great</em> communities.</h1>
          <p>Wild N out cleaners makes everyday waste management simple, reliable, and better for everyone &mdash; from your doorstep to the whole neighborhood.</p>
          <div class="hero-buttons"><a class="button button-primary" href="<?= e(url('services.php#request')) ?>">Request a service <?= icon('arrow-right', 17) ?></a><a class="text-button" href="<?= e(url('learn.php')) ?>">Explore the guide <span>&nearr;</span></a></div>
          <div class="trust-row"><div class="avatar-stack"><span>W</span><span>N</span><span>O</span></div><span><strong>Trusted by 120+ households</strong><small>and growing every week</small></span></div>
        </div>
        <div class="hero-art" aria-label="Illustration of a clean neighborhood" role="img">
          <div class="sun"></div><div class="hill hill-back"></div><div class="hill hill-front"></div>
          <div class="hero-card hero-card-top"><?= icon('shield', 19) ?><span><strong>Safe &amp; responsible</strong><small>Collection you can count on</small></span></div>
          <div class="house house-one"><div class="roof"></div><div class="window"></div><div class="door"></div></div><div class="house house-two"><div class="roof"></div><div class="window"></div><div class="door"></div></div>
          <div class="tree tree-one"><i></i><b></b><span></span></div><div class="tree tree-two"><i></i><b></b><span></span></div>
          <div class="person person-one"><div class="head"></div><div class="body"></div><div class="legs"></div></div><div class="bin-illustration"><div class="bin-lid"></div><div class="bin-body"><span>WNO</span></div></div>
          <div class="hero-card hero-card-bottom"><?= icon('recycle', 19) ?><span><strong>Sort. Save. Sustain.</strong><small>Small actions, big impact</small></span></div>
        </div>
      </section>

      <section class="impact-bar"><div><strong>3</strong><span>ways to make a difference</span></div><div><strong>24h</strong><span>response on reports</span></div><div><strong>KES 20&ndash;2,500</strong><span>affordable products</span></div><div class="impact-note"><?= icon('leaf', 20) ?> Better habits start at home.</div></section>

      <section class="section services-section" id="services">
        <div class="section-heading"><div><span class="section-kicker">01 / Smart waste management</span><h2>Everything cleaner<br><em>starts here.</em></h2></div><p>From a one-time collection to a full home water-care setup, we help you keep your space healthy without the hassle.</p></div>
        <div class="service-grid">
          <article class="service-card featured-service"><div class="service-icon green-icon"><?= icon('truck', 24) ?></div><span class="service-number">01</span><h3>Book a waste pickup</h3><p>Schedule a convenient garbage pickup for your home, school, or local business.</p><a class="card-link" href="<?= e(url('services.php?type=pickup#request')) ?>">Book a pickup <?= icon('arrow-right', 16) ?></a></article>
          <article class="service-card"><div class="service-icon blue-icon"><?= icon('circle-alert', 24) ?></div><span class="service-number">02</span><h3>Report a problem</h3><p>Tell us about illegal dumping, overflowing bins, or an area needing attention.</p><a class="card-link" href="<?= e(url('services.php?type=report#request')) ?>">Make a report <?= icon('arrow-right', 16) ?></a></article>
          <article class="service-card"><div class="service-icon yellow-icon"><?= icon('droplets', 24) ?></div><span class="service-number">03</span><h3>Safer water at home</h3><p>Install a clean filtration tap and get practical chlorine-care guidance.</p><a class="card-link" href="<?= e(url('shop.php?cat=Water+care')) ?>">See water care <?= icon('arrow-right', 16) ?></a></article>
        </div>
      </section>

      <section class="section shop-section" id="shop">
        <div class="section-heading shop-heading"><div><span class="section-kicker">02 / Clean living shop</span><h2>Good tools for<br><em>good habits.</em></h2></div><p>Simple, affordable products &mdash; <?= (int) $stats['products'] ?> items from <?= e(kes(PRODUCT_MIN_PRICE)) ?> to <?= e(kes(PRODUCT_MAX_PRICE)) ?> &mdash; that make sorting, cleaning, protection and water care easier.</p></div>
        <div class="product-grid">
          <?php foreach ($featured as $p): echo render_product_card($p); endforeach; ?>
        </div>
        <p class="center-cta"><a class="button button-primary" href="<?= e(url('shop.php')) ?>">Browse the full shop <?= icon('arrow-right', 17) ?></a></p>
      </section>

      <section class="learn-section" id="learn">
        <div class="learn-visual"><div class="learn-circle"><?= icon('recycle', 60) ?><span>Learn<br>to sort</span></div><div class="floating-tip tip-one"><?= icon('leaf', 16) ?> Reusables</div><div class="floating-tip tip-two"><?= icon('alert', 16) ?> Hazardous</div><div class="floating-tip tip-three"><?= icon('droplets', 16) ?> Water care</div></div>
        <div class="learn-copy"><span class="section-kicker">03 / The clean guide</span><h2>Know what goes<br><em>where.</em></h2><p>A little knowledge makes a big difference. Use our quick guide to sort waste safely, reduce what you throw away, and care for clean water.</p>
          <div class="learn-list">
            <?php foreach ($tips as $i => $t): echo render_topic($t, $i === 0, false); endforeach; ?>
          </div>
          <a class="text-button" href="<?= e(url('learn.php')) ?>">Read the full clean guide (<?= (int) $stats['topics'] ?> topics) <?= icon('arrow-right', 16) ?></a></div>
      </section>

      <section class="community-section"><div><span class="section-kicker">Built for your community</span><h2>Cleaner streets.<br><em>Stronger together.</em></h2></div><div class="audience-grid"><div><?= icon('users', 22) ?><strong>Smart homes</strong><span>Easy pickup and safer water for every household.</span></div><div><?= icon('graduation', 22) ?><strong>Schools &amp; students</strong><span>Practical learning for cleaner campuses.</span></div><div><?= icon('map-pin', 22) ?><strong>Neighborhoods</strong><span>Report problem areas and see change happen.</span></div></div></section>
<?php page_end();
