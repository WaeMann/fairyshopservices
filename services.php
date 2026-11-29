<?php
require __DIR__ . '/app/lib.php';
if (map_enabled()) use_map();
head('Services');
?>
<section class="wrap"><h1>Our services</h1>
<p class="lead">Two small studios, one simple request form. Pick a service to get started.</p>
<div class="panels">
<?php foreach (catalog() as $k => $s): ?>
  <article class="panel <?= $k ?>">
    <h2><?= e($s['name']) ?></h2>
    <ul><?php foreach ($s['options'] as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul>
    <?php if ($k === 'print'): ?><p class="small">Sizes: <?= e(implode(', ', $s['sizes'])) ?>.<br>Materials: <?= e(implode(', ', $s['materials'])) ?>.</p><?php endif; ?>
    <p class="small">Prices are confirmed by the shop after it reviews your request. You pay with GCash only after that.</p>
    <a class="btn" href="request.php?service=<?= $k ?>">Select <?= e(strtolower($s['name'])) ?></a>
    <a class="btn ghost" href="<?= e($s['fb']) ?>" target="_blank" rel="noopener noreferrer">Message on Facebook</a>
  </article>
<?php endforeach; ?>
</div>
<?php if (shop_address() !== ''): ?><p class="addr"><b>Visit us:</b> <?= e(shop_address()) ?> &middot; <a href="<?= e(map_link(shop_address())) ?>" target="_blank" rel="noopener noreferrer">View on map</a></p>
<?= shop_map_html() ?><?php endif; ?></section>
<?php foot();
