<?php
require_once __DIR__ . '/../src/bootstrap.php';

[$min, $max] = mpesa_limits();
$orderRef = trim((string) ($_GET['order'] ?? ''));
$order = $orderRef !== '' ? get_order_by_ref($orderRef) : null;
$balance = $order ? max(0, (int) $order['total_amount'] - (int) $order['amount_paid']) : 0;
$demo = mpesa_mode() === 'simulation';

page_start(['title' => 'Pay with M-Pesa', 'nav' => 'pay']);
?>
      <section class="request-section pay-section" id="pay">
        <div class="request-intro"><span class="section-kicker">M-Pesa express</span><h2>Pay from<br>your <em>phone.</em></h2>
          <p>Enter your Safaricom number and <strong>any amount</strong>. We send a prompt to your phone &mdash; just enter your M-Pesa PIN to approve it.</p>
          <ol class="pay-steps"><li>Type your number and the amount</li><li>Tap <b>Send M-Pesa prompt</b></li><li>Enter your PIN when your phone asks</li></ol>
          <div class="response-note"><?= icon('shield', 17) ?> Your PIN is entered on your phone only, never on this site.</div></div>
        <div class="request-form pay-card">
          <?php if ($demo): ?><div class="flash flash-info demo-flag"><b>Demo mode.</b> M-Pesa keys are not configured, so prompts are simulated and no money moves.</div><?php endif; ?>
          <?php if ($orderRef !== '' && !$order): ?><div class="flash flash-error">We could not find order <?= e($orderRef) ?>.</div><?php endif; ?>
          <form id="pay-form" novalidate>
            <?php if ($order): ?><input type="hidden" name="order_ref" value="<?= e($order['ref_code']) ?>">
              <div class="order-summary"><span>Order <strong><?= e($order['ref_code']) ?></strong></span><span>Total <?= e(kes($order['total_amount'])) ?> &middot; Paid <?= e(kes($order['amount_paid'])) ?> &middot; <strong>Balance <?= e(kes($balance)) ?></strong></span></div><?php endif; ?>
            <div class="form-row">
              <label>Your name (optional)<input name="payer_name" maxlength="120" placeholder="e.g. Amina Wanjiku" value="<?= e($order['customer_name'] ?? '') ?>"></label>
              <label>M-Pesa phone number<input name="phone" type="tel" required inputmode="tel" placeholder="07XX XXX XXX" value="<?= e($order ? display_phone($order['phone']) : '') ?>"></label>
            </div>
            <label>Amount (KES)
              <input name="amount" id="pay-amount" required inputmode="numeric" placeholder="Enter any amount, e.g. 500" value="<?= $order && $balance > 0 ? (int) $balance : '' ?>">
              <span class="amount-chips"><?php foreach ([50, 100, 500, 1000, 2500] as $q): ?><button type="button" data-set-amount="<?= $q ?>">KES <?= number_format($q) ?></button><?php endforeach; ?><?php if ($order && $balance > 0): ?><button type="button" data-set-amount="<?= (int) $balance ?>">Full balance</button><?php endif; ?></span>
              <small class="hint">Whole shillings, from KES <?= number_format($min) ?> to KES <?= number_format($max) ?>.</small>
            </label>
            <?php if (!$order): ?><label>What is this payment for? (optional)<input name="account_ref" maxlength="30" placeholder="e.g. Pickup fee, Donation, Order WNO-OR-..."></label><?php endif; ?>
            <p class="form-error" id="pay-error" role="alert" hidden></p>
            <button class="button button-primary" type="submit" id="pay-submit"><?= icon('smartphone', 17) ?> Send M-Pesa prompt</button>
          </form>
          <div id="pay-status" hidden></div>
        </div>
      </section>
<?php $GLOBALS['__page_js'] = ['assets/js/pay.js']; page_end();
