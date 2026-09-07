-- ---------------------------------------------------------------------------
-- seed_admin.sql — ساخت اولین کاربر مدیر
--
-- ⚠️ هرگز رمز خام را اینجا ننویسید. ابتدا هش را بسازید:
--
--     php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
--
-- سپس خروجی را به جای REPLACE_WITH_HASH بگذارید و این فایل را اجرا کنید.
-- بعد از اولین ورود، رمز را از داخل پنل تغییر دهید.
-- ---------------------------------------------------------------------------

INSERT INTO `users` (`username`, `password`, `fullname`, `role`, `status`)
VALUES ('admin', 'REPLACE_WITH_HASH', 'مدیر سیستم', 'admin', 'active')
ON DUPLICATE KEY UPDATE `role` = 'admin', `status` = 'active';
