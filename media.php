<?php
// Serves gallery photos uploaded by the admin. They are kept in the private data/gallery folder,
// so this is the only way to reach them, and only files that are real gallery images (random 32-hex name + image extension).
define('NO_SESSION', true);
require __DIR__ . '/app/lib.php';
$f = inp($_GET, 'f');
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
$path = GALLERY_DIR . '/' . $f;
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/', $f) || !is_file($path)) { http_response_code(404); exit('Not found.'); }
$ext = pathinfo($f, PATHINFO_EXTENSION);
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: public, max-age=2592000, immutable'); // the file name is random and never reused, so it can be cached for long
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-origin');
readfile($path);
