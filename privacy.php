<?php
require __DIR__ . '/app/lib.php';
head('Privacy');
?>
<section class="wrap narrow"><h1>Privacy</h1>
<p>Fairy Shop collects only what it needs to process the service you request.</p>
<h2>What we collect</h2>
<p>Your name, email, contact number, the service details you enter (style or design, size, quantity, material, notes, preferred schedule), and an optional reference image or PDF you choose to upload. We do not ask for passwords or addresses. After the shop confirms your request you pay with GCash outside this site; we then keep the GCash reference number (and an optional screenshot of your GCash receipt) you send us, the amount, and the receipt number, so the shop can confirm your payment. We never see your GCash account or PIN.</p>
<h2>Accounts</h2>
<p>Accounts are optional. If you create one we keep your name, email, an optional contact number, a password hash (never the password itself), your login times, and, if you turn it on, a 2-step verification key. Your account lets you see and cancel your own requests. You can ask the shop to delete your account at any time.</p>
<h2>Why and who sees it</h2>
<p>Only to review, price, schedule, and complete your request, to email you the payment QR code and your receipt, and to let you track it. Only signed-in Fairy Shop staff can open requests and reference files, and each staff account has only the access its role needs. Customers can open only their own requests and files. We do not sell or share your details.</p>
<h2>How it is protected</h2>
<p>Connections use HTTPS. Requests are checked on the server, files are checked before they are accepted and are stored where the public cannot reach them, staff access is logged, and the data is backed up. Our activity log records times, IP addresses, and request IDs, not your personal details.</p>
<h2>Cookies and third parties</h2>
<p>We use one session cookie for security (to protect forms and keep you signed in). No advertising or tracking cookies. Page fonts load from Google Fonts, so your browser contacts Google when you view the site. Where the site shows a map of the shop, the map pictures load from OpenStreetMap, so your browser contacts OpenStreetMap when you view that page (the map code itself is hosted on this site). The Facebook links open Facebook, which has its own privacy rules.</p>
<h2>Your choices</h2>
<p>To correct or remove your request and any uploaded file, message Fairy Shop on Facebook using the links in the footer and include your request ID.</p>
<?php if (shop_address() !== ''): ?><h2>Where to find us</h2>
<p>Fairy Shop is at <?= e(shop_address()) ?>.</p><?php endif; ?></section>
<?php foot();
