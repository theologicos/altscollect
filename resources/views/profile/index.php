<?php

use App\Core\Vite;

/**
 * profile/index.php — authenticated staff self-profile and password settings UI.
 */
$todayLabel         = $todayLabel ?? date('l, F j, Y');
$flash              = $flash ?? null;
$profile            = $profile ?? ['name' => 'Staff Member', 'username' => '', 'email' => '', 'role' => '', 'role_label' => ''];
$sidebarProfile     = $sidebarProfile ?? [];
$canAccessDashboard = $canAccessDashboard ?? false;
$canAccessCashier   = $canAccessCashier ?? false;
$backHref           = $canAccessDashboard ? '/dashboard' : '/cashierdashboard';
$backLabel          = $canAccessDashboard ? 'Back to Dashboard' : 'Back to Cashier Desk';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Account Settings · ALTSCOLLECT</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/dashboard.css')) ?>">
</head>
<body class="profile-page">
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <!-- ============ Shared Sidebar ============ -->
        <?php
        $activePage = 'profile';
        $sidebarId  = 'app-sidebar';
        require VIEWS_PATH . '/partials/sidebar.php';
        ?>

        <!-- ============ Workspace ============ -->
        <div class="workspace">
            <header class="topbar">
                <div class="topbar-leading">
                    <button
                        class="icon-btn mobile-menu-btn"
                        type="button"
                        aria-label="Open navigation menu"
                        aria-expanded="false"
                        aria-controls="app-sidebar"
                        data-nav-toggle
                    >
                        <?= icon('menu') ?>
                    </button>
                    <div class="topbar-title">
                        <h1>Account Settings</h1>
                        <p class="topbar-date"><?= e($todayLabel) ?></p>
                    </div>
                </div>

                <div class="topbar-actions">
                    <a class="btn btn--ghost" href="<?= e($backHref) ?>"><?= e($backLabel) ?></a>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick navigation">
                <?php if ($canAccessDashboard): ?>
                    <a class="quick-pill" href="/dashboard">Dashboard</a>
                <?php endif; ?>
                <?php if ($canAccessCashier): ?>
                    <a class="quick-pill" href="/cashierdashboard">Cashier Desk</a>
                <?php endif; ?>
                <a class="quick-pill" href="/collections">Collections History</a>
                <a class="quick-pill is-active" href="/profile" aria-current="page">Account Settings</a>
            </nav>

            <main class="content">
                <?php if ($flash !== null): ?>
                    <div class="flash flash--<?= e((string) $flash['type']) ?>" role="status">
                        <?= e((string) $flash['text']) ?>
                    </div>
                <?php endif; ?>

                <section class="module" aria-labelledby="profile-settings-title">
                    <div class="module-head">
                        <div>
                            <h2 id="profile-settings-title">Profile &amp; Account Security</h2>
                            <p class="module-sub">Update your display details, username, email, and sign-in password.</p>
                        </div>
                    </div>

                    <div class="settings-grid">
                        <form class="settings-card settings-card--wide" method="post" action="/profile">
                            <?= csrf_field() ?>
                            <fieldset>
                                <legend>Profile</legend>
                                <p class="settings-sub">Shown on receipts, collection records, and activity logs.</p>
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="profile-full-name">Full name</label>
                                        <input id="profile-full-name" name="full_name" type="text" required minlength="2" maxlength="120" value="<?= e((string) $profile['name']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="profile-email">Email address</label>
                                        <input id="profile-email" name="email" type="email" required maxlength="255" value="<?= e((string) $profile['email']) ?>" autocomplete="email">
                                    </div>
                                    <div class="field">
                                        <label for="profile-username">Username</label>
                                        <input id="profile-username" name="username" type="text" required minlength="3" maxlength="100" pattern="[A-Za-z0-9_.-]+" value="<?= e((string) $profile['username']) ?>" autocomplete="username">
                                    </div>
                                    <div class="field">
                                        <label for="profile-role">Role</label>
                                        <input id="profile-role" type="text" value="<?= e((string) ($profile['role_label'] ?: $profile['role'])) ?>" readonly aria-readonly="true" title="Assigned by Fleet Administrator">
                                    </div>
                                </div>
                                <div class="settings-actions">
                                    <button class="btn btn--primary" type="submit">Save changes</button>
                                </div>
                            </fieldset>
                        </form>

                        <form class="settings-card settings-card--wide" method="post" action="/profile/password">
                            <?= csrf_field() ?>
                            <fieldset>
                                <legend>Security</legend>
                                <p class="settings-sub">Choose a strong password with at least 8 characters.</p>
                                <div class="form-grid form-grid--three">
                                    <div class="field">
                                        <label for="profile-current-password">Current password</label>
                                        <input id="profile-current-password" name="current_password" type="password" required placeholder="Enter current password" autocomplete="current-password">
                                    </div>
                                    <div class="field">
                                        <label for="profile-new-password">New password</label>
                                        <input id="profile-new-password" name="new_password" type="password" required minlength="8" maxlength="128" placeholder="Minimum 8 characters" autocomplete="new-password">
                                    </div>
                                    <div class="field">
                                        <label for="profile-confirm-password">Confirm new password</label>
                                        <input id="profile-confirm-password" name="confirm_password" type="password" required minlength="8" maxlength="128" placeholder="Repeat new password" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="settings-actions">
                                    <button class="btn btn--ghost" type="reset">Discard</button>
                                    <button class="btn btn--primary" type="submit">Update password</button>
                                </div>
                            </fieldset>
                        </form>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
</body>
</html>
