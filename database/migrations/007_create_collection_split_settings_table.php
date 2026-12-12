<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `collection_split_settings` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "INSERT INTO `collection_split_settings` (`cooperative_percent`, `owner_percent`, `is_active`, `updated_by`, `notes`)
         SELECT
             60.00,
             40.00,
             1,
             COALESCE(
                 (SELECT `id` FROM `users` WHERE `role` = 'fleet_administrator' ORDER BY `id` ASC LIMIT 1),
                 (SELECT `id` FROM `users` ORDER BY `id` ASC LIMIT 1)
             ),
             'Initial default cooperative/owner split'
         FROM DUAL
         WHERE EXISTS (SELECT 1 FROM `users`)
           AND NOT EXISTS (SELECT 1 FROM `collection_split_settings`)"
    );
};
