<?php
require __DIR__ . '/app/lib.php';
if (map_enabled()) use_map();
head('Wig styling and printing', '', 'Fairy Shop is a small creative studio for wig styling, coloring, cutting, and custom printing. Request online and track your order.');
$content = content_get();
$tiles = [];
foreach ($content['gallery'] as $g) $tiles[] = ['src' => gallery_src($g), 'cat' => $g['cat'], 'cap' => $g['cap'] !== '' ? $g['cap'] : 'Featured work'];
$cats = array_values(array_unique(array_column($tiles, 'cat')));
$faq = $content['faqs'];
$cat = catalog();
$addr = shop_address();
?>
<section class="hero">
  <a class="door split" href="request.php" aria-label="Request wig styling or printing">
    <span class="split-bg" aria-hidden="true"></span>
    <span class="orbs" aria-hidden="true"></span>
    <div class="split-grid">
      <div class="svc wig">
        <span class="eyebrow">Service 01</span>
        <h1>Wig styling</h1>
        <p>Bring a reference photo. We style, color, cut, and revive wigs to match it.</p>
      </div>
      <div class="svc print">
        <span class="eyebrow">Service 02</span>
        <h2>Printing</h2>
        <p>Photos, stickers, documents, and custom designs on the paper you choose.</p>
      </div>
    </div>
    <span class="btn">Request wig styling or printing</span>
  </a>
</section>
<section class="trust" aria-label="Why request online">
  <ul>
    <li><b>Pay only after confirmation</b><span>GCash QR sent by email</span></li>
    <li><b>Track every step</b><span>Use your request ID and email</span></li>
    <li><b>Reference uploads</b><span>JPG, PNG, WEBP, GIF, or PDF</span></li>
    <li><b>Private by design</b><span>Only staff can see your details</span></li>
  </ul>
</section>
<section class="wrap reveal">
  <h2>How a request works</h2>
  <ol class="steps">
    <li><b>Choose a service.</b> Wig styling or printing.</li>
    <li><b>Describe it.</b> Style, size, quantity, material, and your preferred date.</li>
    <li><b>Add a reference.</b> Upload a photo or design file if you have one.</li>
    <li><b>Get it confirmed.</b> The shop reviews your request and confirms the final price and schedule.</li>
    <li><b>Pay with GCash.</b> Only then we email you a GCash QR code. Pay, send your reference number, and get a receipt by email.</li>
    <li><b>Track it.</b> Use your request ID and email to see every step.</li>
  </ol>
</section>
<section class="wrap reveal" id="gallery">
  <div class="sec-head">
    <h2>Featured works</h2>
    <?php if (count($cats) > 1): ?>
    <div class="chips" role="group" aria-label="Filter featured works">
      <button type="button" class="chip" data-filter="all" aria-pressed="true">All</button>
      <?php foreach (GALLERY_CATS as $ck => $cl): if (in_array($ck, $cats, true)): ?>
      <button type="button" class="chip" data-filter="<?= e($ck) ?>" aria-pressed="false"><?= e($cl) ?></button>
      <?php endif; endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="gallery" id="galleryGrid">
  <?php if ($tiles): foreach ($tiles as $t): ?>
    <button type="button" class="tile" data-cat="<?= e($t['cat']) ?>" data-src="<?= e($t['src']) ?>" data-cap="<?= e($t['cap']) ?>" aria-label="View larger: <?= e($t['cap']) ?>">
      <img src="<?= e($t['src']) ?>" alt="<?= e($t['cap']) ?>" loading="lazy" decoding="async">
      <span class="cap"><?= e($t['cap']) ?></span>
    </button>
  <?php endforeach; else: for ($i = 0; $i < 6; $i++): ?>
    <div class="ph <?= $i % 2 ? 'print' : 'wig' ?>">Featured work photo</div>
  <?php endfor; endif; ?>
  </div>
</section>
<section class="band reveal">
  <div><h2>Ready when you are</h2><p>Tell us what you have in mind. It only takes a couple of minutes.</p></div>
  <div class="actions"><a class="btn" href="request.php?service=wig">Wig styling</a><a class="btn ghost" href="request.php?service=print">Printing</a></div>
</section>
<?php if ($faq): ?>
<section class="wrap narrow reveal" id="faq">
  <h2>Questions, answered</h2>
  <?php foreach ($faq as $q): ?>
  <details class="faq"><summary><?= e($q['q']) ?></summary><p><?= nl2br(e($q['a'])) ?></p></details>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<section class="wrap about reveal" id="about">
  <h2>About Fairy Shop</h2>
  <p>Fairy Shop is a small creative studio offering wig styling and printing. This portal keeps your service details, reference files, and schedule in one place, so you do not have to repeat them across messages.</p>
  <?php if ($addr !== ''): ?><p class="addr"><b>Visit us:</b> <?= e($addr) ?> &middot; <a href="<?= e(map_link($addr)) ?>" target="_blank" rel="noopener noreferrer">View on map</a></p>
  <?= shop_map_html() ?><?php endif; ?>
  <p><a href="<?= e($cat['wig']['fb']) ?>" target="_blank" rel="noopener noreferrer">Fairy Shop Wigs on Facebook</a> &nbsp; <a href="<?= e($cat['print']['fb']) ?>" target="_blank" rel="noopener noreferrer">Fairy Shop Printing on Facebook</a></p>
</section>
<?php foot();
