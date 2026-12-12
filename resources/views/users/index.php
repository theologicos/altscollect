<?php

use App\Core\Vite;

/**
 * users/index.php — users directory placeholder view with responsive AltsCollect shell.
 */
$signedIn = $signedIn ?? !empty($_SESSION['user']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Users · ALTSCOLLECT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap">
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/team.css')) ?>">
</head>
<body>
    <a class="skip-link visually-hidden" href="#users-title">Skip to main content</a>

    <header class="site-header">
        <div class="site-header__inner">
            <a class="brand" href="<?= $signedIn ? '/dashboard' : '/login' ?>" aria-label="ALTSCOLLECT home">
                <span class="brand-mark" aria-hidden="true">A</span>
                <span class="brand-text">
                    ALTSCOLLECT
                    <small>Fleet &amp; Remittance System</small>
                </span>
            </a>

            <button
                class="menu-toggle"
                type="button"
                aria-label="Toggle navigation menu"
                aria-expanded="false"
                aria-controls="primary-site-nav"
                data-menu-toggle
            >
                <?= icon('menu', 'menu-toggle__icon menu-toggle__icon--open') ?>
                <?= icon('close', 'menu-toggle__icon menu-toggle__icon--close') ?>
                <span>Menu</span>
            </button>

            <nav class="site-nav" id="primary-site-nav" aria-label="Primary" data-menu-panel>
                <a class="nav-link is-active" href="/users" aria-current="page">Users</a>
                <a class="nav-link" href="/team">Development Team</a>
                <?php if ($signedIn): ?>
                    <a class="nav-link nav-link--cta" href="/dashboard">Dashboard</a>
                <?php else: ?>
                    <a class="nav-link nav-link--cta" href="/login">Sign in</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="team-main">
        <section class="team-hero" aria-labelledby="users-title">
            <div class="team-hero__copy">
                <p class="eyebrow">ALTSCOLLECT</p>
                <h1 id="users-title" tabindex="-1">Users</h1>
                <p class="hero-subtitle">
                    Account directory placeholder. Use the navigation links above to jump between the dashboard, cashier desk, or development team.
                </p>
            </div>
        </section>

        <section class="team-directory" aria-label="Quick navigation">
            <ul class="team-grid" role="list">
                <li class="team-grid__item">
                    <article class="member-card">
                        <div class="member-identity">
                            <h2>Fleet Dashboard</h2>
                            <p class="member-role">Operations &amp; Fleet</p>
                        </div>
                        <p class="member-bio">Manage taxis, drivers, owners, daily collections, financial records, and reports.</p>
                        <footer class="member-footer">
                            <a class="portfolio-btn" href="/dashboard">Open Dashboard</a>
                        </footer>
                    </article>
                </li>
                <li class="team-grid__item">
                    <article class="member-card">
                        <div class="member-identity">
                            <h2>Cashier Desk</h2>
                            <p class="member-role">Remittances</p>
                        </div>
                        <p class="member-bio">Record driver remittances and review daily collection totals.</p>
                        <footer class="member-footer">
                            <a class="portfolio-btn" href="/cashierdashboard">Open Cashier Desk</a>
                        </footer>
                    </article>
                </li>
                <li class="team-grid__item">
                    <article class="member-card">
                        <div class="member-identity">
                            <h2>Development Team</h2>
                            <p class="member-role">Public Directory</p>
                        </div>
                        <p class="member-bio">View the AltsCollect developers and their personal portfolio links.</p>
                        <footer class="member-footer">
                            <a class="portfolio-btn" href="/team">View Team</a>
                        </footer>
                    </article>
                </li>
            </ul>
        </section>
    </main>

    <footer class="site-footer">
        <div class="site-footer__inner">
            <p>ALTSCOLLECT · Taxi Fleet &amp; Remittance Management Project</p>
            <div class="site-footer__links">
                <?php if ($signedIn): ?>
                    <a href="/dashboard">Dashboard</a>
                <?php else: ?>
                    <a href="/login">Sign in</a>
                <?php endif; ?>
                <a href="/team">Team</a>
            </div>
        </div>
    </footer>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
</body>
</html>
