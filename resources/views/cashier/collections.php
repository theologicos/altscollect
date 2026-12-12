<?php

use App\Core\Vite;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Collections history · ALTSCOLLECT</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/cashier.css')) ?>">
</head>
<body>
    <?php
    $openCollections = count(array_filter($collections, fn (array $collection) => $collection['status'] === 'Open'));
    $closedCollections = count($collections) - $openCollections;
    $collectionTotal = array_sum(array_column($collections, 'amount'));
    ?>
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <aside class="sidebar" id="cashier-sidebar" aria-label="Cashier navigation" data-nav-drawer>
            <div class="sidebar-top">
                <a class="brand" href="/cashierdashboard" aria-label="ALTSCOLLECT cashier home">
                    <span class="brand-mark" aria-hidden="true">A</span>
                    <span class="brand-text">
                        ALTSCOLLECT
                        <small>Collections desk</small>
                    </span>
                </a>
                <button class="icon-btn icon-btn--light sidebar-close" type="button" aria-label="Close navigation menu" data-nav-close>
                    <?= icon('close') ?>
                </button>
            </div>

            <nav class="nav" aria-label="Cashier modules">
                <a class="nav-link" href="/cashierdashboard">
                    <?= icon('grid', 'nav-icon') ?>
                    Overview
                </a>
                <a class="nav-link is-active" href="/collections" aria-current="page">
                    <?= icon('banknote', 'nav-icon') ?>
                    Collections history
                </a>
            </nav>

            <div class="sidebar-user">
                <span class="avatar" aria-hidden="true">C</span>
                <span class="user-meta">
                    <strong><?= e($profile['name'] ?? 'Cashier') ?></strong>
                    <small><?= e($profile['role'] ?? 'Collections desk') ?></small>
                </span>
                <form class="logout-form" method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="icon-btn icon-btn--light" type="submit" aria-label="Sign out">
                        <?= icon('logout') ?>
                    </button>
                </form>
            </div>
        </aside>

        <div class="workspace">
            <header class="topbar">
                <div class="topbar-leading">
                    <button
                        class="icon-btn mobile-menu-btn"
                        type="button"
                        aria-label="Open navigation menu"
                        aria-expanded="false"
                        aria-controls="cashier-sidebar"
                        data-nav-toggle
                    >
                        <?= icon('menu') ?>
                    </button>
                    <div class="topbar-title">
                        <h1>Collections</h1>
                        <p><?= e($todayLabel) ?></p>
                    </div>
                </div>
                <div class="topbar-actions">
                    <a class="btn btn--back" href="/cashierdashboard"><?= icon('chevron') ?> Back to desk</a>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick cashier navigation">
                <a class="quick-pill" href="/cashierdashboard">Overview</a>
                <a class="quick-pill is-active" href="/collections" aria-current="page">Collections history</a>
                <a class="quick-pill" href="/cashierdashboard#pending-payments">Receipts</a>
            </nav>

            <main class="content" id="overview">
                <section class="welcome" aria-labelledby="welcome-title">
                    <div>
                        <p class="eyebrow">Cashier ledger</p>
                        <h2 id="welcome-title">Driver collections</h2>
                        <p class="welcome-copy">Every remittance recorded today, with the taxi, owner, and current status.</p>
                    </div>
                    <span class="welcome-date"><?= $openCollections ?> open · <?= $closedCollections ?> closed</span>
                </section>

                <section class="panel section-panel" id="collections" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">History</p>
                            <h3 id="pending-payments-title">All collections today</h3>
                            <p><?= count($collections) ?> records · <?= $openCollections ?> awaiting close · select a row to view its receipt</p>
                        </div>
                        <a class="btn btn--primary" href="/cashierdashboard#pending-payments"><?= icon('plus') ?> Record collection</a>
                    </div>
                    <div class="table-wrap">
                        <table class="table--payments">
                            <thead>
                                <tr>
                                    <th scope="col">Collection</th>
                                    <th scope="col">Driver</th>
                                    <th scope="col">Taxi unit</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col" class="td-num">Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Date / recorded by</th>
                                    <th scope="col">Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($collections as $collection): ?>
                                    <tr class="row-clickable" tabindex="0"
                                        aria-label="View receipt for <?= e($collection['id']) ?>"
                                        data-collection="<?= e(json_encode($collection)) ?>">
                                        <td data-label="Collection"><strong class="mono"><?= e($collection['id']) ?></strong></td>
                                        <td data-label="Driver"><?= e($collection['driver']) ?></td>
                                        <td data-label="Taxi unit"><span class="mono"><?= e($collection['unit']) ?></span></td>
                                        <td data-label="Owner"><?= e($collection['owner']) ?></td>
                                        <td class="td-num" data-label="Amount"><?= e(money($collection['amount'])) ?></td>
                                        <td data-label="Status">
                                            <span class="<?= $collection['status'] === 'Closed' ? 'payment-status-paid' : 'payment-status-pending' ?>">
                                                <?= e($collection['status']) ?>
                                            </span>
                                        </td>
                                        <td data-label="Recorded"><?= e($collection['date']) ?><small>by <?= e($collection['recordedBy']) ?></small></td>
                                        <td data-label="Remarks"><?= $collection['remarks'] !== '' ? e($collection['remarks']) : '—' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4">Showing <?= count($collections) ?> collections · <?= $openCollections ?> open · <?= $closedCollections ?> closed</td>
                                    <td class="td-num"><strong><?= e(money($collectionTotal)) ?></strong></td>
                                    <td colspan="3">Total recorded</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
</body>
</html>
