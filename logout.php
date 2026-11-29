<?php
require __DIR__ . '/app/lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (is_staff()) log_event('logout');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
    }
    session_destroy();
}
redirect('index.php');
