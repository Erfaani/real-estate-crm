<?php
/**
 * logout.php — خروج از حساب کاربری
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

$_SESSION = [];

// حذف کوکی نشست از مرورگر
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $p['path'],
        'domain'   => $p['domain'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'] ?? 'Lax',
    ]);
}

session_destroy();

redirect('login.php');
