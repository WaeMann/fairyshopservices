<?php
require __DIR__ . '/app/lib.php';
if (is_logged_in()) redirect(home_for_role());
no_cache();
$err = '';
if (isset($_GET['restart'])) { unset($_SESSION['pre']); redirect('login.php'); }
$pre = $_SESSION['pre'] ?? null;
if (is_array($pre) && time() - (int)($pre['at'] ?? 0) > 300) { unset($_SESSION['pre']); $pre = null; $err = 'That sign-in took too long. Please start again.'; }
if (!is_array($pre)) $pre = null;

/** Final step of every successful login. */
function finish_login(array $u, string $how): never {
    login_complete($u);
    user_login_ok($u['id'], null);
    log_event('login_ok', 'role ' . $u['role'] . ($how !== '' ? ', ' . $how : ''));
    redirect(home_for_role());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (inp($_POST, 'do') === 'code' && $pre) {
        /* ---- Step 2: authenticator code or recovery code ---- */
        $u = user_by_id((string)$pre['uid']);
        if (!$u || empty($u['active']) || !totp_on($u)) { unset($_SESSION['pre']); $pre = null; $err = 'Please log in again.'; }
        elseif (!rate_limit('totp', 5, 900, 'u:' . $u['id'])) {
            log_event('2fa_blocked', 'too many attempts');
            $err = 'Too many attempts. Please wait 15 minutes and try again.';
        } else {
            $how = user_2fa_verify($u['id'], inp($_POST, 'code'));
            if ($how !== null) {
                rate_clear('totp', 'u:' . $u['id']);
                unset($_SESSION['pre']);
                if ($how === 'recovery') {
                    $left = count(user_by_id($u['id'])['totp']['rec'] ?? []);
                    $_SESSION['flash'] = "You used a recovery code. $left left. You can make new ones on your Account page.";
                }
                finish_login(user_by_id($u['id']) ?? $u, $how === 'recovery' ? 'recovery code' : '2-step');
            }
            $_SESSION['pre']['tries'] = (int)($pre['tries'] ?? 0) + 1;
            log_event('2fa_failed');
            if ($_SESSION['pre']['tries'] >= 5) { unset($_SESSION['pre']); $pre = null; $err = 'Too many wrong codes. Please log in again.'; }
            else { $pre['tries'] = $_SESSION['pre']['tries']; $err = 'That code is not right. Check the code in your authenticator app, or use a recovery code.'; sleep(1); }
        }
    } else {
        /* ---- Step 1: username or email + password ---- */
        $login = clean($_POST['user'] ?? '', 120);
        $pw = inp($_POST, 'pass');
        // Two limits: per visitor IP, and per account name (stops distributed guessing of one account).
        if (!rate_limit('login', 8, 900) || !rate_limit('login_user', 10, 1800, 'u:' . hash('sha256', strtolower($login)))) {
            log_event('login_blocked', 'too many attempts');
            $err = 'Too many attempts. Please wait 15 minutes and try again.';
        } else {
            $acct = user_by_login($login);
            $ok = pw_check($acct, $pw); // same work whether or not the account exists
            if ($ok && empty($acct['active'])) { log_event('login_disabled', 'disabled account tried to log in'); $ok = false; }
            if ($ok) {
                rate_clear('login'); rate_clear('login_user', 'u:' . hash('sha256', strtolower($login)));
                if (pw_needs_rehash($acct['hash'])) { user_rehash($acct['id'], pw_hash($pw)); $acct = user_by_id($acct['id']) ?? $acct; }
                if (totp_on($acct)) {
                    session_regenerate_id(true);
                    $_SESSION['pre'] = ['uid' => $acct['id'], 'at' => time(), 'tries' => 0];
                    redirect('login.php');
                }
                finish_login($acct, '');
            }
            log_event('login_failed', 'username length ' . mb_strlen($login));
            $err = 'Incorrect username or password.';
            sleep(1);
        }
    }
}
head($pre ? 'Verify your sign-in' : 'Log in');
?>
<?php if ($pre): ?>
<section class="wrap narrow"><h1>Verify it's you</h1>
<p class="small">Open your authenticator app and enter the 6-digit code for Fairy Shop. Lost your phone? Enter one of your recovery codes instead.</p>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="code">
  <label>Code<input name="code" inputmode="text" autocomplete="one-time-code" maxlength="20" required autofocus></label>
  <?php if ($err): ?><p class="msg" role="alert"><?= e($err) ?></p><?php endif; ?>
  <div class="actions"><button class="btn" type="submit">Verify</button><a class="btn ghost" href="login.php?restart=1">Start over</a></div>
</form></section>
<?php else: ?>
<section class="wrap narrow"><h1>Log in</h1>
<p class="small">Customers can log in to see and cancel their requests. Staff log in here too. No account is needed to <a href="request.php">make a request</a> or to <a href="track.php">track one</a>.</p>
<form method="post" autocomplete="on"><?= csrf_field() ?>
  <label>Username or email<input name="user" autocomplete="username" maxlength="120" required></label>
  <label>Password<span class="pw"><input type="password" id="pass" name="pass" autocomplete="current-password" maxlength="200" required><button type="button" class="pwtoggle" data-toggle-pass="pass" aria-pressed="false">Show</button></span></label>
  <?php if ($err): ?><p class="msg" role="alert"><?= e($err) ?></p><?php endif; ?>
  <div class="actions"><button class="btn" type="submit">Log in</button><a class="btn ghost" href="register.php">Create an account</a></div>
</form>
<p class="small">Forgot your password? Message Fairy Shop on Facebook (links in the footer) and a staff member will give you a temporary one.</p></section>
<?php endif; ?>
<?php foot();
