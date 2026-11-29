<?php
require __DIR__ . '/app/lib.php';
require_login();
no_cache();
$r = find_request(strtoupper(inp($_GET, 'id')));
$allowed = $r && (can('view') || (is_customer() && ($r['owner'] ?? '') !== '' && hash_equals((string)$r['owner'], (string)me()['id'])));
if ($r && !$allowed) { log_event('access_denied', 'receipt'); http_response_code(403); exit('You do not have permission to do that.'); }
if (!$r || pay_state($r) !== PAY_PAID) { http_response_code(404); exit('No receipt for that request.'); }
head('Receipt ' . $r['receipt_no'], 't-' . ($r['service_key'] ?? ''));
?>
<section class="wrap narrow"><h1>Receipt</h1>
<?= receipt_panel($r) ?>
<p class="noprint"><a class="btn ghost" href="<?= e(is_customer() ? 'my.php?view=' . urlencode($r['id']) : site_url('admin.php?view=' . urlencode($r['id']))) ?>">Back</a></p>
</section>
<?php foot();
