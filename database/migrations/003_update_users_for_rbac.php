<?php

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec(
        "ALTER TABLE `users`
            ADD COLUMN `username` VARCHAR(100) NULL AFTER `name`,
            ADD COLUMN `role` ENUM('fleet_administrator', 'operations_manager', 'cashier') NOT NULL DEFAULT 'cashier' AFTER `password`,
            ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `role`,
            ADD COLUMN `created_by` BIGINT UNSIGNED NULL AFTER `is_active`,
            ADD INDEX `idx_users_role_active` (`role`, `is_active`),
            ADD CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL"
    );

    $pdo->exec("UPDATE `users` SET `name` = TRIM(`name`)");
    $pdo->exec(
        "UPDATE `users`
            SET `username` = 'admin',
                `role` = 'fleet_administrator',
                `is_active` = 1
          WHERE `email` = 'admin@example.com'"
    );
    $pdo->exec(
        "UPDATE `users`
            SET `username` = CONCAT('user_', `id`)
          WHERE `username` IS NULL OR TRIM(`username`) = ''"
    );

    $pdo->exec(
        "ALTER TABLE `users`
            MODIFY COLUMN `username` VARCHAR(100) NOT NULL,
            ADD UNIQUE KEY `uq_users_username` (`username`)"
    );
};
