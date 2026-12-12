<?php

use App\Core\Roles;
use App\Core\Vite;

/**
 * users/index.php — Fleet Administrator staff user management on the shared workspace sidebar.
 */
$staff       = $staff ?? [];
$counts      = $counts ?? ['total' => 0, 'active' => 0, 'admins' => 0, 'cashiers' => 0];
$roleLabels  = $roleLabels ?? Roles::labels();
$currentUser = $currentUser ?? [];
$flash       = $flash ?? null;
$errors      = $errors ?? [];
$old         = $old ?? [];
$currentId   = (int) ($currentUser['id'] ?? 0);
$adminName   = (string) ($currentUser['name'] ?? 'Administrator');
$adminRole   = (string) ($currentUser['role_label'] ?? Roles::label((string) ($currentUser['role'] ?? Roles::FLEET_ADMIN)));
$initials    = mb_strimwidth(str_replace(' ', '', $adminName), 0, 2) ?: 'AD';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Staff User Management · ALTSCOLLECT</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/users.css')) ?>">
</head>
<body>
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <!-- ============ Shared Sidebar ============ -->
        <aside class="sidebar" id="dashboard-sidebar" aria-label="Workspace navigation" data-nav-drawer>
            <div class="sidebar-top">
                <a class="brand" href="/dashboard#overview" aria-label="ALTSCOLLECT dashboard home">
                    <span class="brand-mark" aria-hidden="true">A</span>
                    ALTSCOLLECT
                </a>
                <button class="icon-btn icon-btn--light sidebar-close" type="button" aria-label="Close navigation menu" data-nav-close>
                    <?= icon('close') ?>
                </button>
            </div>

            <nav class="nav" aria-label="Workspace modules">
                <a class="nav-link" href="/dashboard#overview">
                    <?= icon('grid', 'nav-icon') ?>
                    Overview
                </a>

                <p class="nav-label">Menu</p>
                <a class="nav-link" href="/dashboard#taxi-management">
                    <?= icon('car', 'nav-icon') ?>
                    Taxi Management
                </a>
                <a class="nav-link" href="/dashboard#driver-management">
                    <?= icon('users', 'nav-icon') ?>
                    Driver Management
                </a>
                <a class="nav-link" href="/dashboard#owners">
                    <?= icon('building', 'nav-icon') ?>
                    Owners
                </a>
                <a class="nav-link" href="/dashboard#daily-collections">
                    <?= icon('banknote', 'nav-icon') ?>
                    Daily Collections
                </a>
                <a class="nav-link" href="/dashboard#financial-records">
                    <?= icon('wallet', 'nav-icon') ?>
                    Financial Records
                </a>
                <a class="nav-link" href="/dashboard#reports">
                    <?= icon('document', 'nav-icon') ?>
                    Reports
                </a>

                <p class="nav-label">System</p>
                <a class="nav-link" href="/dashboard#settings">
                    <?= icon('gear', 'nav-icon') ?>
                    Settings
                </a>
                <a class="nav-link is-active" href="/users" aria-current="page">
                    <?= icon('users', 'nav-icon') ?>
                    Staff Users
                    <span class="nav-count"><?= e((string) $counts['total']) ?></span>
                </a>
                <a class="nav-link" href="/cashierdashboard">
                    <?= icon('banknote', 'nav-icon') ?>
                    Cashier Desk
                </a>
                <a class="nav-link" href="/collections">
                    <?= icon('document', 'nav-icon') ?>
                    Collections History
                </a>
            </nav>

            <div class="sidebar-user">
                <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
                <span class="user-meta">
                    <strong><?= e($adminName) ?></strong>
                    <small><?= e($adminRole) ?></small>
                </span>
                <form class="logout-form" method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="icon-btn icon-btn--light" type="submit" aria-label="Sign out">
                        <?= icon('logout') ?>
                    </button>
                </form>
            </div>
        </aside>

        <!-- ============ Workspace ============ -->
        <div class="workspace">
            <header class="topbar">
                <div class="topbar-leading">
                    <button
                        class="icon-btn mobile-menu-btn"
                        type="button"
                        aria-label="Open navigation menu"
                        aria-expanded="false"
                        aria-controls="dashboard-sidebar"
                        data-nav-toggle
                    >
                        <?= icon('menu') ?>
                    </button>
                    <div class="topbar-title">
                        <h1>Staff User Management</h1>
                        <p class="topbar-date"><?= e(date('l, F j, Y')) ?></p>
                    </div>
                </div>

                <div class="topbar-actions">
                    <a class="btn btn--ghost" href="/dashboard">Back to Dashboard</a>
                    <button class="btn btn--primary" type="button" id="open-create-user">
                        <?= icon('plus') ?>
                        Add Staff Member
                    </button>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick navigation">
                <a class="quick-pill" href="/dashboard">Dashboard</a>
                <a class="quick-pill is-active" href="/users" aria-current="page">Staff Users</a>
                <a class="quick-pill" href="/cashierdashboard">Cashier Desk</a>
                <a class="quick-pill" href="/collections">Collections History</a>
            </nav>

            <main class="content">
                <?php if ($flash !== null): ?>
                    <div class="flash flash--<?= e($flash['type']) ?>" role="status">
                        <?= e($flash['text']) ?>
                    </div>
                <?php endif; ?>

                <div class="users-header">
                    <div class="users-header__copy">
                        <p class="eyebrow">Fleet Administrator Only</p>
                        <h2>System Staff Directory</h2>
                        <p>
                            Create, update, and activate or deactivate staff accounts. Public self-registration is disabled for security.
                        </p>
                    </div>
                </div>

                <section class="users-kpis" aria-label="Staff summary">
                    <article class="kpi-card">
                        <p class="kpi-card__label">Total Staff</p>
                        <p class="kpi-card__value"><?= e((string) $counts['total']) ?></p>
                        <p class="kpi-card__meta">Provisioned system accounts</p>
                    </article>
                    <article class="kpi-card">
                        <p class="kpi-card__label">Active Accounts</p>
                        <p class="kpi-card__value"><?= e((string) $counts['active']) ?></p>
                        <p class="kpi-card__meta">Permitted to sign in</p>
                    </article>
                    <article class="kpi-card">
                        <p class="kpi-card__label">Admins &amp; Ops Managers</p>
                        <p class="kpi-card__value"><?= e((string) $counts['admins']) ?></p>
                        <p class="kpi-card__meta">Fleet &amp; operations access</p>
                    </article>
                    <article class="kpi-card">
                        <p class="kpi-card__label">Cashiers</p>
                        <p class="kpi-card__value"><?= e((string) $counts['cashiers']) ?></p>
                        <p class="kpi-card__meta">Cashier desk &amp; remittances</p>
                    </article>
                </section>

                <section class="staff-panel" aria-labelledby="staff-directory-title">
                    <div class="staff-panel__head">
                        <h2 id="staff-directory-title">Staff Directory</h2>
                        <p class="staff-panel__hint">Roles determine backend route and API permissions across the system.</p>
                    </div>
                    <div class="table-scroll">
                        <table class="staff-table">
                            <thead>
                                <tr>
                                    <th>Staff Member</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staff as $member): ?>
                                    <?php
                                    $isSelf   = (int) $member['id'] === $currentId;
                                    $isActive = (bool) $member['is_active'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="staff-identity">
                                                <strong>
                                                    <?= e($member['name']) ?>
                                                    <?php if ($isSelf): ?>
                                                        (You)
                                                    <?php endif; ?>
                                                </strong>
                                                <span>@<?= e($member['username']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= e($member['email']) ?></td>
                                        <td>
                                            <span class="role-badge role-badge--<?= e($member['role']) ?>">
                                                <?= e($member['role_label']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-badge--<?= $isActive ? 'active' : 'inactive' ?>">
                                                <?= $isActive ? 'Active' : 'Deactivated' ?>
                                            </span>
                                        </td>
                                        <td><?= e((string) ($member['created_by_name'] ?? 'System / CLI')) ?></td>
                                        <td>
                                            <div class="row-actions">
                                                <button
                                                    type="button"
                                                    class="btn-secondary btn-sm js-edit-user"
                                                    data-id="<?= e((string) $member['id']) ?>"
                                                    data-name="<?= e($member['name']) ?>"
                                                    data-username="<?= e($member['username']) ?>"
                                                    data-email="<?= e($member['email']) ?>"
                                                    data-role="<?= e($member['role']) ?>"
                                                >
                                                    Edit
                                                </button>
                                                <form method="post" action="/users/<?= e((string) $member['id']) ?>/status">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                                                    <?php if ($isActive): ?>
                                                        <button
                                                            type="submit"
                                                            class="btn-danger-outline"
                                                            <?= $isSelf ? 'disabled title="You cannot deactivate your own active session"' : '' ?>
                                                        >
                                                            Deactivate
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" class="btn-success-outline">
                                                            Activate
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- Create Staff Modal -->
    <dialog class="staff-dialog" id="create-user-dialog" aria-labelledby="create-user-title">
        <form method="post" action="/users">
            <?= csrf_field() ?>
            <div class="dialog-head">
                <h3 id="create-user-title">Add Staff Member</h3>
                <button type="button" class="dialog-close" data-close-dialog="create-user-dialog" aria-label="Close modal">
                    <?= icon('close') ?>
                </button>
            </div>
            <div class="dialog-body">
                <div class="dialog-field">
                    <label for="create-name">Full Name</label>
                    <input id="create-name" name="name" type="text" required minlength="2" maxlength="120" value="<?= e((string) ($old['name'] ?? '')) ?>" placeholder="e.g. Maria Santos">
                </div>
                <div class="dialog-field">
                    <label for="create-username">Username</label>
                    <input id="create-username" name="username" type="text" required minlength="3" maxlength="100" pattern="[A-Za-z0-9_.-]+" value="<?= e((string) ($old['username'] ?? '')) ?>" placeholder="e.g. msantos">
                    <small>Letters, numbers, underscores, hyphens, or dots.</small>
                </div>
                <div class="dialog-field">
                    <label for="create-email">Email Address</label>
                    <input id="create-email" name="email" type="email" required maxlength="255" value="<?= e((string) ($old['email'] ?? '')) ?>" placeholder="e.g. msantos@altscollect.local">
                </div>
                <div class="dialog-field">
                    <label for="create-role">Role</label>
                    <select id="create-role" name="role" required>
                        <?php foreach ($roleLabels as $roleValue => $roleText): ?>
                            <option value="<?= e($roleValue) ?>"<?= ($old['role'] ?? Roles::CASHIER) === $roleValue ? ' selected' : '' ?>>
                                <?= e($roleText) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="dialog-field">
                    <label for="create-password">Initial Password</label>
                    <input id="create-password" name="password" type="password" required minlength="8" maxlength="128" placeholder="Minimum 8 characters">
                </div>
            </div>
            <div class="dialog-foot">
                <button type="button" class="btn-secondary" data-close-dialog="create-user-dialog">Cancel</button>
                <button type="submit" class="btn-primary">Create Account</button>
            </div>
        </form>
    </dialog>

    <!-- Edit Staff Modal -->
    <dialog class="staff-dialog" id="edit-user-dialog" aria-labelledby="edit-user-title">
        <form method="post" id="edit-user-form" action="/users/0/update">
            <?= csrf_field() ?>
            <div class="dialog-head">
                <h3 id="edit-user-title">Edit Staff Member</h3>
                <button type="button" class="dialog-close" data-close-dialog="edit-user-dialog" aria-label="Close modal">
                    <?= icon('close') ?>
                </button>
            </div>
            <div class="dialog-body">
                <div class="dialog-field">
                    <label for="edit-name">Full Name</label>
                    <input id="edit-name" name="name" type="text" required minlength="2" maxlength="120">
                </div>
                <div class="dialog-field">
                    <label for="edit-username">Username</label>
                    <input id="edit-username" name="username" type="text" required minlength="3" maxlength="100" pattern="[A-Za-z0-9_.-]+">
                </div>
                <div class="dialog-field">
                    <label for="edit-email">Email Address</label>
                    <input id="edit-email" name="email" type="email" required maxlength="255">
                </div>
                <div class="dialog-field">
                    <label for="edit-role">Role</label>
                    <select id="edit-role" name="role" required>
                        <?php foreach ($roleLabels as $roleValue => $roleText): ?>
                            <option value="<?= e($roleValue) ?>"><?= e($roleText) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="dialog-field">
                    <label for="edit-password">Reset Password (Optional)</label>
                    <input id="edit-password" name="password" type="password" minlength="8" maxlength="128" placeholder="Leave blank to keep existing password">
                </div>
            </div>
            <div class="dialog-foot">
                <button type="button" class="btn-secondary" data-close-dialog="edit-user-dialog">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </dialog>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
    <script>
        (function () {
            var createDialog = document.getElementById('create-user-dialog');
            var editDialog = document.getElementById('edit-user-dialog');
            var openCreateBtn = document.getElementById('open-create-user');

            if (openCreateBtn && createDialog && typeof createDialog.showModal === 'function') {
                openCreateBtn.addEventListener('click', function () {
                    createDialog.showModal();
                });
            }

            document.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = document.getElementById(btn.getAttribute('data-close-dialog'));
                    if (target && typeof target.close === 'function') {
                        target.close();
                    }
                });
            });

            document.querySelectorAll('.js-edit-user').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!editDialog || typeof editDialog.showModal !== 'function') {
                        return;
                    }
                    var id = btn.getAttribute('data-id');
                    document.getElementById('edit-user-form').action = '/users/' + id + '/update';
                    document.getElementById('edit-name').value = btn.getAttribute('data-name') || '';
                    document.getElementById('edit-username').value = btn.getAttribute('data-username') || '';
                    document.getElementById('edit-email').value = btn.getAttribute('data-email') || '';
                    document.getElementById('edit-role').value = btn.getAttribute('data-role') || '';
                    document.getElementById('edit-password').value = '';
                    editDialog.showModal();
                });
            });
        })();
    </script>
</body>
</html>
