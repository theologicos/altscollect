<?php

namespace App\Core;

use RuntimeException;

class Vite
{
    private static ?array $manifest = null;

    public static function isDev(): bool
    {
        return self::devUrl() !== null;
    }

    public static function devClient(): string
    {
        $url = self::devUrl();

        if ($url === null) {
            return '';
        }

        $src = htmlspecialchars($url . '/@vite/client', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<script type="module" src="' . $src . '"></script>';
    }

    public static function asset(string $entry): string
    {
        $devUrl = self::devUrl();
        if ($devUrl !== null) {
            return $devUrl . '/' . ltrim($entry, '/');
        }

        $manifest = self::manifest();

        if (!isset($manifest[$entry]['file'])) {
            throw new RuntimeException("Vite entry not found: {$entry}");
        }

        return '/build/' . $manifest[$entry]['file'];
    }

    private static function devUrl(): ?string
    {
        $hotFile = BASE_PATH . '/public/hot';

        if (!is_file($hotFile)) {
            return null;
        }

        $url = trim((string) file_get_contents($hotFile));

        return $url !== '' ? rtrim($url, '/') : null;
    }

    private static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        $manifestPath = BASE_PATH . '/public/build/.vite/manifest.json';

        if (!is_file($manifestPath)) {
            throw new RuntimeException(
                "Vite build manifest not found at {$manifestPath}. Run 'npm install && npm run build' or 'npm run dev'."
            );
        }

        $decoded = json_decode((string) file_get_contents($manifestPath), true);

        if (!is_array($decoded)) {
            throw new RuntimeException("Invalid Vite build manifest at {$manifestPath}.");
        }

        self::$manifest = $decoded;

        return self::$manifest;
    }
}
