<?php
define('BASE_HREF', '/');
require __DIR__ . '/app/lib.php';
http_response_code(404);
head('Page not found');
?>
<section class="wrap narrow center"><p class="big404" aria-hidden="true">404</p><h1>We could not find that page</h1>
<p>The link may be old or mistyped. Here are some places to go instead.</p>
<div class="actions"><a class="btn" href="index.php">Back to home</a><a class="btn ghost" href="services.php">See services</a><a class="btn ghost" href="track.php">Track a request</a></div></section>
<?php foot();
