<?php
/**
 * config.example.php — الگوی پیکربندی
 *
 * این فایل را به config/config.php کپی کنید و مقادیر واقعی را وارد کنید.
 * فایل config/config.php در .gitignore قرار دارد و هرگز نباید commit شود.
 *
 *   cp config/config.example.php config/config.php
 */

declare(strict_types=1);

return [
    // --- اتصال دیتابیس ---
    'db' => [
        'host'    => 'localhost',
        'name'    => 'crm_database',
        'user'    => 'crm_user',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // --- برنامه ---
    'app' => [
        // نام نمایشی سیستم
        'name'  => 'CRM ملک و معمار',

        // 'production' خطاها را مخفی و لاگ می‌کند، 'development' آن‌ها را نمایش می‌دهد
        'env'   => 'production',

        // مسیر فایل لاگ خطاها (بیرون از webroot توصیه می‌شود)
        'log'   => __DIR__ . '/../storage/php-error.log',

        // اگر سایت روی HTTPS اجرا می‌شود، true بگذارید تا کوکی نشست امن شود
        'https' => true,

        // منطقه زمانی
        'timezone' => 'Asia/Tehran',
    ],
];
