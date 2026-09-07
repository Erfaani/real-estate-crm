<?php
/**
 * src/helpers.php — توابع کمکی عمومی
 */

declare(strict_types=1);

/**
 * خواندن یک بخش از پیکربندی.
 */
function config(string $section): array
{
    static $config = null;

    if ($config === null) {
        $path = __DIR__ . '/../config/config.php';
        if (!is_file($path)) {
            http_response_code(500);
            exit('فایل config/config.php یافت نشد. از روی config/config.example.php بسازید.');
        }
        $config = require $path;
    }

    return $config[$section] ?? [];
}

/**
 * escape برای خروجی HTML. مقدار null را به رشته خالی تبدیل می‌کند
 * (جلوگیری از اخطار Deprecated در PHP 8.1+).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * escape به همراه تبدیل خط جدید به <br> — برای متن‌های چندخطی.
 */
function enl(?string $value): string
{
    return nl2br(e($value));
}

/**
 * خواندن و trim یک ورودی POST.
 */
function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

/**
 * خواندن و trim یک ورودی GET.
 */
function get(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}

/**
 * ریدایرکت امن به یک مسیر داخلی و پایان اجرا.
 *
 * فقط مسیرهای نسبی پذیرفته می‌شوند تا از open redirect و
 * header injection جلوگیری شود.
 */
function redirect(string $path): never
{
    header('Location: ' . internal_path($path));
    exit;
}

/**
 * ریدایرکت به صفحه قبلی، در صورت نامعتبر بودن به $fallback.
 *
 * HTTP_REFERER توسط کاربر کنترل می‌شود، بنابراین فقط بخش
 * path + query آن (و آن هم فقط اگر هم‌ریشه باشد) استفاده می‌شود.
 */
function redirect_back(string $fallback = 'index.php'): never
{
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');

    if ($ref !== '') {
        $parts = parse_url($ref);
        $host  = $parts['host'] ?? '';

        // فقط اگر referer روی همین دامنه باشد
        if ($host === '' || strcasecmp($host, (string)($_SERVER['HTTP_HOST'] ?? '')) === 0) {
            $path = (string)($parts['path'] ?? '');
            $base = rtrim(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')), '/');

            // مسیر را نسبت به ریشه برنامه می‌کنیم
            if ($base !== '' && str_starts_with($path, $base . '/')) {
                $path = substr($path, strlen($base) + 1);
            } else {
                $path = ltrim($path, '/');
            }

            if ($path !== '') {
                $target = basename($path);
                if (isset($parts['query'])) {
                    $target .= '?' . $parts['query'];
                }
                if (isset($parts['fragment'])) {
                    $target .= '#' . $parts['fragment'];
                }
                redirect($target);
            }
        }
    }

    redirect($fallback);
}

/**
 * یک مسیر داخلی امن می‌سازد: کاراکترهای کنترلی و مسیرهای مطلق/خارجی حذف می‌شوند.
 */
function internal_path(string $path): string
{
    // حذف CR/LF برای جلوگیری از header injection
    $path = str_replace(["\r", "\n", "\0"], '', $path);

    // آدرس مطلق یا protocol-relative مجاز نیست
    if (preg_match('#^([a-z][a-z0-9+.-]*:)?//#i', $path) === 1) {
        return 'index.php';
    }

    return ltrim($path, '/') !== '' ? ltrim($path, '/') : 'index.php';
}

/**
 * ثبت یک پیام flash برای نمایش در درخواست بعدی.
 */
function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/**
 * خواندن و پاک کردن همه پیام‌های flash.
 *
 * @return array<int, array{message:string, type:string}>
 */
function flash_take(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

/**
 * پایان دادن به درخواست با یک کد وضعیت و پیام.
 */
function abort(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!doctype html><meta charset="utf-8"><div dir="rtl" style="font-family:tahoma,sans-serif;padding:2rem">'
        . e($message) . ' <a href="index.php">بازگشت</a></div>');
}

/**
 * تبدیل نام نقش به برچسب فارسی.
 */
function role_label(?string $role): string
{
    return ROLE_LABELS[$role] ?? (string)$role;
}

/**
 * اعتبارسنجی تاریخ به فرمت Y-m-d. در صورت نامعتبر بودن $default برمی‌گردد.
 */
function valid_date(string $date, string $default): string
{
    $d = DateTime::createFromFormat('Y-m-d', $date);

    return ($d && $d->format('Y-m-d') === $date) ? $date : $default;
}

/**
 * نرمال‌سازی نام برای مقایسه مالکیت (حذف فاصله اضافه و یکسان‌سازی ی/ک).
 */
function normalize_name(?string $name): string
{
    $name = trim((string)$name);
    $name = strtr($name, ['ي' => 'ی', 'ك' => 'ک', "\u{200c}" => ' ']);
    $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

    return mb_strtolower($name, 'UTF-8');
}
