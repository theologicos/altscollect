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
    <title>Cashier desk · ALTSCOLLECT</title>
    <?= Vite::devClient() ?>
    <link rel="stylesheet" href="<?= e(Vite::asset('resources/css/cashier.css')) ?>">
</head>
<body>
    <?php
    $openCount = count(array_filter($collections, fn (array $collection) => $collection['status'] === 'Open'));
    $closedCount = count($collections) - $openCount;
    ?>
    <div class="dashboard">
        <div class="nav-backdrop" data-nav-backdrop hidden></div>

        <!-- Sidebar -->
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
                <a class="nav-link is-active" href="/cashierdashboard" aria-current="page">
                    <?= icon('grid', 'nav-icon') ?>
                    Overview
                </a>
                <a class="nav-link" href="/collections">
                    <?= icon('banknote', 'nav-icon') ?>
                    Collections history
                </a>
            </nav>

            <div class="sidebar-user">
                <span class="avatar" aria-hidden="true">C</span>
                <span class="user-meta">
                    <strong><?= e($profile['name']) ?></strong>
                    <small><?= e($profile['role']) ?></small>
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
                    <span class="period-label">Today</span>
                    <button class="icon-btn notification" type="button" aria-label="Notifications">
                        <?= icon('bell') ?>
                        <span class="ping" aria-hidden="true"></span>
                    </button>
                </div>
            </header>

            <nav class="mobile-quick-nav" aria-label="Quick cashier navigation">
                <a class="quick-pill is-active" href="/cashierdashboard" aria-current="page">Overview</a>
                <a class="quick-pill" href="/collections">Collections history</a>
                <a class="quick-pill" href="#pending-payments">Receipts</a>
            </nav>

            <main class="content" id="overview">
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
                        <p class="stat-note">60% of settled collections</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top">
                            <span class="stat-label">Owner share</span>
                            <span class="stat-icon" aria-hidden="true"><?= icon('users') ?></span>
                        </div>
                        <p class="stat-value" id="stat-owner"><?= e(money($summary['ownerShare'])) ?></p>
                        <p class="stat-note">40% released to owners</p>
                    </article>
                </section>

                <section class="panel section-panel" id="pending-payments" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">Ledger</p>
                            <h3 id="pending-payments-title">Driver remittances</h3>
                            <p>Each row links a driver and taxi to its owner.</p>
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
                                    <th scope="col">Driver</th>
                                    <th scope="col">Taxi unit</th>
                                    <th scope="col">Owner</th>
                                    <th scope="col" class="td-num">Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Remarks</th>
                                </tr>
                            </thead>
                            <tbody id="payment-rows">
                                <?php foreach ($collections as $collection): ?>
                                    <tr data-amount="<?= e((string) $collection['amount']) ?>" data-status="<?= e($collection['status']) ?>">
                                        <td data-label="Driver"><strong><?= e($collection['driver']) ?></strong></td>
                                        <td data-label="Taxi unit"><span class="mono"><?= e($collection['unit']) ?></span></td>
                                        <td data-label="Owner"><?= e($collection['owner']) ?></td>
                                        <td class="td-num" data-label="Amount"><?= e(money($collection['amount'])) ?></td>
                                        <td data-label="Status">
                                            <span class="<?= $collection['status'] === 'Closed' ? 'payment-status-paid' : 'payment-status-pending' ?>">
                                                <?= e($collection['status']) ?>
                                            </span>
                                        </td>
                                        <td data-label="Date"><?= e($collection['date']) ?></td>
                                        <td data-label="Remarks"><?= $collection['remarks'] !== '' ? e($collection['remarks']) : '—' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" id="payment-summary">Showing <?= count($collections) ?> collections · <?= $openCount ?> open</td>
                                    <td class="td-num"><strong id="payment-outstanding"><?= e(money($summary['outstanding'])) ?></strong></td>
                                    <td colspan="3">Total outstanding</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <dialog class="payment-dialog" id="payment-dialog" aria-labelledby="payment-dialog-title">
        <form id="payment-form">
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
                <select name="driver" required>
                    <option value="" disabled selected>Select driver</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?= e($driver) ?>"><?= e($driver) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Taxi unit
                <select name="unit" id="payment-unit" required>
                    <option value="" disabled selected>Select taxi</option>
                    <?php foreach ($taxis as $taxi): ?>
                        <option value="<?= e($taxi['number']) ?>" data-owner="<?= e($taxi['owner']) ?>"><?= e($taxi['number']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Owner
                <input id="payment-owner" type="text" placeholder="Filled from the taxi" readonly>
            </label>
            <label>
                Amount
                <input name="amount" type="number" min="0" step="0.01" required>
            </label>
            <label>
                Status
                <select name="status" required>
                    <option value="Open">Open</option>
                    <option value="Closed">Closed</option>
                </select>
            </label>
            <label>
                Collection date
                <input name="date" type="date" value="<?= e(date('Y-m-d')) ?>" required>
            </label>
            <label>
                Remarks
                <input name="remarks" type="text" placeholder="Optional">
            </label>
            <div class="payment-dialog__actions">
                <button class="btn" type="button" id="cancel-payment-button">Cancel</button>
                <button class="btn btn--primary" type="submit">Add payment</button>
            </div>
        </form>
    </dialog>

    <script>
        const paymentDialog = document.getElementById('payment-dialog');
        const paymentForm = document.getElementById('payment-form');
        const paymentRows = document.getElementById('payment-rows');

        const formatMoney = (value) => Number(value).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        const formatDate = (value) => new Date(`${value}T00:00:00`).toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });

        const refreshSummary = () => {
            const rows = [...paymentRows.querySelectorAll('tr')];
            const closedRows = rows.filter((row) => row.dataset.status === 'Closed');
            const openRows = rows.filter((row) => row.dataset.status === 'Open');
            const collected = closedRows.reduce((total, row) => total + Number(row.dataset.amount), 0);
            const outstanding = openRows.reduce((total, row) => total + Number(row.dataset.amount), 0);

            document.getElementById('stat-collected').textContent = formatMoney(collected);
            document.getElementById('stat-collected-note').textContent = `${closedRows.length} of ${rows.length} collections closed`;
            document.getElementById('stat-outstanding').textContent = formatMoney(outstanding);
            document.getElementById('stat-outstanding-note').textContent = `${openRows.length} open collections`;
            document.getElementById('stat-coop').textContent = formatMoney(collected * 0.6);
            document.getElementById('stat-owner').textContent = formatMoney(collected * 0.4);
            document.getElementById('payment-summary').textContent = `Showing ${rows.length} collections · ${openRows.length} open`;
            document.getElementById('payment-outstanding').textContent = formatMoney(outstanding);
        };

        // The owner is not picked separately: it comes from the taxi
        // (taxis.owner_id), so it always matches the selected unit.
        const unitSelect = document.getElementById('payment-unit');
        const ownerField = document.getElementById('payment-owner');
        const selectedOwner = () => unitSelect.selectedOptions[0]?.dataset.owner ?? '';

        unitSelect.addEventListener('change', () => {
            ownerField.value = selectedOwner();
        });

        document.getElementById('add-payment-button').addEventListener('click', () => {
            paymentDialog.showModal();
        });

        document.getElementById('cancel-payment-button').addEventListener('click', () => {
            paymentDialog.close();
        });

        document.getElementById('close-payment-button').addEventListener('click', () => {
            paymentDialog.close();
        });

        paymentDialog.addEventListener('click', (event) => {
            if (event.target === paymentDialog) {
                paymentDialog.close();
            }
        });

        paymentForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const formData = new FormData(paymentForm);
            const row = document.createElement('tr');
            const amount = Number(formData.get('amount'));
            const status = formData.get('status');
            const date = formData.get('date');
            const remarks = String(formData.get('remarks') ?? '').trim();
            const values = [
                formData.get('driver'),
                formData.get('unit'),
                selectedOwner(),
                formatMoney(amount),
                status,
                formatDate(date),
                remarks === '' ? '—' : remarks,
            ];

            const labels = ['Driver', 'Taxi unit', 'Owner', 'Amount', 'Status', 'Date', 'Remarks'];

            row.dataset.amount = amount;
            row.dataset.status = status;

            values.forEach((value, index) => {
                const cell = document.createElement('td');
                cell.dataset.label = labels[index];

                if (index === 1) {
                    const mono = document.createElement('span');
                    mono.className = 'mono';
                    mono.textContent = value;
                    cell.append(mono);
                } else if (index === 3) {
                    cell.className = 'td-num';
                    cell.textContent = value;
                } else if (index === 4) {
                    const badge = document.createElement('span');
                    badge.className = value === 'Closed' ? 'payment-status-paid' : 'payment-status-pending';
                    badge.textContent = value;
                    cell.append(badge);
                } else if (index === 0) {
                    const strong = document.createElement('strong');
                    strong.textContent = value;
                    cell.append(strong);
                } else {
                    cell.textContent = value;
                }

                row.append(cell);
            });

            paymentRows.append(row);
            refreshSummary();
            paymentForm.reset();
            ownerField.value = '';
            paymentDialog.close();
        });
    </script>
    <script type="module" src="<?= e(Vite::asset('resources/js/mobile-nav.js')) ?>"></script>
</body>
</html>
