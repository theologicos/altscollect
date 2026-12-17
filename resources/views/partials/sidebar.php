<?php

use App\Core\Roles;

/**
 * Shared role-aware sidebar partial across all authenticated workspaces.
 *
 * Expected variables:
 *   $activePage     — 'dashboard' | 'users' | 'cashierdashboard' | 'collections' | 'profile'
 *   $sidebarProfile — ['name' => string, 'role' => string, 'role_label' => string, 'initials' => string]
 *   $sidebarCounts  — optional badge counts ['taxis' => ..., 'drivers' => ..., 'owners' => ..., 'collections' => ..., 'users' => ...]
 *   $sidebarId      — optional DOM id (default 'app-sidebar')
 */
$activePage     = $activePage ?? 'dashboard';
$sidebarId      = $sidebarId ?? 'app-sidebar';
$sidebarProfile = $sidebarProfile ?? [];
$sidebarCounts  = $sidebarCounts ?? [];

$role      = (string) ($sidebarProfile['role'] ?? Roles::CASHIER);
$name      = (string) ($sidebarProfile['name'] ?? 'Staff Member');
$roleLabel = (string) ($sidebarProfile['role_label'] ?? Roles::label($role));
$initials  = (string) ($sidebarProfile['initials'] ?? (mb_strimwidth(str_replace(' ', '', $name), 0, 2) ?: 'ST'));

$isAdmin            = Roles::isAdmin($role);
$canAccessDashboard = in_array($role, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER], true);
$canAccessCashier   = $role === Roles::CASHIER;

$onDash   = $activePage === 'dashboard';
$dashBase = $onDash ? '' : '/dashboard';
$brandUrl = $canAccessDashboard ? ($dashBase . '#overview') : '/cashierdashboard';

$menuItems = [
    ['id' => 'taxi-management',   'label' => 'Taxi Management',   'icon' => 'car',      'count' => (string) ($sidebarCounts['taxis'] ?? '')],
    ['id' => 'driver-management', 'label' => 'Driver Management', 'icon' => 'users',    'count' => (string) ($sidebarCounts['drivers'] ?? '')],
    ['id' => 'owners',            'label' => 'Owners',            'icon' => 'building', 'count' => (string) ($sidebarCounts['owners'] ?? '')],
    ['id' => 'daily-collections', 'label' => 'Daily Collections', 'icon' => 'banknote', 'count' => (string) ($sidebarCounts['collections'] ?? '')],
    ['id' => 'financial-records', 'label' => 'Financial Records', 'icon' => 'wallet',   'count' => ''],
    ['id' => 'reports',           'label' => 'Reports',           'icon' => 'document', 'count' => ''],
];
?>
<aside class="sidebar" id="<?= e($sidebarId) ?>" aria-label="Workspace navigation" data-nav-drawer>
    <div class="sidebar-top">
        <a class="brand" href="<?= e($brandUrl) ?>" aria-label="ALTSCOLLECT home">
            <span class="brand-mark" aria-hidden="true">A</span>
            <?php if ($canAccessCashier && !$canAccessDashboard): ?>
                <span class="brand-text">
                    ALTSCOLLECT
                    <small>Collections desk</small>
                </span>
            <?php else: ?>
                ALTSCOLLECT
            <?php endif; ?>
        </a>
        <button class="icon-btn icon-btn--light sidebar-close" type="button" aria-label="Close navigation menu" data-nav-close>
            <?= icon('close') ?>
        </button>
    </div>

    <nav class="nav" aria-label="Workspace modules">
        <?php if ($canAccessDashboard): ?>
            <a class="nav-link<?= $onDash ? ' is-active' : '' ?>" href="<?= e($dashBase) ?>#overview"<?= $onDash ? ' aria-current="page"' : '' ?>>
                <?= icon('grid', 'nav-icon') ?>
                Overview
            </a>

            <p class="nav-label">Menu</p>
            <?php foreach ($menuItems as $item): ?>
                <a class="nav-link" href="<?= e($dashBase) ?>#<?= e($item['id']) ?>">
                    <?= icon($item['icon'], 'nav-icon') ?>
                    <?= e($item['label']) ?>
                    <?php if ($item['count'] !== ''): ?>
                        <span class="nav-count"><?= e($item['count']) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>

        <p class="nav-label"><?= $canAccessCashier ? 'Cashier' : 'Collections' ?></p>
        <?php if ($canAccessCashier): ?>
            <a class="nav-link<?= $activePage === 'cashierdashboard' ? ' is-active' : '' ?>" href="/cashierdashboard"<?= $activePage === 'cashierdashboard' ? ' aria-current="page"' : '' ?>>
                <?= icon('banknote', 'nav-icon') ?>
                Cashier Desk
            </a>
        <?php endif; ?>
        <a class="nav-link<?= $activePage === 'collections' ? ' is-active' : '' ?>" href="/collections"<?= $activePage === 'collections' ? ' aria-current="page"' : '' ?>>
            <?= icon('document', 'nav-icon') ?>
            Collections History
        </a>

        <p class="nav-label">System</p>
        <?php if ($canAccessDashboard): ?>
            <a class="nav-link" href="<?= e($dashBase) ?>#settings">
                <?= icon('gear', 'nav-icon') ?>
                Settings
            </a>
        <?php else: ?>
            <a class="nav-link<?= $activePage === 'profile' ? ' is-active' : '' ?>" href="/profile"<?= $activePage === 'profile' ? ' aria-current="page"' : '' ?>>
                <?= icon('gear', 'nav-icon') ?>
                Account Settings
            </a>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
            <a class="nav-link<?= $activePage === 'users' ? ' is-active' : '' ?>" href="/users"<?= $activePage === 'users' ? ' aria-current="page"' : '' ?>>
                <?= icon('users', 'nav-icon') ?>
                Staff Users
                <?php if (!empty($sidebarCounts['users'])): ?>
                    <span class="nav-count"><?= e((string) $sidebarCounts['users']) ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
        <a class="nav-link" href="/team">
            <?= icon('users', 'nav-icon') ?>
            Development Team
        </a>
    </nav>

    <div class="sidebar-user">
        <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
        <span class="user-meta">
            <strong><?= e($name) ?></strong>
            <small><?= e($roleLabel) ?></small>
        </span>
        <form class="logout-form" method="post" action="/logout">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--light" type="submit" aria-label="Sign out">
                <?= icon('logout') ?>
            </button>
        </form>
    </div>
</aside>
