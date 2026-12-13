<?php

declare(strict_types=1);

require_once __DIR__ . '/TestHarness.php';

$suiteFiles = glob(__DIR__ . '/*Test.php') ?: [];
sort($suiteFiles);

$filter = $argv[1] ?? '';
$passed = 0;
$failed = 0;

foreach ($suiteFiles as $file) {
    $tests = require $file;
    if (!is_array($tests)) {
        continue;
    }

    foreach ($tests as $name => $fn) {
        if ($filter !== '' && !str_contains($name, $filter) && !str_contains(basename($file), $filter)) {
            continue;
        }

        try {
            $fn();
            $passed++;
            echo "[PASS] {$name}\n";
        } catch (Throwable $e) {
            $failed++;
            echo "[FAIL] {$name}\n";
            echo "       " . $e->getMessage() . "\n";
        }
    }
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
