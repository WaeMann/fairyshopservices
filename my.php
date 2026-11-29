<?php
require __DIR__ . '/app/lib.php';
require_perm('own'); // customers only; staff use the dashboard
no_cache();
$uid = me()['id'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = inp($_POST, 'do');
    $id = strtoupper(inp($_POST, 'id'));
    if ($do === 'pay') {
        $f = preg_match('/^FS-\d{5}$/', $id) ? find_request($id) : null;
        if (!$f || ($f['owner'] ?? '') !== $uid) { $_SESSION['flash'] = 'That request was not found on your account.'; redirect('my.php'); }
        [$ok, $msg] = customer_pay_post($f);
        if ($ok) { $_SESSION['flash'] = $msg; redirect('my.php?view=' . urlencode($id)); }
        $errors[] = $msg;
        $_GET['view'] = $id;
    } elseif ($do === 'cancel') {
        $ok = preg_match('/^FS-\d{5}$/', $id) && cancel_own_request($id, $uid);
        log_event($ok ? 'request_cancelled_by_customer' : 'cancel_failed', $id);
        $_SESSION['flash'] = $ok ? "Request $id was cancelled." : 'That request cannot be cancelled. Only your own pending requests can be.';
        redirect('my.php' . ($ok ? '?view=' . urlencode($id) : ''));
    } elseif ($do === 'link') {
        $em = strtolower(clean($_POST['email'] ?? '', 120));
        if (!rate_limit('claim', 10, 3600, 'u:' . $uid)) { http_response_code(429); $errors[] = 'Too many tries. Please wait a while.'; }
        else {
            $f = preg_match('/^FS-\d{5}$/', $id) ? find_request($id) : null;
            // Same proof as the Track page (ID + the email used), and only for requests nobody owns yet.
            if ($f && ($f['owner'] ?? '') === '' && hash_equals((string)$f['email'], $em) && claim_request($id, $uid)) {
                log_event('request_linked', $id);
                $_SESSION['flash'] = "Request $id was added to your account.";
                redirect('my.php?view=' . urlencode($id));
            }
            log_event('link_failed');
            usleep(500000);
            $errors[] = 'No unlinked request matches that ID and email.';
        }
    }
}
$mine = array_reverse(requests_of($uid));
$view = null;
if (isset($_GET['view'])) {
    $f = find_request(strtoupper(inp($_GET, 'view')));
    if ($f && ($f['owner'] ?? '') === $uid) $view = $f; else $errors[] = 'That request was not found on your account.';
}
$badge = fn(string $s) => '<span class="badge s-' . strtolower(e($s)) . '">' . e($s) . '</span>';
head('My requests');
?>
<section class="wrap"><h1>My requests</h1>
<p class="stats">Signed in as <b><?= e(me()['display']) ?></b></p>
<?php if ($errors): ?><div class="errors" role="alert"><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($view):
  $stages = ['Submitted', 'Reviewed', 'Approved', 'Completed'];
  $pos = ['Pending' => 0, 'Reviewed' => 1, 'Approved' => 2, 'Completed' => 3][$view['status']] ?? -1; ?>
<article class="detail t-<?= e($view['service_key'] ?? '') ?>"><h2><?= e($view['id']) ?>: <?= e($view['service']) ?> <?= $badge($view['status']) ?></h2>
<?php if ($pos < 0): ?><p class="msg">This request was cancelled.</p>
<?php else: ?><ol class="track"><?php foreach ($stages as $i => $s): ?><li class="<?= $i <= $pos ? 'done' : '' ?>"><?= $s ?></li><?php endforeach; ?></ol><?php endif; ?>
<dl class="facts"><?php foreach (['option' => 'Option', 'design' => 'Style / design', 'size' => 'Size', 'quantity' => 'Quantity', 'material' => 'Material', 'notes' => 'Notes', 'date' => 'Preferred date', 'time' => 'Preferred time', 'created' => 'Submitted'] as $k => $l): ?>
<dt><?= $l ?></dt><dd><?= e($view[$k] ?? '') ?: '-' ?></dd><?php endforeach; ?>
<dt>Reference</dt><dd><?= !empty($view['file']) ? '<a href="file.php?id=' . e(urlencode($view['id'])) . '" target="_blank" rel="noopener">' . e($view['file_name']) . '</a>' : '-' ?></dd></dl>
<?= customer_pay_panel($view, csrf_field() . '<input type="hidden" name="id" value="' . e($view['id']) . '">') ?>
<?php if (pay_state($view) === PAY_PAID): ?><p><a href="receipt.php?id=<?= e(urlencode($view['id'])) ?>" target="_blank" rel="noopener">Open printable receipt (<?= e($view['receipt_no'] ?? '') ?>)</a></p><?php endif; ?>
<div class="actions">
<?php if ($view['status'] === 'Pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><input type="hidden" name="id" value="<?= e($view['id']) ?>"><button class="btn ghost" type="submit">Cancel this request</button></form><?php endif; ?>
<a class="btn ghost" href="my.php">Back to list</a></div></article>
<?php endif; ?>
<div class="inline"><a class="btn" href="request.php">New request</a></div>
<div class="scroll"><table><thead><tr><th>ID</th><th>Service</th><th>Preferred date</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
<?php foreach ($mine as $r): ?><tr><td><?= e($r['id']) ?></td><td><?= e($r['service']) ?> <small>(<?= e($r['option']) ?>)</small></td><td><?= e($r['date']) ?></td><td><?= $badge($r['status']) ?></td><td><?= pay_state($r) !== '' ? pay_badge($r) : '<small>-</small>' ?></td><td><a href="my.php?view=<?= e(urlencode($r['id'])) ?>">View</a></td></tr>
<?php endforeach; if (!$mine): ?><tr><td colspan="6">No requests on this account yet. <a href="request.php">Make your first request</a>.</td></tr><?php endif; ?></tbody></table></div>
<h2>Add an earlier request</h2>
<p class="small">Made a request before creating your account? Enter its ID and the email you used to add it here.</p>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="link">
  <label>Request ID<input name="id" placeholder="FS-00001" maxlength="12" required></label>
  <label>Email used<input type="email" name="email" maxlength="120" required></label>
  <button class="btn ghost" type="submit">Add to my account</button></form>
</section>
<?php foot();
