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
use App\Models\User;

$env = strtolower((string) ($_ENV['APP_ENV'] ?? 'local'));
if (!in_array($env, ['local', 'development', 'testing'], true)) {
    fwrite(STDERR, "Refusing to run development seeder in APP_ENV='{$env}'.\n");
    exit(1);
}

$pdo   = Database::get();
$users = new User($pdo);

$adminUser = $users->findByEmail('admin@example.com');
$adminId   = $adminUser ? (int) $adminUser['id'] : null;

$seedAccounts = [
    [
        'name'      => 'AltsCollect Administrator',
        'username'  => 'admin',
        'email'     => 'admin@example.com',
        'password'  => 'password',
        'role'      => Roles::FLEET_ADMIN,
        'is_active' => 1,
    ],
    [
        'name'      => 'Operations Manager',
        'username'  => 'opsmanager',
        'email'     => 'ops@altscollect.local',
        'password'  => 'OpsPass123!',
        'role'      => Roles::OPERATIONS_MANAGER,
        'is_active' => 1,
    ],
    [
        'name'      => 'Frontdesk Cashier',
        'username'  => 'cashier01',
        'email'     => 'cashier@altscollect.local',
        'password'  => 'CashierPass123!',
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
        echo "Skipped existing user: {$account['username']} ({$account['email']})\n";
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

echo "Development seed complete.\n";
