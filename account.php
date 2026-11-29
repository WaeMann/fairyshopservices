<?php
require __DIR__ . '/app/lib.php';
require_login();
no_cache();
$u = me();
$uid = $u['id'];
$force = inp($_GET, 'force');
$errors = [];
$setup = $_SESSION['totp_setup'] ?? null;
if (is_array($setup) && time() - (int)($setup['at'] ?? 0) > 900) { unset($_SESSION['totp_setup']); $setup = null; }
if (!is_array($setup)) $setup = null;
$mustPw = !empty($u['must_change']);

/** Current password gate for sensitive changes, with its own limit. Returns an error text or ''. */
function reauth(array $u): string {
    if (!rate_limit('pwcheck', 8, 900, 'u:' . $u['id'])) { log_event('reauth_blocked', 'too many password checks'); return 'Too many attempts. Please wait 15 minutes.'; }
    if (!pw_check($u, inp($_POST, 'current'))) { log_event('reauth_failed'); sleep(1); return 'Your current password is not right.'; }
    return '';
}
function resync_session(string $uid): void { $nv = user_bump_sv($uid); if ($nv !== null) $_SESSION['sv'] = $nv; } // sign out every other device, keep this one

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = inp($_POST, 'do');
    if ($do === 'profile') {
        $name = clean($_POST['name'] ?? '', 80);
        $phone = clean($_POST['phone'] ?? '', 20);
        if (mb_strlen($name) < 2 || preg_match('/[<>]/', $name)) $errors[] = 'Enter a name of at least 2 characters.';
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $errors[] = 'Enter a valid contact number (digits, spaces, + - ( ) only), or leave it empty.';
        $email = null;
        if (!is_customer()) {
            $email = strtolower(clean($_POST['email'] ?? '', 120));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'That email is not valid.';
        }
        if (!$errors && ($why = user_set_profile($uid, $name, $phone, $email)) !== '') $errors[] = $why;
        if (!$errors) { log_event('profile_updated'); $_SESSION['flash'] = 'Profile saved.'; redirect('account.php'); }
    } elseif ($do === 'password') {
        $new = inp($_POST, 'new'); $new2 = inp($_POST, 'new2');
        if (($why = reauth($u)) !== '') $errors[] = $why;
        elseif (!hash_equals($new, $new2)) $errors[] = 'The two new passwords do not match.';
        elseif (hash_equals(inp($_POST, 'current'), $new)) $errors[] = 'Choose a password different from your current one.';
        elseif (($why = pw_problem($new, $u['role'], [$u['username'], $u['email'], $u['display']])) !== '') $errors[] = $why;
        else {
            $sv = user_set_password($uid, pw_hash($new));
            if ($sv !== null) {
                session_regenerate_id(true);
                $_SESSION['sv'] = $sv; // this device stays signed in; all others are signed out
                log_event('password_changed');
                $_SESSION['flash'] = 'Password changed. Other devices were signed out.';
                redirect(is_customer() ? 'my.php' : 'admin.php');
            }
            $errors[] = 'Could not change the password. Please try again.';
        }
    } elseif ($do === 'signout_others') {
        if (($why = reauth($u)) !== '') $errors[] = $why;
        else { resync_session($uid); log_event('signed_out_other_devices'); $_SESSION['flash'] = 'All other devices were signed out.'; redirect('account.php'); }
    } elseif ($do === '2fa_start') {
        if (totp_on($u)) $errors[] = '2-step verification is already on.';
        elseif (($why = reauth($u)) !== '') $errors[] = $why;
        else { $_SESSION['totp_setup'] = ['secret' => totp_new_secret(), 'at' => time()]; redirect('account.php#twofa'); }
    } elseif ($do === '2fa_cancel') {
        unset($_SESSION['totp_setup']); redirect('account.php#twofa');
    } elseif ($do === '2fa_confirm' && $setup) {
        if (!rate_limit('totp_setup', 8, 900, 'u:' . $uid)) $errors[] = 'Too many attempts. Please wait 15 minutes.';
        else {
            $step = totp_match($setup['secret'], inp($_POST, 'code'), 0);
            if ($step === null) $errors[] = 'That code did not match. Check the time on your phone and try the newest code.';
            else {
                [$codes, $hashes] = recovery_make($uid);
                if (user_totp_enable($uid, $setup['secret'], $step, $hashes)) {
                    unset($_SESSION['totp_setup']);
                    resync_session($uid);
                    $_SESSION['codes_once'] = $codes;
                    log_event('2fa_enabled');
                    redirect('account.php#twofa');
                }
                $errors[] = 'Could not turn on 2-step verification. Please try again.';
            }
        }
    } elseif ($do === '2fa_disable') {
        if (!totp_on($u)) $errors[] = '2-step verification is not on.';
        elseif (require_2fa_staff() && is_staff()) $errors[] = 'The shop requires 2-step verification for staff accounts, so it cannot be turned off.';
        elseif (($why = reauth($u)) !== '') $errors[] = $why;
        elseif (!rate_limit('totp', 5, 900, 'u:' . $uid)) $errors[] = 'Too many attempts. Please wait 15 minutes.';
        elseif (user_2fa_verify($uid, inp($_POST, 'code')) === null) { $errors[] = 'That code is not right.'; log_event('2fa_disable_failed'); }
        else { user_totp_disable($uid); resync_session($uid); log_event('2fa_disabled'); $_SESSION['flash'] = '2-step verification is now off.'; redirect('account.php'); }
    } elseif ($do === 'recovery_new') {
        if (!totp_on($u)) $errors[] = 'Turn on 2-step verification first.';
        elseif (($why = reauth($u)) !== '') $errors[] = $why;
        else {
            [$codes, $hashes] = recovery_make($uid);
            if (user_recovery_replace($uid, $hashes)) { $_SESSION['codes_once'] = $codes; log_event('recovery_codes_renewed'); redirect('account.php#twofa'); }
            $errors[] = 'Could not make new codes. Please try again.';
        }
    }
    $u = user_by_id($uid) ?? $u; // show fresh state under any error message
}
$codesOnce = $_SESSION['codes_once'] ?? null; unset($_SESSION['codes_once']); // recovery codes are shown exactly once
$on = totp_on($u);
$left = $on ? count($u['totp']['rec'] ?? []) : 0;
head('Your account');
?>
<section class="wrap narrow"><h1>Your account</h1>
<p class="stats"><b><?= e($u['display']) ?></b> &middot; <?= e(ROLE_LABELS[$u['role']] ?? $u['role']) ?> &middot; <?= e($u['username']) ?></p>
<?php if ($force === 'pw' || $mustPw): ?><p class="flash notice" role="alert">You need to choose a new password before you can use the site.</p><?php endif; ?>
<?php if ($force === '2fa'): ?><p class="flash notice" role="alert">The shop requires 2-step verification for staff. Turn it on below to continue.</p><?php endif; ?>
<?php if ($errors): ?><div class="errors" role="alert"><b>Please fix this:</b><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<?php if (is_array($codesOnce)): ?>
<div class="detail" role="alert"><h2>Save your recovery codes</h2>
<p>Each code works once if you lose your phone. They are shown <b>only now</b>. Store them somewhere private, such as a password manager.</p>
<pre class="log codes"><?= e(implode("\n", $codesOnce)) ?></pre>
<button type="button" class="btn ghost small-btn" data-copy="<?= e(implode(' ', $codesOnce)) ?>">Copy codes</button></div>
<?php endif; ?>

<h2 id="password">Change password</h2>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="password">
  <label><?= $mustPw ? 'Temporary or current password' : 'Current password' ?><input type="password" name="current" autocomplete="current-password" maxlength="200" required></label>
  <label>New password <small>(at least <?= pw_min_for($u['role']) ?> characters)</small><span class="pw"><input type="password" id="newpw" name="new" minlength="<?= pw_min_for($u['role']) ?>" maxlength="72" autocomplete="new-password" required><button type="button" class="pwtoggle" data-toggle-pass="newpw" aria-pressed="false">Show</button></span></label>
  <label>Repeat new password<input type="password" name="new2" minlength="<?= pw_min_for($u['role']) ?>" maxlength="72" autocomplete="new-password" required></label>
  <button class="btn" type="submit">Change password</button>
</form>

<?php if (!$mustPw): ?>
<h2 id="twofa">2-step verification</h2>
<?php if ($on): ?>
  <p>Status: <b>On</b>. You enter a code from your authenticator app each time you log in. Recovery codes left: <b><?= $left ?></b>.</p>
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="recovery_new">
    <label>Current password<input type="password" name="current" autocomplete="current-password" maxlength="200" required></label>
    <button class="btn ghost" type="submit">Make new recovery codes</button></form>
  <?php if (!(require_2fa_staff() && is_staff())): ?>
  <details class="faq"><summary>Turn off 2-step verification</summary>
    <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="2fa_disable">
      <label>Current password<input type="password" name="current" autocomplete="current-password" maxlength="200" required></label>
      <label>Code from your app (or a recovery code)<input name="code" maxlength="20" autocomplete="one-time-code" required></label>
      <button class="btn ghost" type="submit">Turn off</button></form></details>
  <?php endif; ?>
<?php elseif ($setup): ?>
  <p>Scan this code with an authenticator app (Google Authenticator, Microsoft Authenticator, Authy, 1Password and others), then enter the 6-digit code it shows.</p>
  <div class="qr-row"><div id="totpQr" class="qr" data-uri="<?= e(totp_uri($setup['secret'], $u['username'])) ?>" role="img" aria-label="QR code for your authenticator app"></div>
  <div><p class="small">Can't scan? Enter this key in the app instead:</p><p><code class="key"><?= e(trim(chunk_split($setup['secret'], 4, ' '))) ?></code></p>
  <button type="button" class="btn ghost small-btn" data-copy="<?= e($setup['secret']) ?>">Copy key</button></div></div>
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="2fa_confirm">
    <label>6-digit code<input name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required></label>
    <div class="actions"><button class="btn" type="submit">Turn on</button></div></form>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="2fa_cancel"><button class="linkbtn" type="submit">Cancel setup</button></form>
<?php else: ?>
  <p>Status: <b>Off</b>. 2-step verification asks for a code from your phone as well as your password, so a stolen password alone is not enough to get in.<?= is_staff() ? ' Strongly recommended for staff.' : '' ?></p>
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="2fa_start">
    <label>Current password<input type="password" name="current" autocomplete="current-password" maxlength="200" required></label>
    <button class="btn" type="submit">Set up 2-step verification</button></form>
<?php endif; ?>

<h2 id="profile">Profile</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="profile">
  <label>Name<input name="name" value="<?= e($u['display']) ?>" maxlength="80" required></label>
  <label>Contact number <small>(optional, used to pre-fill requests)</small><input type="tel" name="phone" value="<?= e($u['phone']) ?>" maxlength="20"></label>
  <?php if (!is_customer()): ?><label>Email <small>(optional)</small><input type="email" name="email" value="<?= e($u['email']) ?>" maxlength="120" autocomplete="email"></label>
  <?php elseif ($u['email'] !== ''): ?><p class="small">Email: <b><?= e($u['email']) ?></b>. To change your email, message the shop.</p><?php endif; ?>
  <button class="btn" type="submit">Save profile</button>
</form>

<h2 id="devices">Devices</h2>
<p class="small">Last login: <?= e($u['last_login'] ?: 'now') ?>. If you used a shared computer or suspect someone else has your login, sign out everywhere else.</p>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="signout_others">
  <label>Current password<input type="password" name="current" autocomplete="current-password" maxlength="200" required></label>
  <button class="btn ghost" type="submit">Sign out other devices</button></form>
<?php endif; ?>
</section>
<?php foot($setup ? ['js/qr.js', 'js/account.js'] : []);
