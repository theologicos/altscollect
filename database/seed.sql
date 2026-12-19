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
-- Seeded Local Accounts (matching `bin/seed.php`, uniform dev password `pass1234`):
--   1. Fleet Administrator : admin@example.com         / pass1234
--   2. Operations Manager  : ops@altscollect.local     / pass1234
--   3. Cashier             : cashier@altscollect.local / pass1234
-- =============================================================================

SET NAMES utf8mb4;

USE `altscollect`;

INSERT INTO `users` (`name`, `username`, `email`, `password`, `role`, `is_active`, `created_by`)
VALUES (
    'AltsCollect Administrator',
    'admin',
    'admin@example.com',
    '$2y$10$bBg9y0M9.wOWBRXrl0CzeuIQ55GGahZgbD1534QftOOMCtGoeQFhS',
    'fleet_administrator',
    1,
    NULL
)
ON DUPLICATE KEY UPDATE
    `password` = VALUES(`password`),
    `is_active` = 1;

SET @admin_id := (SELECT `id` FROM `users` WHERE `email` = 'admin@example.com' LIMIT 1);

INSERT INTO `users` (`name`, `username`, `email`, `password`, `role`, `is_active`, `created_by`)
VALUES
(
    'Operations Manager',
    'opsmanager',
    'ops@altscollect.local',
    '$2y$10$JWRlFoPv5HaoHfI7OevDxuxjN/v/PCaKyWGTMwxJo57lk468.1wDm',
    'operations_manager',
    1,
    @admin_id
),
(
    'Frontdesk Cashier',
    'cashier01',
    'cashier@altscollect.local',
    '$2y$10$.4n7pQSzLX8whcpXWeRQjuOiDXXF6x8uDYFA3V/54SbBO2Y5zu/pe',
    'cashier',
    1,
    @admin_id
)
ON DUPLICATE KEY UPDATE
    `password` = VALUES(`password`),
    `is_active` = 1;

-- =============================================================================
-- Sample Fleet Master Data (Phase 3 — Idempotent)
-- =============================================================================

INSERT INTO `owners` (`name`, `contact_number`, `address`)
SELECT v.`name`, v.`contact_number`, v.`address`
FROM (
    SELECT 'Rivera Transport' AS `name`, '+1 (555) 0102' AS `contact_number`, '210 Katipunan Ave., Quezon City' AS `address`
    UNION ALL SELECT 'Delgado Holdings', '+1 (555) 0114', '45 Shaw Blvd., Pasig'
    UNION ALL SELECT 'Santos Fleet',     '+1 (555) 0126', '9 Taft Ave., Manila'
    UNION ALL SELECT 'Mercado Transit',  '+1 (555) 0138', '61 Ayala Ave., Makati'
    UNION ALL SELECT 'Cruz Mobility',    '+1 (555) 0149', '17 Ortigas Ave., San Juan'
) v
WHERE NOT EXISTS (SELECT 1 FROM `owners` o WHERE o.`name` = v.`name`);

INSERT IGNORE INTO `taxis` (`taxi_number`, `plate_number`, `owner_id`)
SELECT v.`taxi_number`, v.`plate_number`, o.`id`
FROM (
    SELECT 'TX-01' AS `taxi_number`, 'GDX-2841' AS `plate_number`, 'Rivera Transport' AS `owner_name`
    UNION ALL SELECT 'TX-02', 'GDX-1102', 'Santos Fleet'
    UNION ALL SELECT 'TX-03', 'MKT-9034', 'Delgado Holdings'
    UNION ALL SELECT 'TX-04', 'KLM-5527', 'Mercado Transit'
    UNION ALL SELECT 'TX-05', 'PZT-1188', 'Rivera Transport'
    UNION ALL SELECT 'TX-06', 'HNR-7310', 'Delgado Holdings'
) v
INNER JOIN `owners` o ON o.`name` = v.`owner_name`;

INSERT INTO `drivers` (`name`, `contact_number`, `address`, `application_date`)
SELECT v.`name`, v.`contact_number`, v.`address`, v.`application_date`
FROM (
    SELECT 'A. Bennett' AS `name`, '555-0142' AS `contact_number`, '14 Mabini St., Quezon City'    AS `address`, '2019-03-12' AS `application_date`
    UNION ALL SELECT 'C. Ortega',  '555-0177', '8 Rizal Ave., Manila',          '2021-06-03'
    UNION ALL SELECT 'D. Kim',     '555-0129', '27 Luna St., Pasig',            '2023-01-18'
    UNION ALL SELECT 'M. Adeyemi', '555-0186', '5 Bonifacio Rd., Makati',       '2016-09-09'
    UNION ALL SELECT 'S. Wallace', '555-0163', '102 Aguinaldo Hwy., Cavite',    '2020-02-22'
    UNION ALL SELECT 'T. Nguyen',  '555-0191', '33 Del Pilar St., Mandaluyong', '2024-11-04'
) v
WHERE NOT EXISTS (
    SELECT 1 FROM `drivers` d WHERE d.`name` = v.`name` AND d.`contact_number` = v.`contact_number`
);

-- =============================================================================
-- Default Split Setting & Sample Collections (Phase 4 — Idempotent)
-- =============================================================================

INSERT INTO `collection_split_settings` (`cooperative_percent`, `owner_percent`, `is_active`, `updated_by`, `notes`)
SELECT 60.00, 40.00, 1, @admin_id, 'Initial default cooperative/owner split'
FROM DUAL
WHERE @admin_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `collection_split_settings`);

SET @split_id := (SELECT `id` FROM `collection_split_settings` WHERE `is_active` = 1 ORDER BY `id` DESC LIMIT 1);
SET @cashier_id := COALESCE(
    (SELECT `id` FROM `users` WHERE `email` = 'cashier@altscollect.local' LIMIT 1),
    @admin_id
);

INSERT IGNORE INTO `collections` (
    `receipt_number`,
    `taxi_id`,
    `driver_id`,
    `collection_date`,
    `amount`,
    `split_setting_id`,
    `cooperative_percent_snapshot`,
    `owner_percent_snapshot`,
    `cooperative_share_amount`,
    `owner_share_amount`,
    `status`,
    `remarks`,
    `recorded_by`,
    `closed_at`,
    `closed_by`
)
SELECT
    v.`receipt_number`,
    t.`id`,
    d.`id`,
    CURDATE(),
    v.`amount`,
    @split_id,
    60.00,
    40.00,
    v.`coop_share`,
    v.`owner_share`,
    v.`status`,
    v.`remarks`,
    @cashier_id,
    CASE WHEN v.`status` = 'Closed' THEN NOW() ELSE NULL END,
    CASE WHEN v.`status` = 'Closed' THEN @cashier_id ELSE NULL END
FROM (
    SELECT 'RC-0001' AS `receipt_number`, 'TX-01' AS `taxi_number`, 'A. Bennett' AS `driver_name`, 2450.00 AS `amount`, 1470.00 AS `coop_share`, 980.00  AS `owner_share`, 'Open'   AS `status`, NULL                         AS `remarks`
    UNION ALL SELECT 'RC-0002', 'TX-03', 'D. Kim',     1980.00, 1188.00, 792.00,  'Closed', NULL
    UNION ALL SELECT 'RC-0003', 'TX-06', 'S. Wallace', 2210.00, 1326.00, 884.00,  'Open',   'Partial — balance tomorrow'
    UNION ALL SELECT 'RC-0004', 'TX-02', 'C. Ortega',  3120.00, 1872.00, 1248.00, 'Closed', NULL
    UNION ALL SELECT 'RC-0005', 'TX-05', 'T. Nguyen',  1740.00, 1044.00, 696.00,  'Open',   NULL
) v
INNER JOIN `taxis` t ON t.`taxi_number` = v.`taxi_number`
INNER JOIN `drivers` d ON d.`name` = v.`driver_name`
WHERE @split_id IS NOT NULL
  AND @cashier_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `collections`);

-- Historical sample collections for Weekly (7-day) & Monthly (6-month) analytics charts
INSERT IGNORE INTO `collections` (
    `receipt_number`,
    `taxi_id`,
    `driver_id`,
    `collection_date`,
    `amount`,
    `split_setting_id`,
    `cooperative_percent_snapshot`,
    `owner_percent_snapshot`,
    `cooperative_share_amount`,
    `owner_share_amount`,
    `status`,
    `remarks`,
    `recorded_by`,
    `closed_at`,
    `closed_by`
)
SELECT
    v.`receipt_number`,
    t.`id`,
    d.`id`,
    v.`col_date`,
    v.`amount`,
    @split_id,
    60.00,
    40.00,
    v.`coop_share`,
    v.`owner_share`,
    'Closed',
    v.`remarks`,
    @cashier_id,
    NOW(),
    @cashier_id
FROM (
    SELECT 'RC-HIST-01' AS `receipt_number`, 'TX-02' AS `taxi_number`, 'C. Ortega'  AS `driver_name`, DATE_SUB(CURDATE(), INTERVAL 1 DAY)   AS `col_date`, 8450.00  AS `amount`, 5070.00  AS `coop_share`, 3380.00  AS `owner_share`, 'Prior day settled batch'        AS `remarks`
    UNION ALL SELECT 'RC-HIST-02', 'TX-01', 'A. Bennett', DATE_SUB(CURDATE(), INTERVAL 2 DAY),   7920.00,  4752.00,  3168.00,  'Weekly route settlement'
    UNION ALL SELECT 'RC-HIST-03', 'TX-04', 'M. Adeyemi', DATE_SUB(CURDATE(), INTERVAL 3 DAY),   9140.00,  5484.00,  3656.00,  'Weekly route settlement'
    UNION ALL SELECT 'RC-HIST-04', 'TX-05', 'T. Nguyen',  DATE_SUB(CURDATE(), INTERVAL 4 DAY),   6880.00,  4128.00,  2752.00,  'Weekly route settlement'
    UNION ALL SELECT 'RC-HIST-05', 'TX-06', 'S. Wallace', DATE_SUB(CURDATE(), INTERVAL 5 DAY),   7510.00,  4506.00,  3004.00,  'Weekly route settlement'
    UNION ALL SELECT 'RC-HIST-06', 'TX-03', 'D. Kim',     DATE_SUB(CURDATE(), INTERVAL 1 MONTH), 42600.00, 25560.00, 17040.00, 'Prior month summary remittance'
    UNION ALL SELECT 'RC-HIST-07', 'TX-01', 'A. Bennett', DATE_SUB(CURDATE(), INTERVAL 2 MONTH), 38900.00, 23340.00, 15560.00, 'Historical monthly batch'
    UNION ALL SELECT 'RC-HIST-08', 'TX-02', 'C. Ortega',  DATE_SUB(CURDATE(), INTERVAL 3 MONTH), 35400.00, 21240.00, 14160.00, 'Historical monthly batch'
) v
INNER JOIN `taxis` t ON t.`taxi_number` = v.`taxi_number`
INNER JOIN `drivers` d ON d.`name` = v.`driver_name`
WHERE @split_id IS NOT NULL
  AND @cashier_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `collections` WHERE `collection_date` < CURDATE());

-- =============================================================================
-- Sample Financial Ledger Records (Phase 5 — Idempotent)
-- =============================================================================

SET @ops_id := COALESCE(
    (SELECT `id` FROM `users` WHERE `email` = 'ops@altscollect.local' LIMIT 1),
    @admin_id
);

INSERT IGNORE INTO `financial_records` (
    `record_date`,
    `reference_code`,
    `category`,
    `entry_type`,
    `amount`,
    `status`,
    `notes`,
    `recorded_by`,
    `posted_by`,
    `posted_at`
)
SELECT
    CURDATE(),
    v.`reference_code`,
    v.`category`,
    v.`entry_type`,
    v.`amount`,
    v.`status`,
    v.`notes`,
    @ops_id,
    CASE WHEN v.`status` = 'Posted' THEN @admin_id ELSE NULL END,
    CASE WHEN v.`status` = 'Posted' THEN NOW() ELSE NULL END
FROM (
    SELECT 'RC-9620'  AS `reference_code`, 'Fare collections'    AS `category`, 'income'  AS `entry_type`, 12450.00 AS `amount`, 'Posted'  AS `status`, 'Settled fare batch'           AS `notes`
    UNION ALL SELECT 'INV-2201', 'Fuel & lubricants',   'expense', 18200.00, 'Posted',  'Fleet fuel refill invoice'
    UNION ALL SELECT 'REM-1142', 'Bank remittance',     'income',  38500.00, 'Posted',  'Cooperative treasury deposit'
    UNION ALL SELECT 'WT-0918',  'Vehicle maintenance', 'expense', 26480.00, 'Pending', 'Transmission servicing quote'
    UNION ALL SELECT 'ADJ-0217', 'Driver commissions',  'expense',  9850.00, 'Posted',  'Weekly incentive payout'
    UNION ALL SELECT 'RC-9510',  'Fare collections',    'income',  11930.00, 'Posted',  'Prior route receipts'
) v
WHERE @ops_id IS NOT NULL
  AND @admin_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `financial_records`);
