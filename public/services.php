<?php
require_once __DIR__ . '/../src/bootstrap.php';
require_once __DIR__ . '/../src/views/partials.php';

if (is_post()) {
    csrf_require();
    if (input('website') !== '') {            // honeypot: bots fill hidden fields
        redirect('services.php');
    }
    [$ok, $errors, $ref] = submit_service_form($_POST);
    if ($ok) {
        old_clear();
        $_SESSION['submitted_ref'] = $ref;
        redirect('services.php?done=1#request');
    }
    old_set($_POST, $errors);
    flash('error', 'Please fix the highlighted fields and send again.');
    redirect('services.php#request');
}

$done = isset($_GET['done']) && !empty($_SESSION['submitted_ref']);
$ref = $done ? $_SESSION['submitted_ref'] : '';
if ($done) unset($_SESSION['submitted_ref']);
$preselect = old('request_type') ?: (string) ($_GET['type'] ?? '');
$typeErr = field_error('request_type');

page_start(['title' => 'Services: pickup, reports and water care', 'nav' => 'services']);
?>
      <section class="section services-section">
        <div class="section-heading"><div><span class="section-kicker">01 / Smart waste management</span><h2>Our <em>services.</em></h2></div><p>Choose a service below. Tell us exactly where you are using the county, district, location and ward lists so our crew can plan quickly.</p></div>
        <div class="service-grid">
          <article class="service-card featured-service"><div class="service-icon green-icon"><?= icon('truck', 24) ?></div><span class="service-number">01</span><h3>Book a waste pickup</h3><p>Schedule a convenient garbage pickup for your home, school, or local business.</p><a class="card-link" href="?type=pickup#request">Book a pickup <?= icon('arrow-right', 16) ?></a></article>
          <article class="service-card"><div class="service-icon blue-icon"><?= icon('circle-alert', 24) ?></div><span class="service-number">02</span><h3>Report a problem</h3><p>Tell us about illegal dumping, overflowing bins, or an area needing attention.</p><a class="card-link" href="?type=report#request">Make a report <?= icon('arrow-right', 16) ?></a></article>
          <article class="service-card"><div class="service-icon yellow-icon"><?= icon('droplets', 24) ?></div><span class="service-number">03</span><h3>Safer water at home</h3><p>Install a clean filtration tap and get practical chlorine-care guidance.</p><a class="card-link" href="?type=water_filtration#request">Request water care <?= icon('arrow-right', 16) ?></a></article>
        </div>
      </section>

      <section class="request-section" id="request">
        <div class="request-intro"><span class="section-kicker">Need a hand?</span><h2>Let&apos;s take care<br>of your <em>corner.</em></h2><p>Share your details and what you need. Our team will get back to you with the next available option.</p><div class="response-note"><?= icon('check', 17) ?> We usually respond within 24 hours</div>
          <p class="coverage-note"><?= icon('map-pin', 15) ?> Currently listing Kirinyaga and Embu counties.</p></div>
        <form class="request-form" method="post" action="<?= e(url('services.php')) ?>#request" data-validate novalidate>
          <?php if ($done): ?>
            <div class="submitted-state"><div class="success-icon"><?= icon('check', 28) ?></div><h3>Request received.</h3><p>Thanks for helping make your community cleaner. We&apos;ll reach out soon.<br>Your reference: <strong class="ref-code"><?= e($ref) ?></strong></p><a class="button button-outline" href="<?= e(url('services.php#request')) ?>">Send another request</a></div>
          <?php else: ?>
            <?= csrf_field() ?>
            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <label>What can we help with?
              <select name="request_type" id="request_type" required>
                <option value="" disabled<?= $preselect === '' ? ' selected' : '' ?>>Select a service</option>
                <option value="pickup"<?= $preselect === 'pickup' ? ' selected' : '' ?>>Waste pickup</option>
                <option value="report"<?= $preselect === 'report' ? ' selected' : '' ?>>Report improper disposal</option>
                <option value="water_filtration"<?= $preselect === 'water_filtration' ? ' selected' : '' ?>>Water filtration setup</option>
                <option value="product_enquiry"<?= $preselect === 'product_enquiry' ? ' selected' : '' ?>>Product enquiry</option>
              </select><?php if ($typeErr): ?><em class="field-error"><?= e($typeErr) ?></em><?php endif; ?></label>
            <div class="form-row">
              <label>Full name<input name="full_name" required minlength="2" maxlength="120" placeholder="e.g. Amina Wanjiku" value="<?= e(old('full_name')) ?>"><?php if ($m = field_error('full_name')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>
              <label>Mobile number<input name="phone" type="tel" required inputmode="tel" placeholder="+254 7XX XXX XXX" value="<?= e(old('phone')) ?>"><?php if ($m = field_error('phone')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>
            </div>
            <label>Email address (optional)<input name="email" type="email" maxlength="160" placeholder="you@example.com" value="<?= e(old('email')) ?>"><?php if ($m = field_error('email')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>

            <fieldset class="loc-fieldset"><legend><?= icon('map-pin', 14) ?> Where should we come?</legend>
              <?= location_picker() ?>
            </fieldset>

            <div class="form-row" data-show-for="pickup">
              <label>Type of waste<select name="waste_type"><option value="">Select waste type</option><?php foreach (WASTE_TYPES as $w): ?><option<?= old('waste_type') === $w ? ' selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?></select><?php if ($m = field_error('waste_type')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>
              <label>Preferred pickup date<input name="preferred_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= e(old('preferred_date')) ?>"><?php if ($m = field_error('preferred_date')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>
            </div>
            <label data-show-for="report">Type of problem<select name="issue_type"><option value="">Select the problem</option><?php foreach (ISSUE_TYPES as $w): ?><option<?= old('issue_type') === $w ? ' selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?></select><?php if ($m = field_error('issue_type')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>
            <label>Additional details<textarea name="details" rows="3" maxlength="1500" placeholder="Tell us a little more..."><?= e(old('details')) ?></textarea><?php if ($m = field_error('details')): ?><em class="field-error"><?= e($m) ?></em><?php endif; ?></label>
            <button class="button button-primary" type="submit">Send request <?= icon('send', 16) ?></button>
            <?php old_clear(); ?>
          <?php endif; ?>
        </form>
      </section>
<?php $GLOBALS['__page_js'] = ['assets/js/services.js']; page_end();
