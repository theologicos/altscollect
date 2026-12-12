-- =============================================================================
-- AltsCollect — Phase 2 Database Schema (phpMyAdmin / MySQL / MariaDB)
-- =============================================================================
-- Compatible with:
--   - phpMyAdmin SQL Import (MariaDB 10.4+ / MySQL 8.0+, utf8mb4, InnoDB)
--   - PHP CLI migration runner (`php bin/migrate.php`)
--
-- Usage in phpMyAdmin:
--   1. Open phpMyAdmin -> Import tab -> select `database/schema.sql` -> Go.
--   2. Then import `database/seed.sql` for local development test accounts,
--      or run `php bin/create-admin.php` from CLI to create your own admin.
--
-- Note: Importing this file records migrations 001-003 in `migrations` so
-- subsequent `php bin/migrate.php` executions skip already-applied schema steps
-- and only run newer Phase 3+ migrations.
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

INSERT IGNORE INTO `migrations` (`migration`) VALUES
    ('001_create_users_table.php'),
    ('002_add_test_user.php'),
    ('003_update_users_for_rbac.php');
