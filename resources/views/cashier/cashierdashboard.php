<?php

use App\Core\Vite;

$flash       = $flash ?? null;
$profile     = $profile ?? ['name' => 'Cashier', 'role_label' => 'Cashier', 'initials' => 'CS'];
$navFlags    = $navFlags ?? ['isAdmin' => false, 'canAccessDashboard' => false, 'canAccessCashier' => true];
$activeSplit = $activeSplit ?? ['cooperative_percent' => '60.00', 'owner_percent' => '40.00'];
$filters     = $filters ?? [
    'dateParam'   => date('Y-m-d'),
    'dateInput'   => date('Y-m-d'),
    'isAllDates'  => false,
    'isToday'     => true,
    'scopeLabel'  => 'Today',
    'status'      => 'all',
    'sort'        => 'newest',
    'q'           => '',
    'queryString' => 'date=' . date('Y-m-d'),
];
$openCount   = (int) ($summary['openCount'] ?? 0);
$closedCount = (int) ($summary['closedCount'] ?? 0);
$returnToUrl = '/cashierdashboard?' . $filters['queryString'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Cashier desk · ALTSCOLLECT</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/cashier.css')) ?>">
</head>
<body>
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <!-- Sidebar -->
        <?php
        $activePage     = 'cashierdashboard';
        $sidebarId      = 'app-sidebar';
        $sidebarProfile = $profile;
        $sidebarCounts  = [];
        require VIEWS_PATH . '/partials/sidebar.php';
        ?>
        <!-- /Sidebar -->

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
                        <h1>Cashier desk</h1>
                        <p><?= e($todayLabel) ?></p>
                    </div>
                </div>
                <div class="topbar-actions">
                    <span class="period-label"><?= e($filters['scopeLabel']) ?> · Split <?= e($activeSplit['cooperative_percent']) ?>% / <?= e($activeSplit['owner_percent']) ?>%</span>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick navigation">
                <?php if (!empty($navFlags['canAccessDashboard'])): ?>
                    <a class="quick-pill" href="/dashboard">Dashboard</a>
                <?php endif; ?>
                <a class="quick-pill is-active" href="/cashierdashboard" aria-current="page">Cashier Desk</a>
                <a class="quick-pill" href="/collections">Collections History</a>
                <?php if (!empty($navFlags['isAdmin'])): ?>
                    <a class="quick-pill" href="/users">Staff Users</a>
                <?php endif; ?>
                <?php if (empty($navFlags['canAccessDashboard'])): ?>
                    <a class="quick-pill" href="/profile">Account Settings</a>
                <?php endif; ?>
            </nav>

            <main class="content" id="overview">
                <?php if ($flash !== null): ?>
                    <div class="flash flash--<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
                <?php endif; ?>

                <section class="welcome" aria-labelledby="welcome-title">
                    <div>
                        <p class="eyebrow">Cashier dashboard</p>
                        <h2 id="welcome-title">Welcome back, <?= e($profile['name']) ?></h2>
                        <p class="welcome-copy">Record remittances and keep every taxi ledger balanced before the desk closes.</p>
                    </div>
                    <span class="welcome-date"><?= e($filters['scopeLabel']) ?> · <?= e($todayLabel) ?></span>
                </section>

                <section class="stats" aria-label="Collection summary">
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label"><?= $filters['isToday'] ? 'Collected today' : 'Collected (' . e($filters['scopeLabel']) . ')' ?></span>
                            <span class="stat-icon" aria-hidden="true"><?= icon('banknote') ?></span>
                        </div>
                        <p class="stat-value" id="stat-collected"><?= e(money($summary['totalCollected'])) ?></p>
                        <p class="stat-note" id="stat-collected-note"><?= $closedCount ?> of <?= (int) $summary['transactions'] ?> collections closed</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Outstanding</span>
                            <span class="stat-icon" aria-hidden="true"><?= icon('document') ?></span>
                        </div>
                        <p class="stat-value" id="stat-outstanding"><?= e(money($summary['outstanding'])) ?></p>
                        <p class="stat-note" id="stat-outstanding-note"><?= $openCount ?> open collections</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Cooperative share</span>
                            <span class="stat-icon" aria-hidden="true"><?= icon('wallet') ?></span>
                        </div>
                        <p class="stat-value" id="stat-coop"><?= e(money($summary['cooperativeShare'])) ?></p>
                        <p class="stat-note">Active rate: <?= e($activeSplit['cooperative_percent']) ?>% (snapshot-preserved)</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Owner share</span>
                            <span class="stat-icon" aria-hidden="true"><?= icon('users') ?></span>
                        </div>
                        <p class="stat-value" id="stat-owner"><?= e(money($summary['ownerShare'])) ?></p>
                        <p class="stat-note">Active rate: <?= e($activeSplit['owner_percent']) ?>% (snapshot-preserved)</p>
                    </article>
                </section>

                <section class="panel section-panel" id="pending-payments" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">Ledger</p>
                            <h3 id="pending-payments-title">Driver remittances</h3>
                            <p>Each recorded row locks in its split percentage snapshot and exact centavo shares.</p>
                        </div>
                        <button class="btn btn--primary" type="button" id="add-payment-button">
                            <?= icon('plus') ?>
                            Add payment
                        </button>
                    </div>

                    <div
                        class="ledger-toolbar"
                        data-ledger-controls
                        data-ledger-mode="cashier"
                        data-ledger-page="/cashierdashboard"
                        data-today="<?= e(date('Y-m-d')) ?>"
                        data-date-param="<?= e($filters['dateParam']) ?>"
                    >
                        <label class="ledger-search-wrap">
                            <?= icon('search') ?>
                            <input
                                type="search"
                                class="ledger-search"
                                placeholder="Search receipt, driver, taxi, owner, or remarks…"
                                value="<?= e($filters['q']) ?>"
                                aria-label="Search driver remittances"
                                data-ledger-search
                            >
                        </label>

                        <div class="ledger-toolbar__filters">
                            <div class="status-pills" role="group" aria-label="Filter by status">
                                <?php foreach (['all' => 'All', 'Open' => 'Open', 'Closed' => 'Closed'] as $statusVal => $statusLabel): ?>
                                    <button
                                        type="button"
                                        class="status-pill<?= $filters['status'] === $statusVal ? ' is-active' : '' ?>"
                                        aria-pressed="<?= $filters['status'] === $statusVal ? 'true' : 'false' ?>"
                                        data-ledger-status="<?= e($statusVal) ?>"
                                    >
                                        <?= e($statusLabel) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>

                            <div class="date-filter-group">
                                <input
                                    type="date"
                                    class="ledger-date-input"
                                    value="<?= e($filters['dateInput']) ?>"
                                    aria-label="Filter by collection date"
                                    data-ledger-date
                                >
                                <button
                                    type="button"
                                    class="btn btn--sm date-preset-btn<?= $filters['isToday'] ? ' is-active' : '' ?>"
                                    data-ledger-today
                                >
                                    Today
                                </button>
                                <button
                                    type="button"
                                    class="btn btn--sm date-preset-btn<?= $filters['isAllDates'] ? ' is-active' : '' ?>"
                                    data-ledger-all-dates
                                >
                                    All dates
                                </button>
                            </div>

                            <label class="ledger-sort-wrap">
                                <span class="sr-only">Sort order</span>
                                <select class="ledger-sort-select" aria-label="Sort ledger" data-ledger-sort>
                                    <option value="newest"<?= $filters['sort'] === 'newest' ? ' selected' : '' ?>>Newest first</option>
                                    <option value="oldest"<?= $filters['sort'] === 'oldest' ? ' selected' : '' ?>>Oldest first</option>
                                </select>
                            </label>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="table--payments">
                            <thead>
                                <tr>
                                    <th scope="col">Receipt</th>
                                    <th scope="col">Driver</th>
                                    <th scope="col">Taxi unit</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col" class="td-num">Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Remarks</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody id="payment-rows">
                                <?php if ($collections === []): ?>
                                    <tr class="ledger-empty-static">
                                        <td colspan="9">No collections recorded for <?= e(strtolower($filters['scopeLabel'])) ?>. Click "Add payment" to record one.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($collections as $collection): ?>
                                    <?php
                                    $searchHaystack = strtolower(trim(
                                        $collection['receipt_number'] . ' ' .
                                        $collection['driver_name'] . ' ' .
                                        $collection['taxi_number'] . ' ' .
                                        $collection['plate_number'] . ' ' .
                                        $collection['owner_name'] . ' ' .
                                        $collection['remarks']
                                    ));
                                    ?>
                                    <tr
                                        data-ledger-row
                                        data-id="<?= (int) $collection['id'] ?>"
                                        data-date="<?= e($collection['collection_date']) ?>"
                                        data-status="<?= e($collection['status']) ?>"
                                        data-amount="<?= e((string) $collection['amount']) ?>"
                                        data-search="<?= e($searchHaystack) ?>"
                                    >
                                        <td data-label="Receipt"><strong class="mono"><?= e($collection['receipt_number']) ?></strong></td>
                                        <td data-label="Driver"><strong><?= e($collection['driver_name']) ?></strong></td>
                                        <td data-label="Taxi unit"><span class="mono"><?= e($collection['taxi_number']) ?></span></td>
                                        <td data-label="Owner"><?= e($collection['owner_name']) ?></td>
                                        <td class="td-num" data-label="Amount"><?= e(money((float) $collection['amount'])) ?></td>
                                        <td data-label="Status">
                                            <span class="<?= $collection['status'] === 'Closed' ? 'payment-status-paid' : 'payment-status-pending' ?>">
                                                <?= e($collection['status']) ?>
                                            </span>
                                        </td>
                                        <td data-label="Date"><?= e($collection['date_label']) ?></td>
                                        <td data-label="Remarks"><?= $collection['remarks'] !== '' ? e($collection['remarks']) : '—' ?></td>
                                        <td data-label="Action">
                                            <?php if ($collection['status'] === 'Open'): ?>
                                                <form class="inline-action-form" method="post" action="/cashier/collections/<?= (int) $collection['id'] ?>/close">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="return_to" value="<?= e($returnToUrl) ?>" data-return-to-input>
                                                    <button class="btn--sm" type="submit">Close</button>
                                                </form>
                                            <?php else: ?>
                                                <span>Finalized</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="ledger-empty-filter" class="ledger-empty-filter" hidden>
                                    <td colspan="9">No collections match your current filters.</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" id="payment-summary">Showing <?= count($collections) ?> collections · <?= $openCount ?> open</td>
                                    <td class="td-num"><strong id="payment-outstanding"><?= e(money($summary['outstanding'])) ?></strong></td>
                                    <td colspan="4">Total outstanding (visible)</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <dialog class="payment-dialog" id="payment-dialog" aria-labelledby="payment-dialog-title">
        <form id="payment-form" method="post" action="/cashier/collections">
            <?= csrf_field() ?>
            <div class="payment-dialog__heading">
                <div>
                    <p class="eyebrow">Driver payments</p>
                    <h2 id="payment-dialog-title">Add payment</h2>
                </div>
                <button class="icon-btn" type="button" id="close-payment-button" aria-label="Close dialog">
                    <?= icon('close') ?>
                </button>
            </div>
            <label>
                Driver
                <select name="driver_id" data-searchable-select data-search-placeholder="Search or select driver…" required>
                    <option value="" disabled selected>Select driver</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?= (int) $driver['id'] ?>"><?= e($driver['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Taxi unit
                <select name="taxi_id" id="payment-unit" data-searchable-select data-search-placeholder="Search taxi no., plate, or owner…" required>
                    <option value="" disabled selected>Select taxi</option>
                    <?php foreach ($taxis as $taxi): ?>
                        <option
                            value="<?= (int) $taxi['id'] ?>"
                            data-owner="<?= e($taxi['owner_name']) ?>"
                            data-search-terms="<?= e($taxi['taxi_number'] . ' ' . $taxi['plate_number'] . ' ' . $taxi['owner_name']) ?>"
                        >
                            <?= e($taxi['taxi_number']) ?> (<?= e($taxi['plate_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Owner
                <input id="payment-owner" type="text" placeholder="Filled from the selected taxi" readonly>
            </label>
            <label>
                Amount
                <input id="payment-amount" name="amount" type="number" min="0.01" step="0.01" required placeholder="0.00">
            </label>
            <p class="split-preview" id="split-preview" data-coop-percent="<?= e($activeSplit['cooperative_percent']) ?>" data-owner-percent="<?= e($activeSplit['owner_percent']) ?>"></p>
            <label>
                Status
                <select name="status" required>
                    <option value="Open">Open</option>
                    <option value="Closed">Closed</option>
                </select>
            </label>
            <label>
                Collection date
                <input name="collection_date" type="date" value="<?= e(date('Y-m-d')) ?>" required>
            </label>
            <label>
                Remarks
                <input name="remarks" type="text" maxlength="255" placeholder="Optional">
            </label>
            <div class="payment-dialog__actions">
                <button class="btn" type="button" id="cancel-payment-button">Cancel</button>
                <button class="btn btn--primary" type="submit">Add payment</button>
            </div>
        </form>
    </dialog>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
    <script type="module" src="<?= e(Vite::asset('resources/js/cashier.js')) ?>"></script>
</body>
</html>
