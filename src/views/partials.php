<?php
// Shared view helpers for public pages (product card, learn topic).

/** One product card (same markup/classes as the original design). */
function render_product_card(array $p): string
{
    ob_start(); ?>
    <article class="product-card" data-category="<?= e($p['category']) ?>" data-name="<?= e(strtolower($p['name'] . ' ' . $p['purpose'])) ?>" data-price="<?= (int) $p['unit_price'] ?>">
      <div class="product-image <?= e($p['color']) ?>"><?= icon($p['icon'], 64) ?><span class="product-tag"><?= e($p['category']) ?></span></div>
      <div class="product-info"><div><h3><?= e($p['name']) ?></h3><p><?= e($p['description']) ?></p><p class="purpose"><b>Use:</b> <?= e($p['purpose']) ?></p></div>
        <div class="product-bottom"><strong><?= e(kes($p['unit_price'])) ?></strong><button class="add-button" type="button" data-add="<?= (int) $p['id'] ?>" aria-label="Add <?= e($p['name']) ?> to cart"><?= icon('plus', 17) ?></button></div></div>
    </article>
    <?php return (string) ob_get_clean();
}

/** One accordion topic (same markup as the original learn list). */
function render_topic(array $t, bool $open = false, bool $full = true): string
{
    $tone = $t['is_hazard'] ? 'yellow-icon' : ($t['category'] === 'Water care' ? 'blue-icon' : 'green-icon');
    ob_start(); ?>
    <details<?= $open ? ' open' : '' ?> data-category="<?= e($t['category']) ?>">
      <summary><span class="summary-icon <?= $tone ?>"><?= icon($t['icon'], 18) ?></span><span><strong><?= e($t['title']) ?></strong><small><?= e($t['summary']) ?></small></span><?= icon('chevron-down', 18) ?></summary>
      <?php if ($full): ?>
        <ul class="tip-list<?= $t['is_hazard'] ? ' tip-hazard' : '' ?>"><?php foreach (topic_tips($t) as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
      <?php else: $tips = topic_tips($t); ?>
        <p><?= e($tips[0] ?? '') ?> <?= isset($tips[1]) ? e($tips[1]) : '' ?></p>
      <?php endif; ?>
    </details>
    <?php return (string) ob_get_clean();
}
