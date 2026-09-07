-- ---------------------------------------------------------------------------
-- schema.sql — ساختار دیتابیس CRM ملک و معمار
--
-- همه جدول‌ها با utf8mb4_unicode_ci ساخته می‌شوند. این مهم است:
-- در نسخه قبلی بعضی جدول‌ها latin1 بودند و باعث خطای
-- "Illegal mix of collations" در جست‌وجوها می‌شد.
--
-- اجرا:  mysql -u USER -p DATABASE < sql/schema.sql
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------- کاربران
CREATE TABLE IF NOT EXISTS `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`   VARCHAR(64)  NOT NULL,
  `password`   VARCHAR(255) NOT NULL,             -- خروجی password_hash()
  `fullname`   VARCHAR(128) NOT NULL DEFAULT '',  -- برای تطبیق با property_files.salesperson
  `role`       ENUM('admin','supervisor','sales','instagram_admin') NOT NULL DEFAULT 'sales',
  `status`     ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- فایل‌های ملکی
CREATE TABLE IF NOT EXISTS `property_files` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(64)  NOT NULL,
  `salesperson` VARCHAR(128) NOT NULL DEFAULT '',
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_property_files_code` (`code`),
  KEY `idx_property_files_salesperson` (`salesperson`),
  KEY `idx_property_files_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- مشخصات ملک
CREATE TABLE IF NOT EXISTS `property_details` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_file_id` INT UNSIGNED NOT NULL,
  `document_status`  VARCHAR(128) NOT NULL DEFAULT '',
  `area`             VARCHAR(32)  NOT NULL DEFAULT '',
  `floor`            VARCHAR(32)  NOT NULL DEFAULT '',
  `price`            VARCHAR(32)  NOT NULL DEFAULT '',
  `year_built`       VARCHAR(16)  NOT NULL DEFAULT '',
  `unit_in_floor`    VARCHAR(32)  NOT NULL DEFAULT '',
  `rooms`            VARCHAR(16)  NOT NULL DEFAULT '',
  `storage_area`     VARCHAR(32)  NOT NULL DEFAULT '',
  `parking_area`     VARCHAR(32)  NOT NULL DEFAULT '',
  `yard_area`        VARCHAR(32)  NOT NULL DEFAULT '',
  `owner_info`       TEXT         NULL,
  `file_type`        VARCHAR(64)  NOT NULL DEFAULT '',
  `code`             VARCHAR(64)  NOT NULL DEFAULT '',
  `register_status`  VARCHAR(64)  NOT NULL DEFAULT '',
  `location`         VARCHAR(191) NOT NULL DEFAULT '',  -- موقعیت عمومی (قابل نمایش به همه)
  `location2`        VARCHAR(191) NOT NULL DEFAULT '',  -- آدرس دقیق (محرمانه)
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_property_details_file` (`property_file_id`),
  KEY `idx_property_details_location` (`location`),
  CONSTRAINT `fk_property_details_file`
    FOREIGN KEY (`property_file_id`) REFERENCES `property_files` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- مشتریان
CREATE TABLE IF NOT EXISTS `customers` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_file_id` INT UNSIGNED NOT NULL,
  `name`             VARCHAR(128) NOT NULL,
  `phone`            VARCHAR(32)  NOT NULL,
  `report`           TEXT         NULL,
  `contacted`        TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_file` (`property_file_id`),
  KEY `idx_customers_contacted_updated` (`contacted`, `updated_at`),
  CONSTRAINT `fk_customers_file`
    FOREIGN KEY (`property_file_id`) REFERENCES `property_files` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- تاریخچه تماس‌ها
CREATE TABLE IF NOT EXISTS `contact_reports` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `user_id`     INT UNSIGNED NULL,               -- ثبت‌کننده گزارش
  `report`      TEXT NOT NULL,
  `status`      ENUM('موفق','ناموفق','منتظر تماس بعدی') NOT NULL DEFAULT 'منتظر تماس بعدی',
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_reports_customer` (`customer_id`),
  KEY `idx_contact_reports_created` (`created_at`),
  CONSTRAINT `fk_contact_reports_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_contact_reports_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------- حضور و غیاب
CREATE TABLE IF NOT EXISTS `attendance` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `date`       DATE NOT NULL,
  `shift`      ENUM('morning','evening') NOT NULL DEFAULT 'morning',
  `status`     ENUM('present','absent') NOT NULL DEFAULT 'present',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_user_date_shift` (`user_id`, `date`, `shift`),
  KEY `idx_attendance_date` (`date`),
  CONSTRAINT `fk_attendance_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
