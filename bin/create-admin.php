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

$options = getopt('', ['name:', 'username:', 'email:', 'password:', 'help']);

if (isset($options['help'])) {
    echo "Usage: php bin/create-admin.php --name=\"Admin Name\" --username=admin2 --email=admin2@altscollect.local --password=\"Secret123!\"\n";
    exit(0);
}

$prompt = static function (string $label): string {
    fwrite(STDOUT, $label);
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
};

$name     = trim((string) ($options['name'] ?? '')) ?: $prompt('Full Name: ');
$username = trim((string) ($options['username'] ?? '')) ?: $prompt('Username: ');
$email    = strtolower(trim((string) ($options['email'] ?? '')) ?: $prompt('Email: '));
$password = (string) ($options['password'] ?? '') ?: $prompt('Password (min 8 chars): ');

$errors = [];
if ($name === '' || mb_strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters.';
}
if ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) {
    $errors[] = 'Username must be 3-100 characters (letters, numbers, _, ., -).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Valid email address is required.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}

if ($errors !== []) {
    fwrite(STDERR, "Validation failed:\n - " . implode("\n - ", $errors) . "\n");
    exit(1);
}

$pdo   = Database::get();
$users = new User($pdo);

if ($users->findByEmail($email) !== null) {
    fwrite(STDERR, "Error: A user with email '{$email}' already exists.\n");
    exit(1);
}

if ($users->findByUsername($username) !== null) {
    fwrite(STDERR, "Error: A user with username '{$username}' already exists.\n");
    exit(1);
}

$created = $users->createAndFetch([
    'name'       => $name,
    'username'   => $username,
    'email'      => $email,
    'password'   => password_hash($password, PASSWORD_DEFAULT),
    'role'       => Roles::FLEET_ADMIN,
    'is_active'  => 1,
    'created_by' => null,
]);

if ($created === null) {
    fwrite(STDERR, "Error: Failed to create administrator account.\n");
    exit(1);
}

fwrite(STDOUT, "Created Fleet Administrator #{$created['id']} ({$created['username']} / {$created['email']}).\n");
