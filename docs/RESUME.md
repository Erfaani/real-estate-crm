# وضعیت بازسازی پروژه — ادامه کار از اینجا

> ⚠️ پروژه در وسط بازسازی متوقف شده. هنوز قابل اجرا نیست چون بعضی
> فایل‌ها به `db.php` قدیمی اشاره می‌کنند و `index.php` هنوز ساخته نشده.
> هیچ چیزی روی سرور تغییر نکرده — همه تغییرات فقط محلی است.

## ✅ انجام شده

- `config/config.example.php` + `config/config.php` (اعتبارنامه‌ها از کد جدا شد)
- `src/bootstrap.php` — نشست امن، هدرهای امنیتی، مدیریت خطا
- `src/db.php` — اتصال PDO به‌صورت singleton
- `src/helpers.php` — `e()`، `redirect()`، `redirect_back()`، `flash()`، `abort()` …
- `src/auth.php` — `require_login()`، `require_role()`، `csrf_verify()`، `owns_file()`
- `src/views/header.php` + `footer.php`
- `sql/schema.sql`، `sql/migrate_existing.sql`، `sql/seed_admin.sql`
- بازنویسی‌شده: `login.php`، `logout.php`، `add_file.php`، `edit_file.php`,
  `delete_file.php`، `add_customer.php`، `edit_customer.php`، `delete_customer.php`

## ⏭ باقی‌مانده

1. بازنویسی `update_status.php`، `save_property_details.php`
2. بازنویسی `create_user.php`، `update_user.php`، `delete_user.php`، `reset_password.php`
3. تغییر نام `index (2).php` → `index.php` + اتصال به bootstrap
4. بازنویسی `advanced_search.php`، `report.php`، `attendance.php`،
   `print_file.php`، `users_manage.php`
5. `htaccess` → `.htaccess` (دستور `<Directory>` باید حذف شود، در .htaccess مجاز نیست)
6. ساخت `assets/style.css` و `assets/logo.png` (الان ۴۰۴ می‌دهند)
7. حذف `db.php` قدیمی، `error_log`، `php-error.log`
8. `.gitignore` + `README.md`
9. `git init` + commit + push (ریموت هنوز مشخص نشده — باید از کاربر پرسیده شود)

## 🐞 باگ‌هایی که پیدا شد و باید رفع شوند

| # | فایل | مشکل |
|---|------|------|
| 1 | `add_customer.php`, `edit_customer.php`, `edit_file.php`, `delete_file.php` | متن ` ```php ` داخل فایل بود → خروجی قبل از header → همه ریدایرکت‌ها خراب **(رفع شد)** |
| 2 | `index (2).php`, `login (1).php` | نام فایل با پرانتز، ولی همه لینک‌ها به `index.php`/`login.php` |
| 3 | `index.php:27` | یک placeholder به نام `:s` دو بار در یک کوئری — با `EMULATE_PREPARES=false` خطا می‌دهد → جست‌وجو کار نمی‌کند |
| 4 | `advanced_search.php:83` | `pd.location` بدون بررسی وجود ستون در SELECT → PDOException (در `error_log` دیده شد) |
| 5 | دیتابیس | جدول‌ها latin1 هستند → «Illegal mix of collations» → `sql/migrate_existing.sql` |
| 6 | `index.php` | دکمه «تکمیل/ویرایش مشخصات» برای کارشناسِ مالک نمایش داده می‌شود ولی مودالش ساخته نمی‌شود → دکمه بی‌اثر |
| 7 | `create_user.php` | نقش بدون allowlist، بدون بررسی تکراری بودن، `status` ست نمی‌شود → کاربر جدید نمی‌تواند وارد شود |
| 8 | چند فایل | `HTTP_REFERER` مستقیم در `Location:` → open redirect / header injection **(رفع شد)** |
| 9 | `delete_file.php`, `report.php` | متن خطای دیتابیس به کاربر نشان داده می‌شد **(در delete_file رفع شد)** |
| 10 | `login.php` | نبود `session_regenerate_id()` → session fixation **(رفع شد)** |

## 🔴 اقدام فوری خارج از کد

اعتبارنامه دیتابیس در `db.php` به‌صورت متن ساده بود و اکنون در
`config/config.php` قرار دارد (این فایل در `.gitignore` می‌رود).
**رمز دیتابیس را در cPanel عوض کنید** و مقدار جدید را در
`config/config.php` بگذارید.
