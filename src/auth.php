<?php
/**
 * src/auth.php — احراز هویت، نقش‌ها، CSRF و کنترل مالکیت
 */

declare(strict_types=1);

/** نقش‌های معتبر سیستم */
const ROLES = ['admin', 'supervisor', 'sales', 'instagram_admin'];

/** برچسب فارسی نقش‌ها */
const ROLE_LABELS = [
    'admin'           => 'مدیر',
    'supervisor'      => 'سوپروایزر',
    'sales'           => 'کارشناس فروش',
    'instagram_admin' => 'ادمین اینستاگرام',
];

// ---------------------------------------------------------------------------
// وضعیت کاربر جاری
// ---------------------------------------------------------------------------

/** آیا کاربر وارد شده است؟ */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

/** نقش کاربر جاری */
function current_role(): string
{
    return (string)($_SESSION['role'] ?? '');
}

/** شناسه کاربر جاری */
function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

/** نام کاربری کاربر جاری */
function current_username(): string
{
    return trim((string)($_SESSION['user'] ?? ''));
}

/**
 * نامی که برای مطابقت با فیلد salesperson استفاده می‌شود:
 * نام کامل، و در نبود آن نام کاربری.
 */
function current_display_name(): string
{
    $fullname = trim((string)($_SESSION['fullname'] ?? ''));

    return $fullname !== '' ? $fullname : current_username();
}

/** آیا کاربر جاری یکی از نقش‌های داده‌شده را دارد؟ */
function has_role(string ...$roles): bool
{
    return in_array(current_role(), $roles, true);
}

/** میان‌بر: آیا کاربر جاری مدیر است؟ */
function is_admin(): bool
{
    return current_role() === 'admin';
}

// ---------------------------------------------------------------------------
// گاردها
// ---------------------------------------------------------------------------

/**
 * ورود اجباری. کاربران مهمان به صفحه ورود هدایت می‌شوند.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

/**
 * ورود + محدودیت نقش. همیشه بعد از require_login استفاده می‌شود.
 */
function require_role(string ...$roles): void
{
    require_login();

    if (!has_role(...$roles)) {
        abort(403, 'دسترسی غیرمجاز.');
    }
}

/**
 * فقط درخواست POST را می‌پذیرد.
 */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        abort(405, 'درخواست نامعتبر.');
    }
}

// ---------------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------------

/**
 * توکن CSRF نشست جاری را برمی‌گرداند و در صورت نبود آن را می‌سازد.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

/**
 * فیلد مخفی CSRF برای فرم‌ها.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/**
 * اعتبارسنجی توکن CSRF ارسال‌شده. در صورت نامعتبر بودن اجرا متوقف می‌شود.
 */
function csrf_verify(): void
{
    $sent = (string)($_POST['csrf'] ?? '');

    if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
        abort(400, 'توکن امنیتی (CSRF) نامعتبر است. لطفاً صفحه را تازه کنید.');
    }
}

// ---------------------------------------------------------------------------
// مالکیت فایل ملکی
// ---------------------------------------------------------------------------

/**
 * آیا کاربر جاری «کارشناسِ» این فایل ملکی است؟
 *
 * مالکیت بر اساس تطبیق نام ذخیره‌شده در ستون salesperson تعیین می‌شود.
 * مقایسه پس از نرمال‌سازی (فاصله اضافه، ی/ک عربی، نیم‌فاصله) انجام می‌شود.
 */
function owns_file(?string $salesperson): bool
{
    $salesperson = normalize_name($salesperson);
    if ($salesperson === '') {
        return false;
    }

    $fullname = normalize_name((string)($_SESSION['fullname'] ?? ''));
    $username = normalize_name(current_username());

    return ($fullname !== '' && $salesperson === $fullname)
        || ($username !== '' && $salesperson === $username);
}

/**
 * خواندن یک فایل ملکی یا توقف با 404.
 *
 * @return array<string, mixed>
 */
function find_property_file(int $id): array
{
    $stm = db()->prepare('SELECT * FROM property_files WHERE id = :id LIMIT 1');
    $stm->execute(['id' => $id]);
    $file = $stm->fetch();

    if (!$file) {
        abort(404, 'فایل ملکی یافت نشد.');
    }

    return $file;
}

/**
 * آیا کاربر جاری اجازه ویرایش این فایل ملکی را دارد؟
 * مدیر و سوپروایزر همه فایل‌ها، کارشناس فقط فایل خودش.
 */
function can_edit_file(?string $salesperson): bool
{
    return has_role('admin', 'supervisor')
        || (has_role('sales') && owns_file($salesperson));
}

/**
 * آیا کاربر جاری اجازه دیدن اطلاعات محرمانه (شماره تماس، مشخصات مالک) را دارد؟
 */
function can_see_private(?string $salesperson): bool
{
    return is_admin()
        || (has_role('sales', 'supervisor') && owns_file($salesperson));
}
