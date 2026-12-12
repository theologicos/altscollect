<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI access only.\n");
}

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';

use App\Core\Database;
use App\Core\Roles;
use App\Models\Collection;
use App\Models\Driver;
use App\Models\FinancialRecord;
use App\Models\Owner;
use App\Models\SplitSetting;
use App\Models\Taxi;
use App\Models\User;

$env = strtolower((string) ($_ENV['APP_ENV'] ?? 'local'));
if (!in_array($env, ['local', 'development', 'testing'], true)) {
    fwrite(STDERR, "Refusing to run development seeder in APP_ENV='{$env}'.\n");
    exit(1);
}

$pdo   = Database::get();
$users = new User($pdo);

$resetPasswords = in_array('--reset-passwords', $argv ?? [], true);

$adminUser = $users->findByEmail('admin@example.com');
$adminId   = $adminUser ? (int) $adminUser['id'] : null;

$seedAccounts = [
    [
        'name'      => 'AltsCollect Administrator',
        'username'  => 'admin',
        'email'     => 'admin@example.com',
        'password'  => 'pass1234',
        'role'      => Roles::FLEET_ADMIN,
        'is_active' => 1,
    ],
    [
        'name'      => 'Operations Manager',
        'username'  => 'opsmanager',
        'email'     => 'ops@altscollect.local',
        'password'  => 'pass1234',
        'role'      => Roles::OPERATIONS_MANAGER,
        'is_active' => 1,
    ],
    [
        'name'      => 'Frontdesk Cashier',
        'username'  => 'cashier01',
        'email'     => 'cashier@altscollect.local',
        'password'  => 'pass1234',
        'role'      => Roles::CASHIER,
        'is_active' => 1,
    ],
];

foreach ($seedAccounts as $account) {
    $existing = $users->findByEmail($account['email']) ?? $users->findByUsername($account['username']);
    if ($existing !== null) {
        if ($account['email'] === 'admin@example.com' && $adminId === null) {
            $adminId = (int) $existing['id'];
        }

        // Migration 002 inserts admin@example.com with legacy 'password'; upgrade it cleanly.
        $hasLegacyAdminPass = $account['email'] === 'admin@example.com'
            && password_verify('password', (string) ($existing['password'] ?? ''));

        if ($resetPasswords || $hasLegacyAdminPass) {
            $updated = $users->update((int) $existing['id'], [
                'password'  => password_hash($account['password'], PASSWORD_DEFAULT),
                'is_active' => 1,
            ]);
            if (!$updated) {
                fwrite(STDERR, "Failed to update password for {$account['email']}\n");
                exit(1);
            }
            echo "Updated password for existing user: {$account['username']} ({$account['email']})\n";
        } else {
            echo "Skipped existing user: {$account['username']} ({$account['email']})\n";
        }
        continue;
    }

    $created = $users->createAndFetch([
        'name'       => $account['name'],
        'username'   => $account['username'],
        'email'      => $account['email'],
        'password'   => password_hash($account['password'], PASSWORD_DEFAULT),
        'role'       => $account['role'],
        'is_active'  => $account['is_active'],
        'created_by' => $adminId,
    ]);

    if ($created === null) {
        fwrite(STDERR, "Failed to seed {$account['email']}\n");
        exit(1);
    }

    if ($account['email'] === 'admin@example.com') {
        $adminId = (int) $created['id'];
    }

    echo "Seeded {$created['role']}: {$created['username']} ({$created['email']})\n";
}

$owners  = new Owner($pdo);
$taxis   = new Taxi($pdo);
$drivers = new Driver($pdo);

$seedOwners = [
    ['name' => 'Rivera Transport', 'contact_number' => '+1 (555) 0102', 'address' => '210 Katipunan Ave., Quezon City'],
    ['name' => 'Delgado Holdings', 'contact_number' => '+1 (555) 0114', 'address' => '45 Shaw Blvd., Pasig'],
    ['name' => 'Santos Fleet',     'contact_number' => '+1 (555) 0126', 'address' => '9 Taft Ave., Manila'],
    ['name' => 'Mercado Transit',  'contact_number' => '+1 (555) 0138', 'address' => '61 Ayala Ave., Makati'],
    ['name' => 'Cruz Mobility',    'contact_number' => '+1 (555) 0149', 'address' => '17 Ortigas Ave., San Juan'],
];

$ownerMap = [];
foreach ($seedOwners as $row) {
    $existing = $owners->findByName($row['name']);
    if ($existing !== null) {
        $ownerMap[$row['name']] = (int) $existing['id'];
        echo "Skipped existing owner: {$row['name']}\n";
        continue;
    }

    $created = $owners->createAndFetch($row);
    if ($created === null) {
        fwrite(STDERR, "Failed to seed owner {$row['name']}\n");
        exit(1);
    }
    $ownerMap[$row['name']] = (int) $created['id'];
    echo "Seeded owner: {$created['name']}\n";
}

$seedTaxis = [
    ['taxi_number' => 'TX-01', 'plate_number' => 'GDX-2841', 'owner' => 'Rivera Transport'],
    ['taxi_number' => 'TX-02', 'plate_number' => 'GDX-1102', 'owner' => 'Santos Fleet'],
    ['taxi_number' => 'TX-03', 'plate_number' => 'MKT-9034', 'owner' => 'Delgado Holdings'],
    ['taxi_number' => 'TX-04', 'plate_number' => 'KLM-5527', 'owner' => 'Mercado Transit'],
    ['taxi_number' => 'TX-05', 'plate_number' => 'PZT-1188', 'owner' => 'Rivera Transport'],
    ['taxi_number' => 'TX-06', 'plate_number' => 'HNR-7310', 'owner' => 'Delgado Holdings'],
];

foreach ($seedTaxis as $row) {
    $existing = $taxis->findByTaxiNumber($row['taxi_number']) ?? $taxis->findByPlateNumber($row['plate_number']);
    if ($existing !== null) {
        echo "Skipped existing taxi: {$row['taxi_number']}\n";
        continue;
    }

    $created = $taxis->createAndFetch([
        'taxi_number'  => $row['taxi_number'],
        'plate_number' => $row['plate_number'],
        'owner_id'     => $ownerMap[$row['owner']],
    ]);
    if ($created === null) {
        fwrite(STDERR, "Failed to seed taxi {$row['taxi_number']}\n");
        exit(1);
    }
    echo "Seeded taxi: {$created['taxi_number']} ({$created['plate_number']})\n";
}

$seedDrivers = [
    ['name' => 'A. Bennett', 'contact_number' => '555-0142', 'address' => '14 Mabini St., Quezon City',    'application_date' => '2019-03-12'],
    ['name' => 'C. Ortega',  'contact_number' => '555-0177', 'address' => '8 Rizal Ave., Manila',          'application_date' => '2021-06-03'],
    ['name' => 'D. Kim',     'contact_number' => '555-0129', 'address' => '27 Luna St., Pasig',            'application_date' => '2023-01-18'],
    ['name' => 'M. Adeyemi', 'contact_number' => '555-0186', 'address' => '5 Bonifacio Rd., Makati',       'application_date' => '2016-09-09'],
    ['name' => 'S. Wallace', 'contact_number' => '555-0163', 'address' => '102 Aguinaldo Hwy., Cavite',    'application_date' => '2020-02-22'],
    ['name' => 'T. Nguyen',  'contact_number' => '555-0191', 'address' => '33 Del Pilar St., Mandaluyong', 'application_date' => '2024-11-04'],
];

foreach ($seedDrivers as $row) {
    $existing = $drivers->findByNameAndContact($row['name'], $row['contact_number']);
    if ($existing !== null) {
        echo "Skipped existing driver: {$row['name']}\n";
        continue;
    }

    $created = $drivers->createAndFetch($row);
    if ($created === null) {
        fwrite(STDERR, "Failed to seed driver {$row['name']}\n");
        exit(1);
    }
    echo "Seeded driver: {$created['name']}\n";
}

$splits      = new SplitSetting($pdo);
$collections = new Collection($pdo);

if ($splits->getActive() === null && $adminId !== null) {
    $splits->updateActiveSplit('60.00', '40.00', $adminId, 'Initial default cooperative/owner split');
    echo "Seeded default split setting: 60.00% cooperative / 40.00% owner\n";
} else {
    echo "Skipped existing split setting\n";
}

$cashierUser = $users->findByEmail('cashier@altscollect.local');
$recorderId  = $cashierUser ? (int) $cashierUser['id'] : $adminId;

$taxiByNum = [];
foreach ($taxis->findAllWithOwner() as $t) {
    $taxiByNum[$t['taxi_number']] = $t['id'];
}
$driverByName = [];
foreach ($drivers->findAllOrdered() as $d) {
    $driverByName[$d['name']] = $d['id'];
}

$existingCollections = (int) $pdo->query('SELECT COUNT(*) FROM collections')->fetchColumn();
if ($existingCollections === 0 && $recorderId !== null) {
    $today          = date('Y-m-d');
    $sampleReceipts = [
        ['taxi' => 'TX-01', 'driver' => 'A. Bennett', 'amount' => '2450.00', 'status' => 'Open',   'remarks' => ''],
        ['taxi' => 'TX-03', 'driver' => 'D. Kim',     'amount' => '1980.00', 'status' => 'Closed', 'remarks' => ''],
        ['taxi' => 'TX-06', 'driver' => 'S. Wallace', 'amount' => '2210.00', 'status' => 'Open',   'remarks' => 'Partial — balance tomorrow'],
        ['taxi' => 'TX-02', 'driver' => 'C. Ortega',  'amount' => '3120.00', 'status' => 'Closed', 'remarks' => ''],
        ['taxi' => 'TX-05', 'driver' => 'T. Nguyen',  'amount' => '1740.00', 'status' => 'Open',   'remarks' => ''],
    ];

    foreach ($sampleReceipts as $item) {
        if (!isset($taxiByNum[$item['taxi']], $driverByName[$item['driver']])) {
            continue;
        }
        $created = $collections->createWithActiveSplit([
            'taxi_id'         => $taxiByNum[$item['taxi']],
            'driver_id'       => $driverByName[$item['driver']],
            'collection_date' => $today,
            'amount'          => $item['amount'],
            'status'          => $item['status'],
            'remarks'         => $item['remarks'],
        ], $recorderId);
        echo "Seeded collection {$created['receipt_number']}: {$item['driver']} ({$item['taxi']}) PHP {$item['amount']} [{$item['status']}]\n";
    }
} else {
    echo "Skipped existing today collections ({$existingCollections} rows)\n";
}

$existingHistorical = (int) $pdo->query('SELECT COUNT(*) FROM collections WHERE collection_date < CURDATE()')->fetchColumn();
if ($existingHistorical === 0 && $recorderId !== null) {
    $todayDt    = new DateTimeImmutable('today');
    $histSpec   = [
        ['offset' => '-1 day',    'taxi' => 'TX-02', 'driver' => 'C. Ortega',  'amount' => '8450.00',  'remarks' => 'Prior day settled batch'],
        ['offset' => '-2 days',   'taxi' => 'TX-01', 'driver' => 'A. Bennett', 'amount' => '7920.00',  'remarks' => 'Weekly route settlement'],
        ['offset' => '-3 days',   'taxi' => 'TX-04', 'driver' => 'M. Adeyemi', 'amount' => '9140.00',  'remarks' => 'Weekly route settlement'],
        ['offset' => '-4 days',   'taxi' => 'TX-05', 'driver' => 'T. Nguyen',  'amount' => '6880.00',  'remarks' => 'Weekly route settlement'],
        ['offset' => '-5 days',   'taxi' => 'TX-06', 'driver' => 'S. Wallace', 'amount' => '7510.00',  'remarks' => 'Weekly route settlement'],
        ['offset' => '-1 month',  'taxi' => 'TX-03', 'driver' => 'D. Kim',     'amount' => '42600.00', 'remarks' => 'Prior month summary remittance'],
        ['offset' => '-2 months', 'taxi' => 'TX-01', 'driver' => 'A. Bennett', 'amount' => '38900.00', 'remarks' => 'Historical monthly batch'],
        ['offset' => '-3 months', 'taxi' => 'TX-02', 'driver' => 'C. Ortega',  'amount' => '35400.00', 'remarks' => 'Historical monthly batch'],
    ];

    foreach ($histSpec as $item) {
        if (!isset($taxiByNum[$item['taxi']], $driverByName[$item['driver']])) {
            continue;
        }
        $histDate = $todayDt->modify($item['offset'])->format('Y-m-d');
        $created  = $collections->createWithActiveSplit([
            'taxi_id'         => $taxiByNum[$item['taxi']],
            'driver_id'       => $driverByName[$item['driver']],
            'collection_date' => $histDate,
            'amount'          => $item['amount'],
            'status'          => 'Closed',
            'remarks'         => $item['remarks'],
        ], $recorderId);
        echo "Seeded historical collection {$created['receipt_number']} ({$histDate}): PHP {$item['amount']} [Closed]\n";
    }
} else {
    echo "Skipped existing historical collections ({$existingHistorical} rows)\n";
}

$financials       = new FinancialRecord($pdo);
$opsUser          = $users->findByEmail('ops@altscollect.local');
$finRecorderId    = $opsUser ? (int) $opsUser['id'] : $adminId;
$existingFinCount = (int) $pdo->query('SELECT COUNT(*) FROM financial_records')->fetchColumn();

if ($existingFinCount === 0 && $finRecorderId !== null && $adminId !== null) {
    $today       = date('Y-m-d');
    $sampleLedg  = [
        ['ref' => 'RC-9620',  'cat' => 'Fare collections',    'type' => 'income',  'amount' => '12450.00', 'status' => 'Posted',  'notes' => 'Settled fare batch'],
        ['ref' => 'INV-2201', 'cat' => 'Fuel & lubricants',   'type' => 'expense', 'amount' => '18200.00', 'status' => 'Posted',  'notes' => 'Fleet fuel refill invoice'],
        ['ref' => 'REM-1142', 'cat' => 'Bank remittance',     'type' => 'income',  'amount' => '38500.00', 'status' => 'Posted',  'notes' => 'Cooperative treasury deposit'],
        ['ref' => 'WT-0918',  'cat' => 'Vehicle maintenance', 'type' => 'expense', 'amount' => '26480.00', 'status' => 'Pending', 'notes' => 'Transmission servicing quote'],
        ['ref' => 'ADJ-0217', 'cat' => 'Driver commissions',  'type' => 'expense', 'amount' => '9850.00',  'status' => 'Posted',  'notes' => 'Weekly incentive payout'],
        ['ref' => 'RC-9510',  'cat' => 'Fare collections',    'type' => 'income',  'amount' => '11930.00', 'status' => 'Posted',  'notes' => 'Prior route receipts'],
    ];

    foreach ($sampleLedg as $row) {
        if ($financials->findByReferenceCode($row['ref']) !== null) {
            continue;
        }
        $isPosted = $row['status'] === 'Posted';
        $created  = $financials->createAndFetch([
            'record_date'    => $today,
            'reference_code' => $row['ref'],
            'category'       => $row['cat'],
            'entry_type'     => $row['type'],
            'amount'         => $row['amount'],
            'status'         => $row['status'],
            'notes'          => $row['notes'],
            'recorded_by'    => $finRecorderId,
            'posted_by'      => $isPosted ? $adminId : null,
            'posted_at'      => $isPosted ? date('Y-m-d H:i:s') : null,
        ]);
        echo "Seeded financial record {$created['reference_code']}: {$created['entry_type']} {$created['amount']} [{$created['status']}]\n";
    }
} else {
    echo "Skipped existing financial records ({$existingFinCount} rows)\n";
}

echo "Development seed complete.\n";
