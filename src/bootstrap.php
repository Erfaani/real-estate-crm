<?php
/**
 * src/bootstrap.php — نقطه شروع مشترک همه صفحات
 *
 * این فایل باید اولین چیزی باشد که هر اسکریپت require می‌کند:
 *
 *     require __DIR__ . '/src/bootstrap.php';
 *
 * کارهایی که انجام می‌دهد:
 *   - بارگذاری توابع کمکی، احراز هویت و لایه دیتابیس
 *   - پیکربندی گزارش خطا بر اساس محیط (production / development)
 *   - شروع نشست با تنظیمات امن کوکی
 *   - ارسال هدرهای امنیتی
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$app = config('app');

// --- منطقه زمانی ---
date_default_timezone_set($app['timezone'] ?? 'Asia/Tehran');

// --- گزارش خطا ---
$isDev = ($app['env'] ?? 'production') === 'development';

error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
ini_set('display_startup_errors', $isDev ? '1' : '0');
ini_set('log_errors', '1');

$logFile = $app['log'] ?? (__DIR__ . '/../storage/php-error.log');
$logDir  = dirname($logFile);
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
ini_set('error_log', $logFile);

// --- نشست امن ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => (bool)($app['https'] ?? false),
        'samesite' => 'Lax',
        'path'     => '/',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// --- هدرهای امنیتی ---
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
