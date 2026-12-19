<?php

$envPath = BASE_PATH . '/.env';

if (!file_exists($envPath)) {
    return;
}

$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

if ($lines === false) {
    return;
}

foreach ($lines as $line) {
    $trimmed = trim($line);

    if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
        continue;
    }

    [$key, $value] = explode('=', $trimmed, 2);
    $key = trim($key);
    $value = trim($value);

    if (strlen($value) >= 2) {
        $first = $value[0];
        $last = $value[strlen($value) - 1];
        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
            $value = substr($value, 1, -1);
        }
    }

    if ($key !== '') {
        $_ENV[$key] = $value;
    }
}

$appTimezone = trim((string) ($_ENV['APP_TIMEZONE'] ?? 'Asia/Manila'));
if ($appTimezone !== '') {
    @date_default_timezone_set($appTimezone);
}
