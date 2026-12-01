<?php
require_once __DIR__ . '/../src/bootstrap.php';
page_start(['title' => 'Contact us', 'nav' => 'contact']);
$areas = db_all('SELECT county, sub_county, COUNT(*) AS n FROM locations WHERE is_active = 1 GROUP BY county, sub_county ORDER BY county, sub_county');
$byCounty = [];
foreach ($areas as $a) $byCounty[$a['county']][] = $a['sub_county'];
?>
      <section class="section contact-section">
        <div class="section-heading"><div><span class="section-kicker">Talk to us</span><h2>We are <em>here to help.</em></h2></div><p>Call, write or send a request online. We usually respond within 24 hours.</p></div>
        <div class="service-grid">
          <article class="service-card"><div class="service-icon green-icon"><?= icon('phone', 24) ?></div><h3>Call us</h3><p><?= e(CONTACT_PHONE) ?><br>Mon&ndash;Sat, 7:30am &ndash; 6:00pm</p><a class="card-link" href="tel:<?= e(preg_replace('/\s+/', '', CONTACT_PHONE)) ?>">Call now <?= icon('arrow-right', 16) ?></a></article>
          <article class="service-card"><div class="service-icon blue-icon"><?= icon('send', 24) ?></div><h3>Email us</h3><p><?= e(CONTACT_EMAIL) ?><br>For schools, estates and businesses.</p><a class="card-link" href="mailto:<?= e(CONTACT_EMAIL) ?>">Write an email <?= icon('arrow-right', 16) ?></a></article>
          <article class="service-card featured-service"><div class="service-icon yellow-icon"><?= icon('truck', 24) ?></div><h3>Request online</h3><p>Pickups, problem reports and water-care enquiries, with precise location selection.</p><a class="card-link" href="<?= e(url('services.php#request')) ?>">Open the form <?= icon('arrow-right', 16) ?></a></article>
        </div>
      </section>
      <section class="community-section">
        <div><span class="section-kicker">Where we serve</span><h2>Kirinyaga &amp;<br><em>Embu counties.</em></h2></div>
        <div class="audience-grid">
          <?php foreach ($byCounty as $county => $subs): ?><div><?= icon('map-pin', 22) ?><strong><?= e($county) ?> County</strong><span><?= e(implode(', ', $subs)) ?></span></div><?php endforeach; ?>
          <div><?= icon('smartphone', 22) ?><strong>Pay by M-Pesa</strong><span>Any amount, straight from your phone.</span></div>
        </div>
      </section>
<?php page_end();
