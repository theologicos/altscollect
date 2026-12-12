-- =============================================================================
-- AltsCollect — Local Development Seed Data (phpMyAdmin / MySQL / MariaDB)
-- =============================================================================
-- WARNING: LOCAL DEVELOPMENT / XAMPP ACCOUNTS ONLY!
-- Do NOT import these credentials into a production environment.
-- In production, run `php bin/create-admin.php` from the CLI instead.
--
-- Prerequisites:
--   Import `database/schema.sql` (or run `php bin/migrate.php`) first.
--
-- Seeded Local Accounts (matching `bin/seed.php`):
--   1. Fleet Administrator : admin@example.com        / password
--   2. Operations Manager  : ops@altscollect.local    / OpsPass123!
--   3. Cashier             : cashier@altscollect.local / CashierPass123!
-- =============================================================================

SET NAMES utf8mb4;

USE `altscollect`;

INSERT IGNORE INTO `users` (`name`, `username`, `email`, `password`, `role`, `is_active`, `created_by`)
VALUES (
    'AltsCollect Administrator',
    'admin',
    'admin@example.com',
    '$2y$10$FKAZi77LkO3RLcdFwyN8Bu1NN3fpkPXw.Odre/iHVbG9OoO3llMSW',
    'fleet_administrator',
    1,
    NULL
);

SET @admin_id := (SELECT `id` FROM `users` WHERE `email` = 'admin@example.com' LIMIT 1);

INSERT IGNORE INTO `users` (`name`, `username`, `email`, `password`, `role`, `is_active`, `created_by`)
VALUES
(
    'Operations Manager',
    'opsmanager',
    'ops@altscollect.local',
    '$2y$10$StiPi1HIrEZJkOlOorBKk.gEfEeh0udjd6PVWjX7nYXcAa.tG4s4.',
    'operations_manager',
    1,
    @admin_id
),
(
    'Frontdesk Cashier',
    'cashier01',
    'cashier@altscollect.local',
    '$2y$10$kSfNld8HnwDsE8FgCvdY/.NG7Cw.THRvz9GX4wA9pd2cYAowDBkge',
    'cashier',
    1,
    @admin_id
);
