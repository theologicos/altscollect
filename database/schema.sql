-- =============================================================================
-- AltsCollect — Complete Database Schema (Migrations 001-009, phpMyAdmin / MySQL)
-- =============================================================================
-- Compatible with:
--   - phpMyAdmin SQL Import (MariaDB 10.4+ / MySQL 8.0+, utf8mb4, InnoDB)
--   - PHP CLI migration runner (`php bin/migrate.php`)
--
-- Usage in phpMyAdmin:
--   1. Open phpMyAdmin -> Import tab -> select `database/schema.sql` -> Go.
--   2. Then import `database/seed.sql` for local development test accounts and
--      sample fleet/collection/financial data, or run `php bin/create-admin.php`.
--
-- Note: Importing this file records migrations 001-009 in `migrations` so
-- subsequent `php bin/migrate.php` executions skip already-applied schema steps
-- and only run newer migrations.
-- =============================================================================

SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE DATABASE IF NOT EXISTS `altscollect`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `altscollect`;

CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_migrations_migration` (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `username` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('fleet_administrator', 'operations_manager', 'cashier') NOT NULL DEFAULT 'cashier',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_username` (`username`),
    KEY `idx_users_role_active` (`role`, `is_active`),
    KEY `fk_users_created_by` (`created_by`),
    CONSTRAINT `fk_users_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `owners` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `contact_number` VARCHAR(50) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_owners_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `taxis` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `taxi_number` VARCHAR(50) NOT NULL,
    `plate_number` VARCHAR(50) NOT NULL,
    `owner_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_taxis_taxi_number` (`taxi_number`),
    UNIQUE KEY `uq_taxis_plate_number` (`plate_number`),
    KEY `idx_taxis_owner_id` (`owner_id`),
    CONSTRAINT `fk_taxis_owner_id`
        FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `drivers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `contact_number` VARCHAR(50) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `application_date` DATE NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_drivers_name` (`name`),
    KEY `idx_drivers_application_date` (`application_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `collection_split_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `cooperative_percent` DECIMAL(5,2) NOT NULL,
    `owner_percent` DECIMAL(5,2) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `effective_from` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_by` BIGINT UNSIGNED NOT NULL,
    `notes` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_split_active` (`is_active`, `effective_from`),
    KEY `fk_split_updated_by` (`updated_by`),
    CONSTRAINT `fk_split_updated_by`
        FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `chk_split_nonnegative`
        CHECK (`cooperative_percent` >= 0.00 AND `owner_percent` >= 0.00),
    CONSTRAINT `chk_split_total_100`
        CHECK (`cooperative_percent` + `owner_percent` = 100.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `collections` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `receipt_number` VARCHAR(32) NOT NULL,
    `taxi_id` BIGINT UNSIGNED NOT NULL,
    `driver_id` BIGINT UNSIGNED NOT NULL,
    `collection_date` DATE NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `split_setting_id` BIGINT UNSIGNED NOT NULL,
    `cooperative_percent_snapshot` DECIMAL(5,2) NOT NULL,
    `owner_percent_snapshot` DECIMAL(5,2) NOT NULL,
    `cooperative_share_amount` DECIMAL(12,2) NOT NULL,
    `owner_share_amount` DECIMAL(12,2) NOT NULL,
    `status` ENUM('Open', 'Closed') NOT NULL DEFAULT 'Open',
    `remarks` VARCHAR(255) NULL DEFAULT NULL,
    `recorded_by` BIGINT UNSIGNED NOT NULL,
    `closed_at` TIMESTAMP NULL DEFAULT NULL,
    `closed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_collections_receipt_number` (`receipt_number`),
    KEY `idx_collections_date_status` (`collection_date`, `status`),
    KEY `idx_collections_taxi_id` (`taxi_id`),
    KEY `idx_collections_driver_id` (`driver_id`),
    KEY `idx_collections_recorded_by` (`recorded_by`),
    KEY `fk_collections_split_setting_id` (`split_setting_id`),
    KEY `fk_collections_closed_by` (`closed_by`),
    CONSTRAINT `fk_collections_taxi_id`
        FOREIGN KEY (`taxi_id`) REFERENCES `taxis` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_collections_driver_id`
        FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_collections_split_setting_id`
        FOREIGN KEY (`split_setting_id`) REFERENCES `collection_split_settings` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_collections_recorded_by`
        FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_collections_closed_by`
        FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL,
    CONSTRAINT `chk_collections_positive_amount`
        CHECK (`amount` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_records` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `record_date` DATE NOT NULL,
    `reference_code` VARCHAR(50) NOT NULL,
    `category` VARCHAR(120) NOT NULL,
    `entry_type` ENUM('income', 'expense') NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `status` ENUM('Pending', 'Posted') NOT NULL DEFAULT 'Pending',
    `notes` VARCHAR(255) NULL DEFAULT NULL,
    `recorded_by` BIGINT UNSIGNED NOT NULL,
    `posted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
    `posted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_financial_reference_code` (`reference_code`),
    KEY `idx_financial_date_type_status` (`record_date`, `entry_type`, `status`),
    KEY `idx_financial_recorded_by` (`recorded_by`),
    KEY `fk_financial_posted_by` (`posted_by`),
    CONSTRAINT `fk_financial_recorded_by`
        FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT,
    CONSTRAINT `fk_financial_posted_by`
        FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL,
    CONSTRAINT `chk_financial_positive_amount`
        CHECK (`amount` > 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migrations` (`migration`) VALUES
    ('001_create_users_table.php'),
    ('002_add_test_user.php'),
    ('003_update_users_for_rbac.php'),
    ('004_create_owners_table.php'),
    ('005_create_taxis_table.php'),
    ('006_create_drivers_table.php'),
    ('007_create_collection_split_settings_table.php'),
    ('008_create_collections_table.php'),
    ('009_create_financial_records_table.php');
