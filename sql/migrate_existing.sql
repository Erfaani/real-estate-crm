-- ---------------------------------------------------------------------------
-- migrate_existing.sql — به‌روزرسانی یک نصب قدیمی به ساختار جدید
--
-- این اسکریپت سه مشکل واقعی نصب فعلی را برطرف می‌کند:
--   1. خطای «Illegal mix of collations» در جست‌وجو (جدول‌های latin1)
--   2. خطای «Unknown column 'pd.location'» در جست‌وجوی پیشرفته
--   3. نبود ستون‌های fullname / status که کد به آن‌ها نیاز دارد
--
-- ⚠️ قبل از اجرا حتماً بکاپ بگیرید:
--      mysqldump -u USER -p DATABASE > backup.sql
--
-- اجرا:  mysql -u USER -p DATABASE < sql/migrate_existing.sql
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

-- --- ۱) اصلاح charset دیتابیس و جدول‌ها به utf8mb4 -------------------------
-- ALTER ... CONVERT TO محتوای فارسی موجود را هم درست تبدیل می‌کند.

ALTER DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `users`            CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `property_files`   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `property_details` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `customers`        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `contact_reports`  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `attendance`       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- --- ۲) ستون‌های گمشده در users -------------------------------------------

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `fullname` VARCHAR(128) NOT NULL DEFAULT '' AFTER `password`,
  ADD COLUMN IF NOT EXISTS `status`   ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER `role`,
  ADD COLUMN IF NOT EXISTS `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- کاربران قدیمی که status ندارند فعال شوند
UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL OR `status` = '';

-- کاربرانی که fullname ندارند، فعلاً نام کاربری‌شان ملاک مالکیت باشد
UPDATE `users` SET `fullname` = `username` WHERE `fullname` = '' OR `fullname` IS NULL;

-- --- ۳) ستون‌های گمشده در property_details ---------------------------------
-- علت خطای Unknown column 'pd.location' در advanced_search.php

ALTER TABLE `property_details`
  ADD COLUMN IF NOT EXISTS `location`  VARCHAR(191) NOT NULL DEFAULT '' AFTER `register_status`,
  ADD COLUMN IF NOT EXISTS `location2` VARCHAR(191) NOT NULL DEFAULT '' AFTER `location`,
  ADD COLUMN IF NOT EXISTS `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- --- ۴) ستون ثبت‌کننده گزارش تماس ------------------------------------------

ALTER TABLE `contact_reports`
  ADD COLUMN IF NOT EXISTS `user_id` INT UNSIGNED NULL AFTER `customer_id`;

-- --- ۵) ایندکس‌ها -----------------------------------------------------------
-- (اگر ایندکس از قبل وجود دارد، خطای 1061 بی‌ضرر است و می‌توانید نادیده بگیرید)

CREATE INDEX `idx_property_files_salesperson` ON `property_files` (`salesperson`);
CREATE INDEX `idx_property_files_created_at`  ON `property_files` (`created_at`);
CREATE INDEX `idx_customers_file`             ON `customers` (`property_file_id`);
CREATE INDEX `idx_customers_contacted_updated` ON `customers` (`contacted`, `updated_at`);
CREATE INDEX `idx_contact_reports_customer`   ON `contact_reports` (`customer_id`);

-- --- ۶) جلوگیری از رکوردهای تکراری مشخصات ملک ------------------------------
-- ابتدا رکوردهای تکراری را حذف کنید (نگه داشتن آخرین رکورد هر فایل):

DELETE pd1 FROM `property_details` pd1
INNER JOIN `property_details` pd2
  ON pd1.property_file_id = pd2.property_file_id
 AND pd1.id < pd2.id;

CREATE UNIQUE INDEX `uq_property_details_file` ON `property_details` (`property_file_id`);
