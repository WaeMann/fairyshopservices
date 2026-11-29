<?php
require __DIR__ . '/app/lib.php';
if (is_logged_in()) redirect(home_for_role());
no_cache();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (inp($_POST, 'website') !== '') redirect('index.php'); // honeypot: real people never fill this in
    $name = clean($_POST['name'] ?? '', 80);
    $email = strtolower(clean($_POST['email'] ?? '', 120));
    $pw = inp($_POST, 'pass');
    $pw2 = inp($_POST, 'pass2');
    if (mb_strlen($name) < 2 || preg_match('/[<>]/', $name)) $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!hash_equals($pw, $pw2)) $errors[] = 'The two passwords do not match.';
    elseif (($why = pw_problem($pw, 'customer', [$email, $name])) !== '') $errors[] = $why;
    if (inp($_POST, 'agree') !== '1') $errors[] = 'Please confirm you have read the privacy notice.';
    // Per visitor and overall daily caps keep bots from filling the account list. Only well-formed attempts count,
    // so a person fixing typos is never locked out.
    if (!$errors && (!rate_limit('register', 5, 3600) || !rate_limit('register_all', 150, 86400, 'all'))) {
        log_event('register_blocked', 'rate limit');
        http_response_code(429);
        $errors[] = 'Too many sign-ups from your connection. Please try again later, or make a request without an account.';
    }
    if (!$errors) {
        $r = customer_register($name, $email, $pw);
        if ($r['ok']) {
            login_complete($r['user']);
            user_login_ok($r['user']['id'], null);
            log_event('register_ok', 'customer account created');
            $_SESSION['flash'] = 'Welcome, ' . $r['user']['display'] . '! Your account is ready.';
            redirect('my.php');
        }
        log_event('register_failed', 'email already in use');
        $errors[] = $r['error'];
    }
}
head('Create an account');
$v = fn(string $k) => e(inp($_POST, $k));
?>
<section class="wrap narrow"><h1>Create an account</h1>
<p class="lead">An account is optional. It keeps all your requests in one place and lets you cancel a request while it is still pending.</p>
<?php if ($errors): ?><div class="errors" role="alert"><b>Fix these before continuing:</b><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" autocomplete="on"><?= csrf_field() ?>
  <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <label>Full name<input name="name" value="<?= $v('name') ?>" maxlength="80" autocomplete="name" required></label>
  <label>Email <small>(this is your login)</small><input type="email" name="email" value="<?= $v('email') ?>" maxlength="120" autocomplete="email" required></label>
  <label>Password <small>(at least 10 characters)</small><span class="pw"><input type="password" id="pass" name="pass" minlength="10" maxlength="72" autocomplete="new-password" required><button type="button" class="pwtoggle" data-toggle-pass="pass" aria-pressed="false">Show</button></span></label>
  <label>Repeat password<input type="password" name="pass2" minlength="10" maxlength="72" autocomplete="new-password" required></label>
  <label class="check"><input type="checkbox" name="agree" value="1" required> I have read the <a href="privacy.php" target="_blank" rel="noopener">privacy notice</a>.</label>
  <div class="actions"><button class="btn" type="submit">Create account</button><a class="btn ghost" href="login.php">I already have an account</a></div>
</form>
<p class="small">We cannot send emails yet, so there is no automatic password reset. If you forget your password, message the shop on Facebook.</p></section>
<?php foot();
