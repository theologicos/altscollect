<?php

use App\Core\Vite;

$flash       = $flash ?? null;
$profile     = $profile ?? ['name' => 'Staff', 'role_label' => 'Staff', 'initials' => 'ST'];
$navFlags    = $navFlags ?? ['isAdmin' => false, 'canAccessDashboard' => false, 'canAccessCashier' => false];
$collections = $collections ?? [];
$summary     = $summary ?? ['open_count' => 0, 'closed_count' => 0, 'total_amount' => 0.0];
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

$openCollections   = (int) ($summary['open_count'] ?? 0);
$closedCollections = (int) ($summary['closed_count'] ?? 0);
$collectionTotal   = (float) ($summary['total_amount'] ?? 0.0);
$returnToUrl       = '/collections?' . $filters['queryString'];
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
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <?php
        $activePage     = 'collections';
        $sidebarId      = 'app-sidebar';
        $sidebarProfile = $profile;
        $sidebarCounts  = [];
        require VIEWS_PATH . '/partials/sidebar.php';
        ?>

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
                        <h1>Collections</h1>
                        <p><?= e($todayLabel) ?></p>
                    </div>
                </div>
                <div class="topbar-actions">
                    <?php if (!empty($navFlags['canAccessCashier'])): ?>
                        <a class="btn btn--back" href="/cashierdashboard"><?= icon('chevron') ?> Back to desk</a>
                    <?php else: ?>
                        <a class="btn btn--back" href="/dashboard"><?= icon('chevron') ?> Back to dashboard</a>
                    <?php endif; ?>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick navigation">
                <?php if (!empty($navFlags['canAccessDashboard'])): ?>
                    <a class="quick-pill" href="/dashboard">Dashboard</a>
                <?php endif; ?>
                <?php if (!empty($navFlags['canAccessCashier'])): ?>
                    <a class="quick-pill" href="/cashierdashboard">Cashier Desk</a>
                <?php endif; ?>
                <a class="quick-pill is-active" href="/collections" aria-current="page">Collections History</a>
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
                        <p class="eyebrow">Cashier ledger</p>
                        <h2 id="welcome-title">Driver collections</h2>
                        <p class="welcome-copy">Remittances for <?= e(strtolower($filters['scopeLabel'])) ?>, with taxi, owner, split snapshot, and current status.</p>
                    </div>
                    <span class="welcome-date"><?= e($filters['scopeLabel']) ?> · <?= $openCollections ?> open · <?= $closedCollections ?> closed</span>
                </section>

                <section class="panel section-panel" id="collections" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">History</p>
                            <h3 id="pending-payments-title">Collections ledger</h3>
                            <p><?= count($collections) ?> records · <?= $openCollections ?> awaiting close · select a row to view or print its receipt</p>
                        </div>
                        <?php if (!empty($navFlags['canAccessCashier'])): ?>
                            <a class="btn btn--primary" href="/cashierdashboard#pending-payments"><?= icon('plus') ?> Record collection</a>
                        <?php endif; ?>
                    </div>

                    <div
                        class="ledger-toolbar"
                        data-ledger-controls
                        data-ledger-mode="collections"
                        data-ledger-page="/collections"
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
                                aria-label="Search collections ledger"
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
                                    <th scope="col">Collection</th>
                                    <th scope="col">Driver</th>
                                    <th scope="col">Taxi unit</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col" class="td-num">Amount</th>
                                    <th scope="col">Split Snapshot</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Recorded</th>
                                    <th scope="col">Remarks</th>
                                    <th scope="col">Action</th>
                                </tr>
                            </thead>
                            <tbody id="collections-rows">
                                <?php if ($collections === []): ?>
                                    <tr class="ledger-empty-static">
                                        <td colspan="10">No collections recorded for <?= e(strtolower($filters['scopeLabel'])) ?>.</td>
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
                                    <tr class="row-clickable" tabindex="0"
                                        aria-label="View receipt for <?= e($collection['receipt_number']) ?>"
                                        data-collection="<?= e(json_encode($collection)) ?>"
                                        data-ledger-row
                                        data-id="<?= (int) $collection['id'] ?>"
                                        data-date="<?= e($collection['collection_date']) ?>"
                                        data-status="<?= e($collection['status']) ?>"
                                        data-amount="<?= e((string) $collection['amount']) ?>"
                                        data-search="<?= e($searchHaystack) ?>">
                                        <td data-label="Collection"><strong class="mono"><?= e($collection['receipt_number']) ?></strong></td>
                                        <td data-label="Driver"><?= e($collection['driver_name']) ?></td>
                                        <td data-label="Taxi unit"><span class="mono"><?= e($collection['taxi_number']) ?></span></td>
                                        <td data-label="Owner"><?= e($collection['owner_name']) ?></td>
                                        <td class="td-num" data-label="Amount"><?= e(money((float) $collection['amount'])) ?></td>
                                        <td data-label="Split"><?= e($collection['cooperative_percent_snapshot']) ?>% / <?= e($collection['owner_percent_snapshot']) ?>%</td>
                                        <td data-label="Status">
                                            <span class="<?= $collection['status'] === 'Closed' ? 'payment-status-paid' : 'payment-status-pending' ?>">
                                                <?= e($collection['status']) ?>
                                            </span>
                                        </td>
                                        <td data-label="Recorded"><?= e($collection['date_label']) ?><small>by <?= e($collection['recorded_by_name']) ?></small></td>
                                        <td data-label="Remarks"><?= $collection['remarks'] !== '' ? e($collection['remarks']) : '—' ?></td>
                                        <td data-label="Action">
                                            <?php if ($collection['status'] === 'Open'): ?>
                                                <form class="inline-action-form" method="post" action="/cashier/collections/<?= (int) $collection['id'] ?>/close">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="return_to" value="<?= e($returnToUrl) ?>" data-return-to-input>
                                                    <button class="btn--sm" type="submit">Close</button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn--sm" type="button" data-open-receipt>Receipt</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="ledger-empty-filter" class="ledger-empty-filter" hidden>
                                    <td colspan="10">No collections match your current filters.</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" id="collections-summary">Showing <?= count($collections) ?> collections · <?= $openCollections ?> open · <?= $closedCollections ?> closed</td>
                                    <td class="td-num"><strong id="collections-total"><?= e(money($collectionTotal)) ?></strong></td>
                                    <td colspan="5">Total recorded (visible)</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- ============ Official Collection Receipt Modal ============ -->
    <dialog class="receipt-dialog" id="receipt-dialog" aria-labelledby="receipt-dialog-title">
        <div class="receipt">
            <div class="receipt__head">
                <div>
                    <p class="eyebrow">ALTSCOLLECT Official Receipt</p>
                    <h2 id="receipt-dialog-title"><span id="rcpt-number">—</span></h2>
                </div>
                <span class="payment-status-paid" id="rcpt-status">Open</span>
                <button class="icon-btn receipt__actions" type="button" data-close-receipt aria-label="Close receipt">
                    <?= icon('close') ?>
                </button>
            </div>

            <div class="receipt__amount">
                <span>Collection Amount</span>
                <strong id="rcpt-amount">0.00</strong>
            </div>

            <dl class="receipt__details">
                <div>
                    <dt>Driver</dt>
                    <dd id="rcpt-driver">—</dd>
                </div>
                <div>
                    <dt>Taxi Unit</dt>
                    <dd id="rcpt-taxi">—</dd>
                </div>
                <div>
                    <dt>Owner</dt>
                    <dd id="rcpt-owner">—</dd>
                </div>
                <div>
                    <dt>Date &amp; Time</dt>
                    <dd id="rcpt-date">—</dd>
                </div>
                <div>
                    <dt>Recorded By</dt>
                    <dd id="rcpt-recorded-by">—</dd>
                </div>
                <div class="receipt__wide">
                    <dt>Distribution Snapshot</dt>
                    <dd id="rcpt-split">—</dd>
                </div>
                <div class="receipt__wide">
                    <dt>Remarks</dt>
                    <dd id="rcpt-remarks">—</dd>
                </div>
            </dl>

            <p class="receipt__note">Percentages and share amounts shown above were permanently captured when this collection was recorded.</p>

            <div class="receipt__actions">
                <button class="btn" type="button" data-close-receipt>Close</button>
                <button class="btn btn--primary" type="button" id="print-receipt-button">Print receipt</button>
            </div>
        </div>
    </dialog>

    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
    <script type="module" src="<?= e(Vite::asset('resources/js/cashier.js')) ?>"></script>
</body>
</html>
