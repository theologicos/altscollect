<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `taxis` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
};
