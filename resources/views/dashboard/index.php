<?php

use App\Core\Vite;

/**
 * dashboard/index.php — the fleet dashboard (the V for DashboardController::index()).
 *
 * Receives (extracted by Controller::view() — the keys are variables here):
 *   $todayLabel, $flash, $taxiUnits, $unitInFocus, $stats, $modules,
 *   $drivers, $receipts, $receiptCount, $totalCollected, $collectionsSummary,
 *   $weeklyTrend, $financeSummary, $ledgerEntries, $reports, $profile,
 *   $roleOptions, $preferences, $currencyOptions, $weekStartOptions
 *
 * This file contains ZERO data definitions and ZERO business logic — all of
 * that moved to DashboardController. It only loops the given arrays and
 * escapes every dynamic value with e() (app/helpers.php) before printing.
 *
 * Moved from frontend/Dashboard/dashboard.php — changes are: asset paths
 * (/assets/css/dashboard.css, /favicon.svg), the sign-out link (/logout),
 * form actions (/dashboard/action) and row links (/dashboard?...).
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Dashboard · ALTSCOLLECT</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/dashboard.css')) ?>">
</head>
<body>
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <!-- ============ Shared Sidebar ============ -->
        <?php
        $activePage     = 'dashboard';
        $sidebarId      = 'app-sidebar';
        $sidebarProfile = [
            'name'       => $profile['name'],
            'role'       => $profile['role'],
            'role_label' => (string) ($profile['role_label'] ?? $profile['role']),
            'initials'   => mb_strimwidth(str_replace(' ', '', $profile['name']), 0, 2) ?: 'ST',
        ];
        $moduleCounts  = array_column($modules, 'count', 'id');
        $sidebarCounts = [
            'taxis'       => (string) ($moduleCounts['taxi-management'] ?? ''),
            'drivers'     => (string) ($moduleCounts['driver-management'] ?? ''),
            'owners'      => (string) ($moduleCounts['owners'] ?? ''),
            'collections' => (string) ($moduleCounts['daily-collections'] ?? ''),
            'users'       => !empty($userCount) ? (string) $userCount : '',
        ];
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
                        <h1>Dashboard</h1>
                        <p class="topbar-date"><?= e($todayLabel) ?></p>
                    </div>
                </div>

                <div class="topbar-actions">
                    <label class="search">
                        <?= icon('search') ?>
                        <input type="search" name="q" placeholder="Search units, drivers, receipts…" aria-label="Search">
                    </label>

                    <?php
                    $alerts     = $alerts ?? [];
                    $alertCount = (int) ($alertCount ?? 0);
                    $bellLabel  = $alertCount > 0
                        ? "Operational alerts ({$alertCount} pending)"
                        : 'Operational alerts (all caught up)';
                    ?>
                    <button
                        class="icon-btn alerts-trigger"
                        type="button"
                        popovertarget="alerts-popover"
                        aria-label="<?= e($bellLabel) ?>"
                        aria-controls="alerts-popover"
                    >
                        <?= icon('bell') ?>
                        <?php if ($alertCount > 0): ?>
                            <span class="ping" aria-hidden="true"></span>
                        <?php endif; ?>
                    </button>

                    <div id="alerts-popover" class="alerts-popover" popover="auto" aria-label="Operational alerts">
                        <div class="alerts-popover__head">
                            <strong>Operational alerts</strong>
                            <span class="badge <?= $alertCount > 0 ? 'badge--amber' : 'badge--green' ?>">
                                <?= $alertCount > 0 ? e($alertCount . ' pending') : 'All caught up' ?>
                            </span>
                        </div>

                        <?php if ($alerts === []): ?>
                            <p class="alerts-popover__empty">
                                No open collections or pending financial approvals right now.
                            </p>
                        <?php else: ?>
                            <div class="alerts-popover__list">
                                <?php foreach ($alerts as $alert): ?>
                                    <a class="alert-item" href="<?= e((string) $alert['href']) ?>" data-alert-link>
                                        <div class="alert-item__copy">
                                            <strong><?= e((string) $alert['title']) ?></strong>
                                            <small><?= e((string) $alert['detail']) ?></small>
                                        </div>
                                        <span class="alert-item__cta"><?= e((string) $alert['actionLabel']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="alerts-popover__foot">
                            <a href="/collections">View full collections history</a>
                        </div>
                    </div>

                    <a class="btn btn--ghost" href="/reports/export?type=collections">Export</a>

                    <?php if (!empty($isAdmin)): ?>
                        <a class="btn btn--primary" href="/cashierdashboard#pending-payments">
                            <?= icon('plus') ?>
                            Record payment
                        </a>
                    <?php else: ?>
                        <a class="btn btn--primary" href="#daily-collections">
                            Daily collections
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick section navigation">
                <a class="quick-pill" href="#overview">Overview</a>
                <?php foreach ($modules as $module): ?>
                    <a class="quick-pill" href="#<?= e($module['id']) ?>"><?= e($module['label']) ?></a>
                <?php endforeach; ?>
                <?php if (!empty($isAdmin)): ?>
                    <a class="quick-pill" href="/users">Staff Users</a>
                    <a class="quick-pill" href="/cashierdashboard">Cashier Desk</a>
                <?php endif; ?>
                <a class="quick-pill" href="/collections">Collections History</a>
            </nav>

            <main class="content">

                <?php if ($flash !== null): ?>
                    <div class="flash <?= e($flash['tone']) ?>" role="status"><?= e($flash['text']) ?></div>
                <?php endif; ?>

                <!-- ============ Overview ============ -->
                <?php
                $activeSplit    = $activeSplit ?? ['cooperative_percent' => '60.00', 'owner_percent' => '40.00'];
                $recentReceipts = array_slice($receipts, 0, 5);
                ?>
                <section class="overview-section" id="overview" aria-label="Dashboard overview">
                    <div class="stat-grid">
                        <?php foreach ($stats as $stat): ?>
                            <article class="stat <?= e($stat['tone']) ?>">
                                <span class="stat-icon" aria-hidden="true"><?= icon($stat['icon']) ?></span>
                                <p class="stat-label"><?= e($stat['label']) ?></p>
                                <p class="stat-value">
                                    <?= e($stat['value']) ?>
                                    <?php if ($stat['of'] !== ''): ?>
                                        <span class="stat-of"><?= e($stat['of']) ?></span>
                                    <?php endif; ?>
                                </p>
                                <p class="stat-meta">
                                    <?php if ($stat['trend'] !== ''): ?>
                                        <span class="trend trend--<?= $stat['trend'] === 'down' ? 'down' : 'up' ?>"><?= $stat['trend'] === 'down' ? '▼' : '▲' ?></span>
                                    <?php endif; ?>
                                    <?= e($stat['detail']) ?>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="overview-grid">
                        <div class="panel panel--flush">
                            <div class="overview-panel-head">
                                <div>
                                    <h3>Today's collections</h3>
                                    <p class="panel-sub"><?= (int) $receiptCount ?> receipt(s) · Total <?= e(money($totalCollected)) ?></p>
                                </div>
                                <div class="overview-panel-links">
                                    <a class="btn btn--ghost btn--sm" href="#daily-collections">Manage</a>
                                    <a class="btn btn--ghost btn--sm" href="/collections">History</a>
                                </div>
                            </div>
                            <?php if ($recentReceipts === []): ?>
                                <p class="overview-empty">
                                    No collections recorded yet today.
                                    <?php if (!empty($isAdmin)): ?>
                                        <a href="/cashierdashboard#pending-payments">Record the first payment</a>.
                                    <?php else: ?>
                                        <a href="/collections">View collections history</a>.
                                    <?php endif; ?>
                                </p>
                            <?php else: ?>
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Receipt / status</th>
                                                <th>Unit / owner</th>
                                                <th>Driver</th>
                                                <th class="td-num">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentReceipts as $receipt): ?>
                                                <tr>
                                                    <td data-label="Receipt / status">
                                                        <span class="cell-stack">
                                                            <strong><?= e($receipt['id']) ?></strong>
                                                            <span class="badge <?= e($receipt['statusTone']) ?>"><?= e($receipt['status']) ?></span>
                                                        </span>
                                                    </td>
                                                    <td data-label="Unit / owner">
                                                        <strong><?= e($receipt['unit']) ?></strong>
                                                        <small><?= e($receipt['owner']) ?></small>
                                                    </td>
                                                    <td data-label="Driver"><?= e($receipt['driver']) ?></td>
                                                    <td class="td-num" data-label="Amount"><?= e(money($receipt['amount'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="panel panel--aside overview-aside">
                            <div class="overview-aside__top">
                                <h3 class="panel-title">Last 7 days</h3>
                                <a class="overview-inline-link" href="#daily-collections">Daily details</a>
                            </div>
                            <div class="bars" role="img" aria-label="Bar chart of daily collections for the last 7 days">
                                <?php foreach ($weeklyTrend as $day): ?>
                                    <span class="bar<?= $day['highlight'] ? ' bar--today' : '' ?>" style="--h: <?= (int) $day['height'] ?>%" title="<?= e($day['title']) ?>"></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="bars-labels" aria-hidden="true">
                                <?php foreach ($weeklyTrend as $day): ?>
                                    <span><?= e($day['day']) ?></span>
                                <?php endforeach; ?>
                            </div>

                            <div class="overview-split-box">
                                <div class="overview-split-box__head">
                                    <strong>Active collection split</strong>
                                    <?php if (!empty($isAdmin)): ?>
                                        <a href="#settings">Configure split</a>
                                    <?php else: ?>
                                        <a href="#daily-collections">Daily breakdown</a>
                                    <?php endif; ?>
                                </div>
                                <div class="overview-split-box__rates">
                                    <span>Cooperative <strong><?= e((string) $activeSplit['cooperative_percent']) ?>%</strong></span>
                                    <span>Owner <strong><?= e((string) $activeSplit['owner_percent']) ?>%</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overview-finance">
                        <div class="overview-panel-head overview-panel-head--bare">
                            <div>
                                <h3>Monthly Financial Position · <?= e(date('F Y')) ?></h3>
                                <p class="panel-sub">Posted ledger totals and pending approvals.</p>
                            </div>
                            <div class="overview-panel-links">
                                <a class="btn btn--ghost btn--sm" href="#financial-records">Open ledger</a>
                                <a class="btn btn--ghost btn--sm" href="/reports/export?type=financial">Export CSV</a>
                            </div>
                        </div>
                        <div class="fin-grid">
                            <?php foreach ($financeSummary as $card): ?>
                                <article class="fin-card <?= e($card['tone']) ?>">
                                    <h3><?= e($card['label']) ?></h3>
                                    <p><?= e(money($card['amount'])) ?></p>
                                    <small><?= e($card['note']) ?></small>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <!-- ============ Taxi Management ============ -->
                <section class="module" id="taxi-management" aria-labelledby="taxi-title">
                    <div class="module-head">
                        <div>
                            <h2 id="taxi-title">Taxi Management</h2>
                            <p class="module-sub"><?= count($taxiUnits) ?> taxis · <?= count(array_unique(array_column($taxiUnits, 'owner_id'))) ?> owners</p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button" data-toggle-filter="filter-taxis">Filter</button>
                            <button class="btn btn--primary" type="button" data-open-dialog="create-taxi-dialog">
                                <?= icon('plus') ?>
                                Add taxi
                            </button>
                        </div>
                    </div>

                    <div class="panel panel--flush">
                        <div class="section-filter-bar" id="filter-taxis" hidden>
                            <input type="search" data-table-filter="taxi-table-body" placeholder="Filter by taxi no., plate no., or owner…" aria-label="Filter taxis">
                        </div>
                        <div class="table-wrap">
                            <table class="table--wide">
                                <thead>
                                    <tr>
                                        <th>Taxi no.</th>
                                        <th>Plate no.</th>
                                        <th>Owner</th>
                                        <th class="th-actions"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody id="taxi-table-body">
                                    <?php if ($taxiUnits === []): ?>
                                        <tr>
                                            <td colspan="4">No taxi units registered yet. Click "Add taxi" to create one.</td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($taxiUnits as $unit): ?>
                                        <tr data-search-row>
                                            <td data-label="Taxi no."><strong><?= e($unit['unit']) ?></strong></td>
                                            <td data-label="Plate no."><?= e($unit['plate']) ?></td>
                                            <td data-label="Owner"><?= e($unit['owner']) ?></td>
                                            <td class="td-actions">
                                                <div class="row-action-group">
                                                    <button
                                                        type="button"
                                                        class="btn btn--ghost btn--sm"
                                                        data-edit-taxi
                                                        data-id="<?= (int) $unit['id'] ?>"
                                                        data-taxi-number="<?= e($unit['unit']) ?>"
                                                        data-plate-number="<?= e($unit['plate']) ?>"
                                                        data-owner-id="<?= (int) $unit['owner_id'] ?>"
                                                    >
                                                        Edit
                                                    </button>
                                                    <?php if (!empty($isAdmin)): ?>
                                                        <form method="post" action="/dashboard/action" data-confirm-delete="taxi <?= e($unit['unit']) ?>">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete_taxi">
                                                            <input type="hidden" name="id" value="<?= (int) $unit['id'] ?>">
                                                            <button class="btn btn--ghost btn--sm btn--danger-ghost" type="submit">Delete</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ============ Driver Management ============ -->
                <section class="module" id="driver-management" aria-labelledby="driver-title">
                    <div class="module-head">
                        <div>
                            <h2 id="driver-title">Driver Management</h2>
                            <p class="module-sub"><?= count($drivers) ?> drivers on file</p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button" data-toggle-filter="filter-drivers">Filter</button>
                            <button class="btn btn--primary" type="button" data-open-dialog="create-driver-dialog">
                                <?= icon('plus') ?>
                                Add driver
                            </button>
                        </div>
                    </div>

                    <div class="panel panel--flush">
                        <div class="section-filter-bar" id="filter-drivers" hidden>
                            <input type="search" data-table-filter="driver-table-body" placeholder="Filter by driver name, contact, or address…" aria-label="Filter drivers">
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>Contact no.</th>
                                        <th>Address</th>
                                        <th>Application date</th>
                                        <th class="th-actions"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody id="driver-table-body">
                                    <?php if ($drivers === []): ?>
                                        <tr>
                                            <td colspan="5">No drivers registered yet. Click "Add driver" to add one.</td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($drivers as $driver): ?>
                                        <tr data-search-row>
                                            <td data-label="Driver">
                                                <div class="driver">
                                                    <span class="mini-avatar" aria-hidden="true"><?= e($driver['initials']) ?></span>
                                                    <span class="driver-name">
                                                        <strong><?= e($driver['name']) ?></strong>
                                                    </span>
                                                </div>
                                            </td>
                                            <td data-label="Contact no."><?= e($driver['contact']) ?></td>
                                            <td data-label="Address"><?= e($driver['address']) ?></td>
                                            <td data-label="Applied"><?= e($driver['applied']) ?></td>
                                            <td class="td-actions">
                                                <div class="row-action-group">
                                                    <button
                                                        type="button"
                                                        class="btn btn--ghost btn--sm"
                                                        data-edit-driver
                                                        data-id="<?= (int) $driver['id'] ?>"
                                                        data-name="<?= e($driver['name']) ?>"
                                                        data-contact="<?= e($driver['contact']) ?>"
                                                        data-address="<?= e($driver['address']) ?>"
                                                        data-applied="<?= e($driver['application_date']) ?>"
                                                    >
                                                        Edit
                                                    </button>
                                                    <?php if (!empty($isAdmin)): ?>
                                                        <form method="post" action="/dashboard/action" data-confirm-delete="driver <?= e($driver['name']) ?>">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete_driver">
                                                            <input type="hidden" name="id" value="<?= (int) $driver['id'] ?>">
                                                            <button class="btn btn--ghost btn--sm btn--danger-ghost" type="submit">Delete</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ============ Owners ============ -->
                <?php
                $ownerTaxis = array_sum(array_column($owners, 'taxis'));
                $ownerOpen = array_sum(array_column($owners, 'open'));
                $ownerCollected = array_sum(array_column($owners, 'collected'));
                ?>
                <section class="module" id="owners" aria-labelledby="owners-title">
                    <div class="module-head">
                        <div>
                            <h2 id="owners-title">Owners</h2>
                            <p class="module-sub"><?= count($owners) ?> owners · <?= (int) $ownerTaxis ?> taxis · <?= (int) $ownerOpen ?> open collections · <?= e(money($ownerCollected)) ?> collected today</p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button" data-toggle-filter="filter-owners">Filter</button>
                            <button class="btn btn--primary" type="button" data-open-dialog="create-owner-dialog">
                                <?= icon('plus') ?>
                                Add owner
                            </button>
                        </div>
                    </div>

                    <div class="panel panel--flush">
                        <div class="section-filter-bar" id="filter-owners" hidden>
                            <input type="search" data-table-filter="owner-table-body" placeholder="Filter by owner name, contact, or address…" aria-label="Filter owners">
                        </div>
                        <div class="table-wrap">
                            <table class="table--wide">
                                <thead>
                                    <tr>
                                        <th>Owner</th>
                                        <th>Contact no.</th>
                                        <th>Address</th>
                                        <th class="td-num">Taxis</th>
                                        <th class="td-num">Open</th>
                                        <th class="td-num">Collected today</th>
                                        <th class="th-actions"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody id="owner-table-body">
                                    <?php if ($owners === []): ?>
                                        <tr>
                                            <td colspan="7">No fleet owners registered yet. Click "Add owner" to create one.</td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($owners as $owner): ?>
                                        <tr data-search-row>
                                            <td data-label="Owner"><strong><?= e($owner['name']) ?></strong></td>
                                            <td data-label="Contact no."><?= e($owner['contact']) ?></td>
                                            <td data-label="Address"><?= e($owner['address']) ?></td>
                                            <td class="td-num" data-label="Taxis"><?= (int) $owner['taxis'] ?></td>
                                            <td class="td-num" data-label="Open"><?= (int) $owner['open'] ?></td>
                                            <td class="td-num" data-label="Collected"><?= e(money($owner['collected'])) ?></td>
                                            <td class="td-actions">
                                                <div class="row-action-group">
                                                    <button
                                                        type="button"
                                                        class="btn btn--ghost btn--sm"
                                                        data-edit-owner
                                                        data-id="<?= (int) $owner['id'] ?>"
                                                        data-name="<?= e($owner['name']) ?>"
                                                        data-contact="<?= e($owner['contact']) ?>"
                                                        data-address="<?= e($owner['address']) ?>"
                                                    >
                                                        Edit
                                                    </button>
                                                    <?php if (!empty($isAdmin)): ?>
                                                        <form method="post" action="/dashboard/action" data-confirm-delete="owner <?= e($owner['name']) ?>">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete_owner">
                                                            <input type="hidden" name="id" value="<?= (int) $owner['id'] ?>">
                                                            <button class="btn btn--ghost btn--sm btn--danger-ghost" type="submit">Delete</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ============ Daily Collections ============ -->
                <?php
                $openReceipts = count(array_filter($receipts, fn (array $receipt) => $receipt['status'] === 'Open'));
                $closedReceipts = count($receipts) - $openReceipts;
                ?>
                <section class="module" id="daily-collections" aria-labelledby="collections-title">
                    <div class="module-head">
                        <div>
                            <h2 id="collections-title">Daily Collections</h2>
                            <p class="module-sub"><?= (int) $receiptCount ?> receipts issued today · <?= $openReceipts ?> open · <?= $closedReceipts ?> closed · day closes at <?= e($preferences['day_close']) ?></p>
                        </div>
                        <div class="module-actions">
                            <a class="btn btn--ghost" href="/reports/export?type=collections">Export CSV</a>
                            <form class="inline-form" method="post" action="/dashboard/action">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="post_day_close">
                                <button class="btn btn--primary" type="submit">Post day close</button>
                            </form>
                        </div>
                    </div>

                    <div class="module-grid">
                        <div class="panel panel--flush">
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Receipt / status</th>
                                            <th>Time / recorded by</th>
                                            <th>Unit / owner</th>
                                            <th>Driver</th>
                                            <th>Remarks</th>
                                            <th class="td-num">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($receipts as $receipt): ?>
                                            <tr>
                                                <td data-label="Receipt / status">
                                                    <span class="cell-stack">
                                                        <strong><?= e($receipt['id']) ?></strong>
                                                        <span class="badge <?= e($receipt['statusTone']) ?>"><?= e($receipt['status']) ?></span>
                                                    </span>
                                                </td>
                                                <td data-label="Recorded"><?= e($receipt['time']) ?><small>by <?= e($receipt['recordedBy']) ?></small></td>
                                                <td data-label="Unit / owner"><strong><?= e($receipt['unit']) ?></strong><small><?= e($receipt['owner']) ?></small></td>
                                                <td data-label="Driver"><?= e($receipt['driver']) ?></td>
                                                <td data-label="Remarks"><?= $receipt['remarks'] !== '' ? e($receipt['remarks']) : '—' ?></td>
                                                <td class="td-num" data-label="Amount"><?= e(money($receipt['amount'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5">Showing <?= count($receipts) ?> of <?= (int) $receiptCount ?> receipts · <?= $openReceipts ?> open · <?= $closedReceipts ?> closed · Total collected today</td>
                                            <td class="td-num"><strong><?= e(money($totalCollected)) ?></strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="panel panel--aside">
                            <h3 class="panel-title">Today at a glance</h3>
                            <ul class="glance">
                                <?php foreach ($collectionsSummary as $item): ?>
                                    <li>
                                        <span><?= e($item['label']) ?></span>
                                        <strong><?= $item['type'] === 'count' ? (int) $item['value'] : e(money($item['value'])) ?></strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <h3 class="panel-title">Last 7 days</h3>
                            <div class="bars" role="img" aria-label="Bar chart of daily collections for the last 7 days; the latest day is the highest so far">
                                <?php foreach ($weeklyTrend as $day): ?>
                                    <span class="bar<?= $day['highlight'] ? ' bar--today' : '' ?>" style="--h: <?= (int) $day['height'] ?>%" title="<?= e($day['title']) ?>"></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="bars-labels" aria-hidden="true">
                                <?php foreach ($weeklyTrend as $day): ?>
                                    <span><?= e($day['day']) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ============ Financial Records ============ -->
                <section class="module" id="financial-records" aria-labelledby="financial-title">
                    <div class="module-head">
                        <div>
                            <h2 id="financial-title">Financial Records</h2>
                            <p class="module-sub">Posted and pending ledger entries for <?= date('F Y') ?> · live MySQL ledger</p>
                        </div>
                        <div class="module-actions">
                            <a class="btn btn--ghost" href="/reports/export?type=financial">Download ledger</a>
                            <button class="btn btn--primary" type="button" data-open-dialog="create-financial-dialog">
                                <?= icon('plus') ?>
                                New entry
                            </button>
                        </div>
                    </div>

                    <div class="fin-grid">
                        <?php foreach ($financeSummary as $card): ?>
                            <article class="fin-card <?= e($card['tone']) ?>">
                                <h3><?= e($card['label']) ?></h3>
                                <p><?= e(money($card['amount'])) ?></p>
                                <small><?= e($card['note']) ?></small>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="panel panel--flush">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Reference</th>
                                        <th>Category</th>
                                        <th>Type</th>
                                        <th class="td-num">Amount</th>
                                        <th>Status</th>
                                        <?php if (!empty($isAdmin)): ?>
                                            <th class="th-actions"><span class="sr-only">Actions</span></th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody id="financial-table-body">
                                    <?php if ($ledgerEntries === []): ?>
                                        <tr>
                                            <td colspan="<?= !empty($isAdmin) ? '7' : '6' ?>">No financial entries recorded for <?= date('F Y') ?> yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($ledgerEntries as $entry): ?>
                                        <tr data-search-row>
                                            <td data-label="Date"><?= e($entry['date']) ?></td>
                                            <td data-label="Reference">
                                                <strong><?= e($entry['reference']) ?></strong>
                                                <?php if (!empty($entry['notes'])): ?>
                                                    <small><?= e($entry['notes']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Category"><?= e($entry['category']) ?></td>
                                            <td data-label="Type"><span class="type type--<?= $entry['type'] === 'expense' ? 'out' : 'in' ?>"><?= $entry['type'] === 'expense' ? 'Expense' : 'Income' ?></span></td>
                                            <td class="td-num <?= $entry['amount'] >= 0 ? 'amount-in' : 'amount-out' ?>" data-label="Amount">
                                                <?= $entry['amount'] >= 0 ? '+' : '−' ?> <?= e(money(abs($entry['amount']))) ?>
                                            </td>
                                            <td data-label="Status"><span class="badge badge--plain <?= e($entry['statusTone']) ?>"><?= e($entry['status']) ?></span></td>
                                            <?php if (!empty($isAdmin)): ?>
                                                <td class="td-actions">
                                                    <div class="row-action-group">
                                                        <?php if ($entry['status'] === 'Pending'): ?>
                                                            <form method="post" action="/dashboard/action">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="action" value="post_financial_record">
                                                                <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                                                                <button class="btn btn--ghost btn--sm" type="submit">Post</button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <button
                                                            type="button"
                                                            class="btn btn--ghost btn--sm"
                                                            data-edit-financial
                                                            data-id="<?= (int) $entry['id'] ?>"
                                                            data-date="<?= e($entry['record_date']) ?>"
                                                            data-reference="<?= e($entry['reference']) ?>"
                                                            data-category="<?= e($entry['category']) ?>"
                                                            data-type="<?= e($entry['type']) ?>"
                                                            data-amount="<?= e((string) $entry['raw_amount']) ?>"
                                                            data-notes="<?= e((string) ($entry['notes'] ?? '')) ?>"
                                                        >
                                                            Edit
                                                        </button>
                                                        <form method="post" action="/dashboard/action" data-confirm-delete="ledger entry <?= e($entry['reference']) ?>">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="delete_financial_record">
                                                            <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                                                            <button class="btn btn--ghost btn--sm btn--danger-ghost" type="submit">Delete</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ============ Reports & Analytics ============ -->
                <?php
                $weeklySummary       = $weeklySummary ?? ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d'), 'total_count' => 0, 'total_amount' => 0.0, 'daily_average' => 0.0, 'cooperative_share_all' => 0.0, 'owner_share_all' => 0.0];
                $monthlySummary      = $monthlySummary ?? ['total_count' => 0, 'active_days' => 0, 'total_amount' => 0.0, 'cooperative_share_all' => 0.0, 'owner_share_all' => 0.0];
                $monthlyTrend        = $monthlyTrend ?? [];
                $financialCategories = $financialCategories ?? [];
                $sixMonthTotal       = array_sum(array_map(static fn (array $m): float => (float) ($m['total'] ?? 0.0), $monthlyTrend));
                ?>
                <section class="module" id="reports" aria-labelledby="reports-title">
                    <div class="module-head">
                        <div>
                            <h2 id="reports-title">Reports &amp; Analytics</h2>
                            <p class="module-sub">Weekly &amp; monthly collection analytics, split totals, category breakdown, and live CSV exports.</p>
                        </div>
                    </div>

                    <div class="stat-grid analytics-kpis" aria-label="Weekly and monthly analytics highlights">
                        <article class="stat stat--green">
                            <span class="stat-icon" aria-hidden="true"><?= icon('banknote') ?></span>
                            <p class="stat-label">Weekly collections (7 days)</p>
                            <p class="stat-value"><?= e(money($weeklySummary['total_amount'])) ?></p>
                            <p class="stat-meta"><?= (int) $weeklySummary['total_count'] ?> receipt(s) · avg <?= e(money($weeklySummary['daily_average'])) ?>/day</p>
                        </article>
                        <article class="stat stat--violet">
                            <span class="stat-icon" aria-hidden="true"><?= icon('chart') ?></span>
                            <p class="stat-label">Monthly collections (<?= e(date('M Y')) ?>)</p>
                            <p class="stat-value"><?= e(money($monthlySummary['total_amount'])) ?></p>
                            <p class="stat-meta"><?= (int) $monthlySummary['total_count'] ?> receipt(s) across <?= (int) $monthlySummary['active_days'] ?> active day(s)</p>
                        </article>
                        <article class="stat stat--amber">
                            <span class="stat-icon" aria-hidden="true"><?= icon('wallet') ?></span>
                            <p class="stat-label">Monthly cooperative share</p>
                            <p class="stat-value"><?= e(money($monthlySummary['cooperative_share_all'])) ?></p>
                            <p class="stat-meta">From stored creation-time split snapshots</p>
                        </article>
                        <article class="stat stat--slate">
                            <span class="stat-icon" aria-hidden="true"><?= icon('building') ?></span>
                            <p class="stat-label">Monthly owner remittances</p>
                            <p class="stat-value"><?= e(money($monthlySummary['owner_share_all'])) ?></p>
                            <p class="stat-meta">From stored creation-time split snapshots</p>
                        </article>
                    </div>

                    <div class="analytics-charts">
                        <article class="panel analytics-card">
                            <div class="analytics-card__head">
                                <div>
                                    <h3>Weekly collections · Last 7 days</h3>
                                    <p class="panel-sub"><?= e($weeklySummary['start_date']) ?> to <?= e($weeklySummary['end_date']) ?></p>
                                </div>
                                <strong class="analytics-card__total"><?= e(money($weeklySummary['total_amount'])) ?></strong>
                            </div>
                            <div class="bars bars--analytics" role="img" aria-label="Weekly collections bar chart for the last 7 days">
                                <?php foreach ($weeklyTrend as $day): ?>
                                    <span class="bar<?= $day['highlight'] ? ' bar--today' : '' ?>" style="--h: <?= (int) $day['height'] ?>%" title="<?= e($day['title']) ?>"></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="bars-labels" aria-hidden="true">
                                <?php foreach ($weeklyTrend as $day): ?>
                                    <span><?= e($day['day']) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="analytics-card__foot">
                                <span>Coop share: <strong><?= e(money($weeklySummary['cooperative_share_all'])) ?></strong></span>
                                <span>Owner share: <strong><?= e(money($weeklySummary['owner_share_all'])) ?></strong></span>
                            </div>
                        </article>

                        <article class="panel analytics-card">
                            <div class="analytics-card__head">
                                <div>
                                    <h3>Monthly collections trend · Last 6 months</h3>
                                    <p class="panel-sub">Stored historical remittance totals</p>
                                </div>
                                <strong class="analytics-card__total"><?= e(money($sixMonthTotal)) ?></strong>
                            </div>
                            <div class="bars bars--analytics" role="img" aria-label="Monthly collections bar chart for the last 6 months">
                                <?php foreach ($monthlyTrend as $monthBar): ?>
                                    <span class="bar<?= $monthBar['highlight'] ? ' bar--today' : '' ?>" style="--h: <?= (int) $monthBar['height'] ?>%" title="<?= e($monthBar['title']) ?>"></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="bars-labels" aria-hidden="true">
                                <?php foreach ($monthlyTrend as $monthBar): ?>
                                    <span><?= e($monthBar['label']) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="analytics-card__foot">
                                <span><?= e(date('F Y')) ?>: <strong><?= (int) $monthlySummary['total_count'] ?> receipt(s)</strong></span>
                                <span>Month total: <strong><?= e(money($monthlySummary['total_amount'])) ?></strong></span>
                            </div>
                        </article>
                    </div>

                    <div class="panel panel--flush">
                        <div class="overview-panel-head">
                            <div>
                                <h3>Monthly financial breakdown by category</h3>
                                <p class="panel-sub">Income and expense subtotals for <?= e(date('F Y')) ?></p>
                            </div>
                            <a class="btn btn--ghost btn--sm" href="#financial-records">Manage ledger</a>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th class="td-num">Entries</th>
                                        <th class="td-num">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($financialCategories === []): ?>
                                        <tr>
                                            <td colspan="5">No categorized financial records recorded for <?= e(date('F Y')) ?> yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($financialCategories as $cat): ?>
                                        <tr>
                                            <td data-label="Category"><strong><?= e($cat['category']) ?></strong></td>
                                            <td data-label="Type">
                                                <span class="type type--<?= $cat['entry_type'] === 'expense' ? 'out' : 'in' ?>">
                                                    <?= $cat['entry_type'] === 'expense' ? 'Expense' : 'Income' ?>
                                                </span>
                                            </td>
                                            <td data-label="Status">
                                                <span class="badge badge--plain <?= $cat['status'] === 'Posted' ? 'badge--green' : 'badge--amber' ?>">
                                                    <?= e($cat['status']) ?>
                                                </span>
                                            </td>
                                            <td class="td-num" data-label="Entries"><?= (int) $cat['entry_count'] ?></td>
                                            <td class="td-num <?= $cat['entry_type'] === 'expense' ? 'amount-out' : 'amount-in' ?>" data-label="Total">
                                                <?= e(money((float) $cat['total_amount'])) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <h3 class="analytics-subhead">CSV data exports</h3>
                    <div class="report-grid">
                        <?php foreach ($reports as $report): ?>
                            <article class="panel report-card">
                                <span class="report-icon<?= $report['tone'] !== '' ? ' ' . e($report['tone']) : '' ?>" aria-hidden="true"><?= icon($report['icon']) ?></span>
                                <h3><?= e($report['title']) ?></h3>
                                <p><?= e($report['description']) ?></p>
                                <small class="report-meta"><?= e($report['meta']) ?></small>
                                <div class="report-actions">
                                    <a class="btn btn--ghost btn--sm" href="/reports/export?type=<?= e(rawurlencode($report['exportType'])) ?>">
                                        <?= icon('download') ?>
                                        Download CSV
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- ============ Settings ============ -->
                <section class="module" id="settings" aria-labelledby="settings-title">
                    <div class="module-head">
                        <div>
                            <h2 id="settings-title">Settings</h2>
                            <p class="module-sub">Profile and account security.</p>
                        </div>
                    </div>

                    <div class="settings-grid">
                        <form class="settings-card settings-card--wide" method="post" action="/dashboard/action">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="save_profile">
                            <fieldset>
                                <legend>Profile</legend>
                                <p class="settings-sub">Shown on official receipts and exported reports.</p>
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="full-name">Full name</label>
                                        <input id="full-name" name="full_name" type="text" value="<?= e($profile['name']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="email">Email address</label>
                                        <input id="email" name="email" type="email" value="<?= e($profile['email']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="username">Username</label>
                                        <input id="username" name="username" type="text" value="<?= e($profile['username']) ?>" autocomplete="username">
                                    </div>
                                    <div class="field">
                                        <label for="role">Role</label>
                                        <input id="role" type="text" value="<?= e((string) ($profile['role_label'] ?? $profile['role'])) ?>" readonly aria-readonly="true" title="Assigned by Fleet Administrator">
                                    </div>
                                </div>
                                <div class="settings-actions">
                                    <button class="btn btn--primary" type="submit">Save changes</button>
                                </div>
                            </fieldset>
                        </form>

                        <form class="settings-card settings-card--wide" method="post" action="/dashboard/action">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_password">
                            <fieldset>
                                <legend>Security</legend>
                                <p class="settings-sub">Choose a strong password with at least 8 characters.</p>
                                <div class="form-grid form-grid--three">
                                    <div class="field">
                                        <label for="current-password">Current password</label>
                                        <input id="current-password" name="current_password" type="password" placeholder="Enter current password" autocomplete="current-password">
                                    </div>
                                    <div class="field">
                                        <label for="new-password">New password</label>
                                        <input id="new-password" name="new_password" type="password" placeholder="Enter new password" autocomplete="new-password">
                                    </div>
                                    <div class="field">
                                        <label for="confirm-password">Confirm new password</label>
                                        <input id="confirm-password" name="confirm_password" type="password" placeholder="Repeat new password" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="settings-actions">
                                    <button class="btn btn--ghost" type="reset">Discard</button>
                                    <button class="btn btn--primary" type="submit">Update password</button>
                                </div>
                            </fieldset>
                        </form>

                        <?php
                        $activeSplit  = $activeSplit ?? ['cooperative_percent' => '60.00', 'owner_percent' => '40.00', 'updated_by_name' => null, 'effective_from' => null];
                        $splitHistory = $splitHistory ?? [];
                        ?>
                        <div class="settings-card settings-card--wide">
                            <?php if (!empty($isAdmin)): ?>
                                <form method="post" action="/dashboard/action">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_split_settings">
                                    <fieldset>
                                        <legend>Collection Distribution Split (Admin Only)</legend>
                                        <p class="settings-sub">
                                            Active default for new collections: <strong><?= e($activeSplit['cooperative_percent']) ?>%</strong> Cooperative / <strong><?= e($activeSplit['owner_percent']) ?>%</strong> Owner. Existing historical collections always keep their original recorded snapshot.
                                        </p>
                                        <div class="form-grid form-grid--three">
                                            <div class="field">
                                                <label for="split-coop-percent">Cooperative %</label>
                                                <input id="split-coop-percent" name="cooperative_percent" type="number" min="0" max="100" step="0.01" required value="<?= e($activeSplit['cooperative_percent']) ?>">
                                            </div>
                                            <div class="field">
                                                <label for="split-owner-percent">Owner %</label>
                                                <input id="split-owner-percent" name="owner_percent" type="number" min="0" max="100" step="0.01" required value="<?= e($activeSplit['owner_percent']) ?>">
                                            </div>
                                            <div class="field">
                                                <label for="split-notes">Change Note (Optional)</label>
                                                <input id="split-notes" name="notes" type="text" maxlength="255" placeholder="Reason for rate update">
                                            </div>
                                        </div>
                                        <div class="settings-actions">
                                            <button class="btn btn--primary" type="submit">Update split rates</button>
                                        </div>
                                    </fieldset>
                                </form>
                            <?php else: ?>
                                <fieldset>
                                    <legend>Collection Distribution Split</legend>
                                    <p class="settings-sub">
                                        Current active split for newly recorded collections:
                                        <strong><?= e($activeSplit['cooperative_percent']) ?>%</strong> Cooperative /
                                        <strong><?= e($activeSplit['owner_percent']) ?>%</strong> Owner
                                        (managed by Fleet Administrator).
                                    </p>
                                </fieldset>
                            <?php endif; ?>

                            <?php if ($splitHistory !== []): ?>
                                <p class="settings-sub" style="margin-top: 14px;">Recent configuration audit trail:</p>
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Coop %</th>
                                                <th>Owner %</th>
                                                <th>Status</th>
                                                <th>Updated By</th>
                                                <th>Effective From</th>
                                                <th>Notes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($splitHistory as $entry): ?>
                                                <tr>
                                                    <td data-label="Coop %"><?= e($entry['cooperative_percent']) ?>%</td>
                                                    <td data-label="Owner %"><?= e($entry['owner_percent']) ?>%</td>
                                                    <td data-label="Status">
                                                        <span class="badge <?= $entry['is_active'] ? 'badge--green' : 'badge--slate' ?>">
                                                            <?= $entry['is_active'] ? 'Active' : 'Archived' ?>
                                                        </span>
                                                    </td>
                                                    <td data-label="Updated By"><?= e((string) ($entry['updated_by_name'] ?? 'System')) ?></td>
                                                    <td data-label="Effective From"><?= e((string) ($entry['effective_from'] ?? '—')) ?></td>
                                                    <td data-label="Notes"><?= !empty($entry['notes']) ? e($entry['notes']) : '—' ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- ============ Fleet Modals (Phase 3) ============ -->
    <dialog class="fleet-dialog" id="create-taxi-dialog" aria-labelledby="create-taxi-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_taxi">
            <div class="fleet-dialog__head">
                <h3 id="create-taxi-title">Add Taxi Unit</h3>
                <button type="button" class="icon-btn" data-close-dialog="create-taxi-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="create-taxi-number">Taxi Number</label>
                    <input id="create-taxi-number" name="taxi_number" type="text" required minlength="2" maxlength="50" placeholder="e.g. TX-07">
                </div>
                <div class="field">
                    <label for="create-plate-number">Plate Number</label>
                    <input id="create-plate-number" name="plate_number" type="text" required minlength="3" maxlength="50" placeholder="e.g. ABC-1234">
                </div>
                <div class="field">
                    <label for="create-taxi-owner">Owner</label>
                    <select id="create-taxi-owner" name="owner_id" data-searchable-select data-search-placeholder="Search or select owner…" required>
                        <option value="">Select owner…</option>
                        <?php foreach ($owners as $owner): ?>
                            <option value="<?= (int) $owner['id'] ?>"><?= e($owner['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="create-taxi-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Save Taxi</button>
            </div>
        </form>
    </dialog>

    <dialog class="fleet-dialog" id="edit-taxi-dialog" aria-labelledby="edit-taxi-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_taxi">
            <input type="hidden" name="id" id="edit-taxi-id" value="">
            <div class="fleet-dialog__head">
                <h3 id="edit-taxi-title">Edit Taxi Unit</h3>
                <button type="button" class="icon-btn" data-close-dialog="edit-taxi-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="edit-taxi-number">Taxi Number</label>
                    <input id="edit-taxi-number" name="taxi_number" type="text" required minlength="2" maxlength="50">
                </div>
                <div class="field">
                    <label for="edit-plate-number">Plate Number</label>
                    <input id="edit-plate-number" name="plate_number" type="text" required minlength="3" maxlength="50">
                </div>
                <div class="field">
                    <label for="edit-taxi-owner-id">Owner</label>
                    <select id="edit-taxi-owner-id" name="owner_id" data-searchable-select data-search-placeholder="Search or select owner…" required>
                        <option value="">Select owner…</option>
                        <?php foreach ($owners as $owner): ?>
                            <option value="<?= (int) $owner['id'] ?>"><?= e($owner['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="edit-taxi-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Update Taxi</button>
            </div>
        </form>
    </dialog>

    <dialog class="fleet-dialog" id="create-driver-dialog" aria-labelledby="create-driver-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_driver">
            <div class="fleet-dialog__head">
                <h3 id="create-driver-title">Add Driver</h3>
                <button type="button" class="icon-btn" data-close-dialog="create-driver-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="create-driver-name">Driver Name</label>
                    <input id="create-driver-name" name="name" type="text" required minlength="2" maxlength="150" placeholder="e.g. R. Bautista">
                </div>
                <div class="field">
                    <label for="create-driver-contact">Contact Number</label>
                    <input id="create-driver-contact" name="contact_number" type="text" required minlength="5" maxlength="50" placeholder="e.g. 555-0199">
                </div>
                <div class="field">
                    <label for="create-driver-address">Address</label>
                    <input id="create-driver-address" name="address" type="text" required minlength="5" maxlength="255" placeholder="Street, City">
                </div>
                <div class="field">
                    <label for="create-driver-applied">Application Date</label>
                    <input id="create-driver-applied" name="application_date" type="date" required value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="create-driver-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Save Driver</button>
            </div>
        </form>
    </dialog>

    <dialog class="fleet-dialog" id="edit-driver-dialog" aria-labelledby="edit-driver-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_driver">
            <input type="hidden" name="id" id="edit-driver-id" value="">
            <div class="fleet-dialog__head">
                <h3 id="edit-driver-title">Edit Driver</h3>
                <button type="button" class="icon-btn" data-close-dialog="edit-driver-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="edit-driver-name">Driver Name</label>
                    <input id="edit-driver-name" name="name" type="text" required minlength="2" maxlength="150">
                </div>
                <div class="field">
                    <label for="edit-driver-contact">Contact Number</label>
                    <input id="edit-driver-contact" name="contact_number" type="text" required minlength="5" maxlength="50">
                </div>
                <div class="field">
                    <label for="edit-driver-address">Address</label>
                    <input id="edit-driver-address" name="address" type="text" required minlength="5" maxlength="255">
                </div>
                <div class="field">
                    <label for="edit-driver-applied">Application Date</label>
                    <input id="edit-driver-applied" name="application_date" type="date" required>
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="edit-driver-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Update Driver</button>
            </div>
        </form>
    </dialog>

    <dialog class="fleet-dialog" id="create-owner-dialog" aria-labelledby="create-owner-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_owner">
            <div class="fleet-dialog__head">
                <h3 id="create-owner-title">Add Owner</h3>
                <button type="button" class="icon-btn" data-close-dialog="create-owner-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="create-owner-name">Owner / Fleet Name</label>
                    <input id="create-owner-name" name="name" type="text" required minlength="2" maxlength="150" placeholder="e.g. Reyes Fleet Corp.">
                </div>
                <div class="field">
                    <label for="create-owner-contact">Contact Number</label>
                    <input id="create-owner-contact" name="contact_number" type="text" required minlength="5" maxlength="50" placeholder="e.g. +1 (555) 0155">
                </div>
                <div class="field">
                    <label for="create-owner-address">Address</label>
                    <input id="create-owner-address" name="address" type="text" required minlength="5" maxlength="255" placeholder="Street, City">
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="create-owner-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Save Owner</button>
            </div>
        </form>
    </dialog>

    <dialog class="fleet-dialog" id="edit-owner-dialog" aria-labelledby="edit-owner-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_owner">
            <input type="hidden" name="id" id="edit-owner-id" value="">
            <div class="fleet-dialog__head">
                <h3 id="edit-owner-title">Edit Owner</h3>
                <button type="button" class="icon-btn" data-close-dialog="edit-owner-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="edit-owner-name">Owner / Fleet Name</label>
                    <input id="edit-owner-name" name="name" type="text" required minlength="2" maxlength="150">
                </div>
                <div class="field">
                    <label for="edit-owner-contact">Contact Number</label>
                    <input id="edit-owner-contact" name="contact_number" type="text" required minlength="5" maxlength="50">
                </div>
                <div class="field">
                    <label for="edit-owner-address">Address</label>
                    <input id="edit-owner-address" name="address" type="text" required minlength="5" maxlength="255">
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="edit-owner-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Update Owner</button>
            </div>
        </form>
    </dialog>

    <!-- ============ Financial Modals (Phase 5) ============ -->
    <dialog class="fleet-dialog" id="create-financial-dialog" aria-labelledby="create-financial-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="new_entry">
            <div class="fleet-dialog__head">
                <h3 id="create-financial-title">New Financial Entry</h3>
                <button type="button" class="icon-btn" data-close-dialog="create-financial-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="create-fin-date">Date</label>
                    <input id="create-fin-date" name="record_date" type="date" required value="<?= e(date('Y-m-d')) ?>">
                </div>
                <div class="field">
                    <label for="create-fin-ref">Reference Code</label>
                    <input id="create-fin-ref" name="reference_code" type="text" required minlength="2" maxlength="50" placeholder="e.g. INV-2205">
                </div>
                <div class="field">
                    <label for="create-fin-cat">Category</label>
                    <input id="create-fin-cat" name="category" type="text" required minlength="2" maxlength="120" placeholder="e.g. Fuel &amp; lubricants">
                </div>
                <div class="field">
                    <label for="create-fin-type">Entry Type</label>
                    <select id="create-fin-type" name="entry_type" required>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
                <div class="field">
                    <label for="create-fin-amount">Amount</label>
                    <input id="create-fin-amount" name="amount" type="number" min="0.01" step="0.01" required placeholder="0.00">
                </div>
                <?php if (!empty($isAdmin)): ?>
                    <div class="field">
                        <label for="create-fin-status">Initial Status</label>
                        <select id="create-fin-status" name="status">
                            <option value="Pending">Pending (awaiting review)</option>
                            <option value="Posted">Posted (approved)</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="create-fin-notes">Notes (Optional)</label>
                    <input id="create-fin-notes" name="notes" type="text" maxlength="255" placeholder="Details or invoice remarks">
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="create-financial-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Save Entry</button>
            </div>
        </form>
    </dialog>

    <dialog class="fleet-dialog" id="edit-financial-dialog" aria-labelledby="edit-financial-title">
        <form method="post" action="/dashboard/action">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_financial_record">
            <input type="hidden" name="id" id="edit-fin-id" value="">
            <div class="fleet-dialog__head">
                <h3 id="edit-financial-title">Edit Financial Entry</h3>
                <button type="button" class="icon-btn" data-close-dialog="edit-financial-dialog" aria-label="Close modal"><?= icon('close') ?></button>
            </div>
            <div class="fleet-dialog__body">
                <div class="field">
                    <label for="edit-fin-date">Date</label>
                    <input id="edit-fin-date" name="record_date" type="date" required>
                </div>
                <div class="field">
                    <label for="edit-fin-ref">Reference Code</label>
                    <input id="edit-fin-ref" name="reference_code" type="text" required minlength="2" maxlength="50">
                </div>
                <div class="field">
                    <label for="edit-fin-cat">Category</label>
                    <input id="edit-fin-cat" name="category" type="text" required minlength="2" maxlength="120">
                </div>
                <div class="field">
                    <label for="edit-fin-type">Entry Type</label>
                    <select id="edit-fin-type" name="entry_type" required>
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </div>
                <div class="field">
                    <label for="edit-fin-amount">Amount</label>
                    <input id="edit-fin-amount" name="amount" type="number" min="0.01" step="0.01" required>
                </div>
                <div class="field">
                    <label for="edit-fin-notes">Notes (Optional)</label>
                    <input id="edit-fin-notes" name="notes" type="text" maxlength="255">
                </div>
            </div>
            <div class="fleet-dialog__foot">
                <button type="button" class="btn btn--ghost" data-close-dialog="edit-financial-dialog">Cancel</button>
                <button type="submit" class="btn btn--primary">Update Entry</button>
            </div>
        </form>
    </dialog>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
    <script type="module" src="<?= e(Vite::asset('resources/js/dashboard.js')) ?>"></script>
</body>
</html>
