<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `financial_records` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
};
