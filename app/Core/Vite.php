<?php

namespace App\Core;

use RuntimeException;

class Vite
{
    public static function asset(string $entry): string
    {
        $manifestPath = BASE_PATH . '/public/build/.vite/manifest.json';

        $manifest = json_decode(file_get_contents($manifestPath), true);

        if (!isset($manifest[$entry]['file']))
            throw new RuntimeException("Vite entry not found: {$entry}");

        $file = $manifest[$entry]['file'];

        return '/build/' . $file;
    }
}
