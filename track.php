<?php
require __DIR__ . '/app/lib.php';
no_cache();
$r = null; $err = ''; $payMsg = ''; $payOk = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = strtoupper(clean($_POST['id'] ?? '', 12));
    $em = strtolower(clean($_POST['email'] ?? '', 120));
    if (!rate_limit('track', 12, 900)) { log_event('track_blocked', 'rate limit'); http_response_code(429); $err = 'Too many lookups. Please wait a few minutes and try again.'; }
    else {
        $f = preg_match('/^FS-\d{5}$/', $id) ? find_request($id) : null;
        if ($f && hash_equals((string)$f['email'], $em)) {
            $r = $f;
            if (inp($_POST, 'do') === 'pay') { // "I have paid": same proof of ownership as looking it up (ID + email)
                [$payOk, $payMsg] = customer_pay_post($r);
                $r = find_request($id) ?? $r;
            }
        }
        else { $err = 'No request matches that ID and email. Check both and try again.'; log_event('track_miss'); usleep(500000); }
    }
}
head('Track a request', $r ? 't-' . $r['service_key'] : '');
?>
<section class="wrap narrow"><h1>Track your request</h1>
<p class="lead">Enter the request ID from your confirmation page and the email you used.</p>
<form method="post"><?= csrf_field() ?>
  <label>Request ID<input name="id" placeholder="FS-00001" value="<?= e(inp($_POST, 'id') ?: strtoupper(preg_match('/^FS-\d{5}$/i', inp($_GET, 'id')) ? inp($_GET, 'id') : '')) ?>" required maxlength="12"></label>
  <label>Email used in the request<input type="email" name="email" value="<?= e(inp($_POST, 'email')) ?>" required maxlength="120"></label>
  <?php if ($err): ?><p class="msg" role="alert"><?= e($err) ?></p><?php endif; ?>
  <button class="btn" type="submit">Check status</button>
</form>
<?php if ($r):
  $stages = ['Submitted', 'Reviewed', 'Approved', 'Completed'];
  $pos = ['Pending' => 0, 'Reviewed' => 1, 'Approved' => 2, 'Completed' => 3][$r['status']] ?? -1; ?>
  <h2><?= e($r['id']) ?>: <?= e($r['service']) ?></h2>
  <p>Status: <b><?= e($r['status']) ?></b> &middot; Submitted <?= e($r['created']) ?></p>
  <?php if ($pos < 0): ?><p class="msg">This request was cancelled. Contact the shop if this is unexpected.</p>
  <?php else: ?><ol class="track"><?php foreach ($stages as $i => $s): ?><li class="<?= $i <= $pos ? 'done' : '' ?>"><?= $s ?></li><?php endforeach; ?></ol><?php endif; ?>
  <dl class="facts"><dt>Option</dt><dd><?= e($r['option']) ?></dd><dt>Design</dt><dd><?= e($r['design'] ?? '') ?: '-' ?></dd><dt>Quantity</dt><dd><?= e($r['quantity']) ?></dd>
  <dt>Preferred schedule</dt><dd><?= e(sched_text($r)) ?></dd></dl>
  <?php if ($payMsg !== ''): ?><p class="<?= $payOk ? 'flash notice' : 'msg' ?>" role="alert"><?= e($payMsg) ?></p><?php endif; ?>
  <?= customer_pay_panel($r, csrf_field() . '<input type="hidden" name="id" value="' . e($r['id']) . '"><input type="hidden" name="email" value="' . e($r['email']) . '">') ?>
  <?php if (pay_state($r) === PAY_PAID) echo receipt_panel($r); ?>
<?php endif; ?></section>
<?php foot();
