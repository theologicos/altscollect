<?php

use App\Core\Vite;

$flash       = $flash ?? null;
$profile     = $profile ?? ['name' => 'Staff', 'role_label' => 'Staff', 'initials' => 'ST'];
$navFlags    = $navFlags ?? ['isAdmin' => false, 'canAccessDashboard' => false, 'canAccessCashier' => false];
$collections = $collections ?? [];
$summary     = $summary ?? ['open_count' => 0, 'closed_count' => 0, 'total_amount' => 0.0];

$openCollections   = (int) ($summary['open_count'] ?? 0);
$closedCollections = (int) ($summary['closed_count'] ?? 0);
$collectionTotal   = (float) ($summary['total_amount'] ?? 0.0);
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

        <aside class="sidebar" id="cashier-sidebar" aria-label="Workspace navigation" data-nav-drawer>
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
                <?php if (!empty($navFlags['canAccessCashier'])): ?>
                    <a class="nav-link" href="/cashierdashboard">
                        <?= icon('banknote', 'nav-icon') ?>
                        Cashier Desk
                    </a>
                <?php endif; ?>
                <a class="nav-link is-active" href="/collections" aria-current="page">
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
            </nav>

            <main class="content" id="overview">
                <?php if ($flash !== null): ?>
                    <div class="flash flash--<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
                <?php endif; ?>

                <section class="welcome" aria-labelledby="welcome-title">
                    <div>
                        <p class="eyebrow">Cashier ledger</p>
                        <h2 id="welcome-title">Driver collections</h2>
                        <p class="welcome-copy">Every remittance recorded today, with its taxi, owner, split snapshot, and current status.</p>
                    </div>
                    <span class="welcome-date"><?= $openCollections ?> open · <?= $closedCollections ?> closed</span>
                </section>

                <section class="panel section-panel" id="collections" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">History</p>
                            <h3 id="pending-payments-title">All collections today</h3>
                            <p><?= count($collections) ?> records · <?= $openCollections ?> awaiting close · select a row to view or print its receipt</p>
                        </div>
                        <?php if (!empty($navFlags['canAccessCashier'])): ?>
                            <a class="btn btn--primary" href="/cashierdashboard#pending-payments"><?= icon('plus') ?> Record collection</a>
                        <?php endif; ?>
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
                            <tbody>
                                <?php if ($collections === []): ?>
                                    <tr>
                                        <td colspan="10">No collections recorded for today yet.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($collections as $collection): ?>
                                    <tr class="row-clickable" tabindex="0"
                                        aria-label="View receipt for <?= e($collection['receipt_number']) ?>"
                                        data-collection="<?= e(json_encode($collection)) ?>">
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
                                                    <input type="hidden" name="return_to" value="/collections">
                                                    <button class="btn--sm" type="submit">Close</button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn--sm" type="button" data-open-receipt>Receipt</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4">Showing <?= count($collections) ?> collections · <?= $openCollections ?> open · <?= $closedCollections ?> closed</td>
                                    <td class="td-num"><strong><?= e(money($collectionTotal)) ?></strong></td>
                                    <td colspan="5">Total recorded</td>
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
