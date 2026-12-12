<?php

use App\Core\Vite;

$flash       = $flash ?? null;
$profile     = $profile ?? ['name' => 'Cashier', 'role_label' => 'Cashier', 'initials' => 'CS'];
$navFlags    = $navFlags ?? ['isAdmin' => false, 'canAccessDashboard' => false, 'canAccessCashier' => true];
$activeSplit = $activeSplit ?? ['cooperative_percent' => '60.00', 'owner_percent' => '40.00'];
$openCount   = (int) ($summary['openCount'] ?? 0);
$closedCount = (int) ($summary['closedCount'] ?? 0);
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
        <aside class="sidebar" id="cashier-sidebar" aria-label="Cashier navigation" data-nav-drawer>
            <div class="sidebar-top">
                <a class="brand" href="<?= !empty($navFlags['canAccessDashboard']) ? '/dashboard' : '/cashierdashboard' ?>" aria-label="ALTSCOLLECT home">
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

            <nav class="nav" aria-label="Workspace navigation">
                <?php if (!empty($navFlags['canAccessDashboard'])): ?>
                    <p class="nav-label">Fleet Workspace</p>
                    <a class="nav-link" href="/dashboard">
                        <?= icon('grid', 'nav-icon') ?>
                        Fleet Dashboard
                    </a>
                <?php endif; ?>

                <p class="nav-label">Cashier Modules</p>
                <a class="nav-link is-active" href="/cashierdashboard" aria-current="page">
                    <?= icon('banknote', 'nav-icon') ?>
                    Cashier Desk
                </a>
                <a class="nav-link" href="/collections">
                    <?= icon('document', 'nav-icon') ?>
                    Collections History
                </a>

                <?php if (!empty($navFlags['isAdmin'])): ?>
                    <p class="nav-label">Administration</p>
                    <a class="nav-link" href="/users">
                        <?= icon('users', 'nav-icon') ?>
                        Staff Users
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-user">
                <span class="avatar" aria-hidden="true"><?= e($profile['initials']) ?></span>
                <span class="user-meta">
                    <strong><?= e($profile['name']) ?></strong>
                    <small><?= e($profile['role_label']) ?></small>
                </span>
                <form class="logout-form" method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="icon-btn icon-btn--light" type="submit" aria-label="Sign out">
                        <?= icon('logout') ?>
                    </button>
                </form>
            </div>
        </aside>
        <!-- /Sidebar -->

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
                        <h1>Cashier desk</h1>
                        <p><?= e($todayLabel) ?></p>
                    </div>
                </div>
                <div class="topbar-actions">
                    <span class="period-label">Active split: <?= e($activeSplit['cooperative_percent']) ?>% / <?= e($activeSplit['owner_percent']) ?>%</span>
                    <button class="icon-btn notification" type="button" aria-label="Notifications">
                        <?= icon('bell') ?>
                        <span class="ping" aria-hidden="true"></span>
                    </button>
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
                    <span class="welcome-date"><?= e($todayLabel) ?></span>
                </section>

                <section class="stats" aria-label="Collection summary">
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Collected today</span>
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
                                    <tr>
                                        <td colspan="9">No collections recorded for today yet. Click "Add payment" to record one.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($collections as $collection): ?>
                                    <tr>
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
                                                    <input type="hidden" name="return_to" value="/cashierdashboard">
                                                    <button class="btn--sm" type="submit">Close</button>
                                                </form>
                                            <?php else: ?>
                                                <span>Finalized</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" id="payment-summary">Showing <?= count($collections) ?> collections today · <?= $openCount ?> open</td>
                                    <td class="td-num"><strong id="payment-outstanding"><?= e(money($summary['outstanding'])) ?></strong></td>
                                    <td colspan="4">Total outstanding</td>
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
                <select name="driver_id" required>
                    <option value="" disabled selected>Select driver</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?= (int) $driver['id'] ?>"><?= e($driver['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Taxi unit
                <select name="taxi_id" id="payment-unit" required>
                    <option value="" disabled selected>Select taxi</option>
                    <?php foreach ($taxis as $taxi): ?>
                        <option value="<?= (int) $taxi['id'] ?>" data-owner="<?= e($taxi['owner_name']) ?>">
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
