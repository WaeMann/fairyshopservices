<?php
require __DIR__ . '/app/lib.php';
$C = catalog(); // service options, print sizes and materials as the shop has set them
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (inp($_POST, 'website') !== '') redirect('index.php'); // honeypot
    $svc = inp($_POST, 'service');
    $c = $C[$svc] ?? null;
    $name = clean($_POST['name'] ?? '', 80);
    $email = clean($_POST['email'] ?? '', 120);
    $phone = clean($_POST['phone'] ?? '', 20);
    $opt = clean($_POST["option_$svc"] ?? '', 60);
    if (!rate_limit('request', 10, 3600)) { log_event('request_blocked', 'rate limit'); http_response_code(429); $errors[] = 'Too many requests from your connection. Please try again later or message the shop on Facebook.'; }
    $design = clean($_POST['design'] ?? '', 120);
    $qtyRaw = trim(inp($_POST, 'quantity'));
    $qty = $qtyRaw === '' ? (form_required('quantity') ? false : 1) : filter_var($qtyRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
    $notes = clean($_POST['notes'] ?? '', 1000);
    $date = inp($_POST, 'date');
    $time = inp($_POST, 'time');
    if (!$c) $errors[] = 'Choose Wig Styling or Printing Services.';
    if (mb_strlen($name) < 2 || preg_match('/[<>]/', $name)) $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $errors[] = 'Enter a valid contact number (digits, spaces, + - ( ) only).';
    if ($c && !in_array($opt, $c['options'], true)) $errors[] = 'Choose a service option.';
    if ($design === '' && form_required('design')) $errors[] = 'Describe the style or design you want.';
    if ($notes === '' && form_required('notes')) $errors[] = 'Add a few notes about your request.';
    if ($qty === false) $errors[] = 'Quantity must be a whole number from 1 to 1000.';
    $size = $material = '';
    if ($svc === 'wig') {
        $size = clean($_POST['wig_size'] ?? '', 60);
        $material = clean($_POST['wig_material'] ?? '', 60);
        if ($size === '' && form_required('wig_size')) $errors[] = 'Enter the wig length or cap size.';
        if ($material === '' && form_required('wig_material')) $errors[] = 'Enter the hair type or color.';
    } elseif ($svc === 'print') {
        $size = inp($_POST, 'print_size');
        $material = inp($_POST, 'print_material');
        if (!($size === '' && !form_required('print_size')) && !in_array($size, $C['print']['sizes'], true)) $errors[] = 'Choose a print size.';
        if (!($material === '' && !form_required('print_material')) && !in_array($material, $C['print']['materials'], true)) $errors[] = 'Choose a print material.';
    }
    if ($date !== '' || form_required('date')) {
        $dt = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) $errors[] = 'Choose a preferred date.';
        elseif ($date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+1 year'))) $errors[] = 'The preferred date must be today or later, within one year.';
    }
    if ($time !== '' || form_required('time')) {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $errors[] = 'Choose a preferred time.';
    }

    $ext = null; $tmp = null; $orig = '';
    $f = $_FILES['ref'] ?? null;
    if ($f && is_array($f['error'] ?? null)) { $errors[] = 'Upload one reference file only.'; }
    elseif ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) $errors[] = 'The reference file could not be uploaded. Try a smaller file.';
        elseif ($f['size'] > MAX_UPLOAD) $errors[] = 'The reference file must be 5 MB or smaller.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $ext = FILE_TYPES[$mime] ?? null;
            $why = $ext ? check_upload($f['tmp_name'], $ext) : 'Upload a JPG, PNG, WEBP, GIF, or PDF file.';
            if ($why !== '') { $errors[] = $why; $ext = null; }
            else { $tmp = $f['tmp_name']; $orig = mb_substr(preg_replace('/[^\w.\- ]/u', '_', basename((string)$f['name'])) ?? 'file', 0, 80); }
        }
    }
    if (!$tmp && !$errors && form_required('ref')) $errors[] = 'Upload a reference image or file.';
    if (!$errors) {
        $stored = '';
        if ($tmp) {
            is_dir(UP_DIR) || mkdir(UP_DIR, 0750, true);
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!move_uploaded_file($tmp, UP_DIR . '/' . $stored)) { $errors[] = 'The reference file could not be saved. Please try again.'; $stored = ''; }
            else @chmod(UP_DIR . '/' . $stored, 0640);
        }
    }
    if (!$errors) {
        try { $id = add_request(['service' => $c['name'], 'service_key' => $svc, 'option' => $opt, 'name' => $name, 'email' => strtolower($email), 'phone' => $phone,
            'design' => $design, 'size' => $size, 'quantity' => $qty, 'material' => $material, 'notes' => $notes,
            'date' => $date, 'time' => $time, 'file' => $stored, 'file_name' => $orig, 'owner' => is_customer() ? me()['id'] : '']);
        } catch (Throwable $t) { if ($stored) @unlink(UP_DIR . '/' . $stored); throw $t; } // no orphaned files if saving fails
        log_event('request_created', $id . ($stored ? ' with file' : ''));
        session_regenerate_id(true);
        $_SESSION['last_id'] = $id;
        redirect('confirm.php');
    }
}
$cur = inp($_POST, 'service') ?: inp($_GET, 'service');
if (!isset($C[$cur])) $cur = '';
$pre = ['name' => is_customer() ? me()['display'] : '', 'email' => is_customer() ? me()['email'] : '', 'phone' => is_customer() ? me()['phone'] : ''];
$v = fn(string $k) => e($_SERVER['REQUEST_METHOD'] === 'POST' ? inp($_POST, $k) : ($pre[$k] ?? ''));
$rq = fn(string $k): string => form_required($k) ? ' data-req' : '';                      // client-side: mark the field as required
$op = fn(string $k): string => form_required($k) ? '' : ' <small>(optional)</small>';      // label hint for optional fields
head('Request a service', $cur ? "t-$cur" : '');
?>
<section class="wrap narrow"><h1>Request a service</h1>
<ol class="progress" aria-label="Request steps"><li class="on">Service</li><li>Details</li><li>Schedule</li></ol>
<p>The shop reviews every request, then confirms the final price, availability, and schedule.</p>
<?php if ($errors): ?><div class="errors" role="alert"><b>Fix these before submitting:</b><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form id="reqForm" method="post" enctype="multipart/form-data" data-service="<?= e($cur) ?>" novalidate>
  <?= csrf_field() ?>
  <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <fieldset><legend>Service</legend>
    <div class="choice">
    <?php foreach ($C as $k => $s): ?>
      <label class="pick <?= $k ?>"><input type="radio" name="service" value="<?= $k ?>" <?= $cur === $k ? 'checked' : '' ?> required><span><?= e($s['name']) ?></span></label>
    <?php endforeach; ?>
    </div>
    <div data-for="wig"><label>Service option
      <select name="option_wig" data-req><option value="">Choose one</option><?php foreach ($C['wig']['options'] as $o): ?><option <?= ($_POST['option_wig'] ?? '') === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label></div>
    <div data-for="print"><label>Service option
      <select name="option_print" data-req><option value="">Choose one</option><?php foreach ($C['print']['options'] as $o): ?><option <?= ($_POST['option_print'] ?? '') === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label></div>
  </fieldset>
  <div id="detailsBox" <?= $cur ? '' : 'hidden' ?>>
  <fieldset><legend>Your details</legend>
    <label>Full name<input name="name" value="<?= $v('name') ?>" maxlength="80" autocomplete="name" data-req></label>
    <label>Email<input type="email" name="email" value="<?= $v('email') ?>" maxlength="120" autocomplete="email" data-req></label>
    <label>Contact number<input type="tel" name="phone" value="<?= $v('phone') ?>" maxlength="20" autocomplete="tel" data-req></label>
  </fieldset>
  <fieldset><legend>Customization</legend>
    <label><span data-for-label="wig">Preferred wig style</span><span data-for-label="print">What to print</span>
      <input name="design" value="<?= $v('design') ?>" maxlength="120"<?= $rq('design') ?>></label>
    <div data-for="wig">
      <label>Wig length or cap size<?= $op('wig_size') ?><input name="wig_size" value="<?= $v('wig_size') ?>" maxlength="60"<?= $rq('wig_size') ?>></label>
      <label>Hair type or color<?= $op('wig_material') ?><input name="wig_material" value="<?= $v('wig_material') ?>" maxlength="60"<?= $rq('wig_material') ?>></label>
    </div>
    <div data-for="print">
      <label>Size<?= $op('print_size') ?><select name="print_size"<?= $rq('print_size') ?>><option value="">Choose one</option><?php foreach ($C['print']['sizes'] as $o): ?><option <?= ($_POST['print_size'] ?? '') === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
      <label>Material<?= $op('print_material') ?><select name="print_material"<?= $rq('print_material') ?>><option value="">Choose one</option><?php foreach ($C['print']['materials'] as $o): ?><option <?= ($_POST['print_material'] ?? '') === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></label>
    </div>
    <label>Quantity<?= $op('quantity') ?><input type="number" name="quantity" min="1" max="1000" value="<?= $v('quantity') ?: '1' ?>"<?= $rq('quantity') ?>></label>
    <label>Additional notes<?= $op('notes') ?><textarea name="notes" rows="4" maxlength="1000" data-count<?= $rq('notes') ?>><?= $v('notes') ?></textarea></label>
  </fieldset>
  <fieldset><legend>Reference image or file</legend>
    <label>JPG, PNG, WEBP, GIF, or PDF, up to 5 MB<?= $op('ref') ?><span class="drop" id="drop"><input type="file" id="ref" name="ref" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" data-label="Reference file"<?= $rq('ref') ?>><span class="drop-hint" id="dropHint">Drag a file here or click to browse</span></span></label>
    <p id="fileMsg" class="msg" role="alert"></p><div class="prev-row"><img id="preview" alt="Preview of your reference image" hidden><button type="button" class="btn ghost small-btn" id="fileClear" hidden>Remove file</button></div>
  </fieldset>
  <fieldset><legend>Preferred schedule or pickup</legend>
    <label>Date<?= $op('date') ?><input type="date" id="date" name="date" value="<?= $v('date') ?>"<?= $rq('date') ?>></label>
    <label>Time<?= $op('time') ?><input type="time" name="time" value="<?= $v('time') ?>"<?= $rq('time') ?>></label>
  </fieldset>
  <p class="hint">We collect only what is needed to process this request. Your details are seen by Fairy Shop staff only and are never sold or shared. <a href="privacy.php" target="_blank" rel="noopener">Privacy notice</a>.</p>
  <p id="formMsg" class="msg" role="alert"></p>
  <div class="actions"><a class="btn ghost" href="index.php">Cancel</a><button class="btn" id="submitBtn" type="submit">Submit request</button></div>
  </div>
</form></section>
<?php foot();
