<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/views/partials.php';

$topics = get_topics();
$cats = [];
foreach ($topics as $t) $cats[$t['category']] = ($cats[$t['category']] ?? 0) + 1;
$hazard = array_values(array_filter($topics, fn($t) => $t['is_hazard']));

page_start(['title' => 'The clean guide: sorting and safe handling', 'nav' => 'learn']);
?>
      <section class="learn-section learn-page" id="learn">
        <div class="learn-visual"><div class="learn-circle"><?= icon('recycle', 60) ?><span>Learn<br>to sort</span></div><div class="floating-tip tip-one"><?= icon('leaf', 16) ?> Reusables</div><div class="floating-tip tip-two"><?= icon('alert', 16) ?> Hazardous</div><div class="floating-tip tip-three"><?= icon('droplets', 16) ?> Water care</div></div>
        <div class="learn-copy"><span class="section-kicker">03 / The clean guide</span><h2>Know what goes<br><em>where.</em></h2><p>A little knowledge makes a big difference. Use our guide to sort household waste, handle hazards safely and care for clean water.</p>
          <div class="chip-row" id="topic-filter"><button type="button" class="chip active" data-topic-cat="All">All topics (<?= count($topics) ?>)</button><?php foreach ($cats as $c => $n): ?><button type="button" class="chip" data-topic-cat="<?= e($c) ?>"><?= e($c) ?> (<?= $n ?>)</button><?php endforeach; ?></div>
          <div class="learn-list" id="topic-list"><?php foreach ($topics as $i => $t) echo render_topic($t, $i === 0, true); ?></div>
        </div>
      </section>

      <section class="section hazard-section">
        <div class="hazard-banner"><span class="service-icon yellow-icon"><?= icon('alert', 26) ?></span><div><h2>Hazard quick rules</h2><p>Yellow marks hazardous material. When in doubt, keep it separate, sealed, labelled and away from children, then <a href="<?= e(url('services.php?type=pickup#request')) ?>">book a safe collection</a>.</p></div></div>
        <div class="rule-grid">
          <div><strong>Never mix</strong><span>Bleach, ammonia, acids and other chemicals can release toxic gas.</span></div>
          <div><strong>Never burn</strong><span>Plastics, batteries and e-waste produce poisonous smoke.</span></div>
          <div><strong>Never bin</strong><span>Batteries, bulbs, paint, oil, sharps and medicines need safe drop-off.</span></div>
          <div><strong>Always protect</strong><span>Gloves, mask, closed shoes. Wash hands after every clean-up.</span></div>
        </div>
      </section>

      <section class="section streams-section">
        <div class="section-heading"><div><span class="section-kicker">Reference</span><h2>Household waste <em>streams.</em></h2></div><p>The main waste categories collected by residents and waste management companies, and the usual way to handle each.</p></div>
        <div class="table-wrap"><table class="data-table streams-table">
          <thead><tr><th>Waste category</th><th>Common household examples</th><th>Primary collection &amp; handling</th></tr></thead>
          <tbody><?php foreach (waste_streams() as [$cat, $ex, $how, $flag]): ?>
            <tr class="<?= $flag ? 'row-hazard' : '' ?>"><td><strong><?= $flag ? icon('alert', 14) . ' ' : '' ?><?= e($cat) ?></strong></td><td><?= e($ex) ?></td><td><?= e($how) ?></td></tr>
          <?php endforeach; ?></tbody></table></div>

        <div class="roles-grid">
          <div class="role-card"><h3><?= icon('home', 18) ?> Residents</h3><ul class="tip-list"><li>Separate waste at home into general trash, dry recyclables, organics and e-waste.</li><li>Rinse containers, flatten cardboard and remove personal data from electronics.</li><li>Store batteries, chemicals and sharps safely and deliver them to authorised collection points.</li></ul></div>
          <div class="role-card"><h3><?= icon('truck', 18) ?> Waste management companies</h3><ul class="tip-list"><li>Run scheduled collection for general waste, recycling and organic bins.</li><li>Provide safe transport, depots and certified recycling for e-waste and hazardous materials.</li><li>Sort recyclables, compost organics and safely treat residual and hazardous waste.</li></ul></div>
        </div>
      </section>
<?php $GLOBALS['__page_js'] = ['assets/js/learn.js']; page_end();
