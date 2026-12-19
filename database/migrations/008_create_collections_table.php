<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `collections` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
};
