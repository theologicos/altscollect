<?php

namespace App\Core;

class Vite
{
    public static function asset(string $entry): string
    {
        $manifestPath = BASE_PATH . '/public/build/.vite/manifest.json';

        $manifest = json_decode(file_get_contents($manifestPath), true);

        $file = $manifest[$entry]['file'];

        return '/build/' . $file;
    }
}
