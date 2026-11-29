<?php
require __DIR__ . '/app/lib.php';
require_login();
$r = find_request(inp($_GET, 'id'));
$allowed = $r && (can('files') || (is_customer() && ($r['owner'] ?? '') !== '' && hash_equals((string)$r['owner'], (string)me()['id'])));
if ($r && !$allowed) { log_event('access_denied', 'files via file.php'); http_response_code(403); exit('You do not have permission to do that.'); }
$proof = inp($_GET, 'k') === 'proof'; // k=proof opens the payment screenshot instead of the reference file
$f = $r[$proof ? 'pay_proof' : 'file'] ?? '';
$path = UP_DIR . '/' . $f;
if (!$r || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif|pdf)$/', $f) || !is_file($path)) { http_response_code(404); exit('File not found.'); }
$ext = pathinfo($f, PATHINFO_EXTENSION);
$t = array_flip(FILE_TYPES)[$ext];
log_event($proof ? 'proof_opened' : 'file_opened', $r['id']);
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: ' . $t);
header('Content-Length: ' . filesize($path));
// Images show in the browser; PDFs download so no embedded script can run on this site.
header('Content-Disposition: ' . ($ext === 'pdf' ? 'attachment' : 'inline') . '; filename="' . $r['id'] . ($proof ? '-payment' : '') . '.' . $ext . '"');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cache-Control: private, no-store');
readfile($path);
