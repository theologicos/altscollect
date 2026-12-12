<?php

use App\Core\Vite;

/**
 * team/index.php — public Development Team directory (the V for TeamController::index()).
 *
 * Receives (extracted by Controller::view()):
 *   $members            — normalized member records from config/team.php
 *   $totalMembers       — total number of team members
 *   $livePortfolioCount — number of members with a live portfolio URL configured
 *   $signedIn           — whether the visitor already has an active session
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Our Development Team · ALTSCOLLECT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap">
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/team.css')) ?>">
</head>
<body>
    <a class="skip-link visually-hidden" href="#team-title">Skip to main content</a>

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
                <a class="nav-link is-active" href="/team" aria-current="page">Development Team</a>
                <?php if ($signedIn): ?>
                    <a class="nav-link nav-link--cta" href="/dashboard">Dashboard</a>
                <?php else: ?>
                    <a class="nav-link nav-link--cta" href="/login">Sign in</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="team-main">
        <section class="team-hero" aria-labelledby="team-title">
            <div class="team-hero__copy">
                <p class="eyebrow">ALTSCOLLECT</p>
                <h1 id="team-title" tabindex="-1">Our Development Team</h1>
                <p class="hero-subtitle">
                    Meet the developers behind AltsCollect. Each member maintains an independent personal portfolio hosted separately on Netlify or InfinityFree.
                </p>
            </div>
            <p class="team-summary">
                <?= (int) $totalMembers ?> team <?= $totalMembers === 1 ? 'member' : 'members' ?>
                · <?= (int) $livePortfolioCount ?> live <?= $livePortfolioCount === 1 ? 'portfolio' : 'portfolios' ?> linked
            </p>
        </section>

        <section class="team-directory" aria-label="Team members">
            <?php if ($members === []): ?>
                <p class="team-empty">No team members have been configured yet.</p>
            <?php else: ?>
                <ul class="team-grid" role="list">
                    <?php foreach ($members as $member): ?>
                        <li class="team-grid__item">
                            <article class="member-card">
                                <header class="member-header">
                                    <?php if ($member['avatar'] !== null): ?>
                                        <img
                                            class="member-avatar-img"
                                            src="<?= e($member['avatar']) ?>"
                                            alt="<?= e($member['name']) ?>"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                    <?php else: ?>
                                        <span class="member-avatar" aria-hidden="true"><?= e($member['initials']) ?></span>
                                    <?php endif; ?>

                                    <div class="member-identity">
                                        <h2><?= e($member['name']) ?></h2>
                                        <p class="member-role<?= $member['role_pending'] ? ' is-pending' : '' ?>">
                                            <?= $member['role_pending'] ? 'Role TBD' : e($member['role']) ?>
                                        </p>
                                    </div>
                                </header>

                                <p class="member-bio<?= $member['bio_pending'] ? ' is-pending' : '' ?>">
                                    <?= $member['bio_pending'] ? 'Short professional bio pending confirmation.' : e($member['bio']) ?>
                                </p>

                                <footer class="member-footer">
                                    <?php if ($member['has_portfolio']): ?>
                                        <?php if ($member['platform'] !== ''): ?>
                                            <span class="platform-badge"><?= e($member['platform']) ?></span>
                                        <?php endif; ?>
                                        <a
                                            class="portfolio-btn"
                                            href="<?= e($member['portfolio_url']) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            View Portfolio
                                            <span class="visually-hidden">of <?= e($member['name']) ?> (opens in a new tab)</span>
                                            <?= icon('external-link', 'btn-icon') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="portfolio-pending">Portfolio link pending</span>
                                    <?php endif; ?>
                                </footer>
                            </article>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>

    <footer class="site-footer">
        <div class="site-footer__inner">
            <p>ALTSCOLLECT · Taxi Fleet &amp; Remittance Management Project</p>
            <div class="site-footer__links">
                <a href="/login">Sign in</a>
                <?php if ($signedIn): ?>
                    <a href="/dashboard">Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
</body>
</html>
