<?php
require __DIR__ . '/app/lib.php';
no_cache();
$r = isset($_SESSION['last_id']) ? find_request((string)$_SESSION['last_id']) : null;
if (!$r) redirect('request.php');
head('Request submitted', 't-' . $r['service_key']);
?>
<section class="wrap narrow"><h1>Request submitted</h1>
<p>Your service request was submitted successfully. Save your request ID. You will need it with your email to track the request.</p>
<dl class="facts"><dt>Request ID</dt><dd><b class="rid"><?= e($r['id']) ?></b> <button type="button" class="btn ghost small-btn" data-copy="<?= e($r['id']) ?>">Copy ID</button></dd><dt>Service</dt><dd><?= e($r['service']) ?> (<?= e($r['option']) ?>)</dd>
<dt>Preferred schedule</dt><dd><?= e(sched_text($r)) ?></dd><dt>Status</dt><dd>Pending confirmation</dd></dl>
<p>Fairy Shop will review your request and confirm the final service details and price.</p>
<div class="actions"><?php if (is_customer()): ?><a class="btn" href="my.php">View my requests</a><?php else: ?><a class="btn" href="track.php">Track my request</a><?php endif; ?><a class="btn ghost" href="index.php">Back to home</a></div></section>
<?php foot();
