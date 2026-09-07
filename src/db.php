<?php
/**
 * src/db.php — ساخت اتصال PDO
 */

declare(strict_types=1);

/**
 * یک اتصال PDO می‌سازد و آن را برمی‌گرداند (singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = config('db');

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['name'],
        $cfg['charset']
    );

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $e) {
        // پیام واقعی فقط در لاگ؛ کاربر پیام عمومی می‌بیند
        error_log('DB Connection Error: ' . $e->getMessage());
        http_response_code(503);
        exit('اتصال به دیتابیس برقرار نشد. لطفاً بعداً دوباره تلاش کنید.');
    }

    return $pdo;
}
