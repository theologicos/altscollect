<?php

declare(strict_types=1);

namespace App\Core;

final class Roles
{
    public const FLEET_ADMIN        = 'fleet_administrator';
    public const OPERATIONS_MANAGER = 'operations_manager';
    public const CASHIER            = 'cashier';

    /** @var list<string> */
    public const ALL = [
        self::FLEET_ADMIN,
        self::OPERATIONS_MANAGER,
        self::CASHIER,
    ];

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::FLEET_ADMIN        => 'Fleet Administrator',
            self::OPERATIONS_MANAGER => 'Operations Manager',
            self::CASHIER            => 'Cashier',
        ];
    }

    public static function label(string $role): string
    {
        return self::labels()[$role] ?? ucfirst(str_replace('_', ' ', $role));
    }

    public static function isValid(string $role): bool
    {
        return in_array($role, self::ALL, true);
    }

    public static function isAdmin(string $role): bool
    {
        return $role === self::FLEET_ADMIN;
    }

    public static function homePath(string $role): string
    {
        return match ($role) {
            self::CASHIER => '/cashierdashboard',
            default       => '/dashboard',
        };
    }

    public static function csv(): string
    {
        return implode(',', self::ALL);
    }
}
