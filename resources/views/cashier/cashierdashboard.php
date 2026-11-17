<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#032b01">
    <title>Cashier Dashboard · ALTSCOLLECT</title>
    <link rel="stylesheet" href="/assets/css/cashier.css">
</head>
<body>
    <!-- <svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></symbol>
        <symbol id="i-banknote" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></symbol>
        <symbol id="i-document" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8"/></symbol>
        <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4M3 5v14a2 2 0 0 0 2 2h16v-5M18 12a2 2 0 0 0 0 4h4v-4z"/></symbol>
        <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></symbol>
        <symbol id="i-bell" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/></symbol>
        <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
        <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
        <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
    </svg> -->

    <div class="dashboard">
        <aside class="sidebar">
            <a class="brand" href="#overview" aria-label="ALTSCOLLECT dashboard home">
                ALTSCOLLECT
            </a>
            <nav class="nav" aria-label="Dashboard modules">
                <a class="nav-link is-active" href="#overview" aria-current="page">
                    <use href="/cashierdashboard"/>Overview
                </a>
             
                <a class="nav-link" href="/collections">Collections History</a>
                
                <a class="nav-link" href="#receipts"><use href="#i-document"/> Receipts</a>
            </nav>
            <div class="sidebar-user">
               <a class="icon-btn icon-btn--light" href="/logout" aria-label="Sign out">  
                <span class="avatar">C</span>
                <use href="/auth/login.php"/>   
            </a>
                <span class="user-meta"><strong>Cashier</strong></span>
                
             
            </div>
        </aside>

        <div class="workspace">

            <main class="content" id="overview">
                <section class="welcome" aria-labelledby="welcome-title">
                    <div>
                        <p class="eyebrow">Cashier dashboard</p>
                        <h2 id="welcome-title">Welcome back, Cashier</h2>
                        <p class="welcome-copy">Here’s your collection activity for today.</p>
                    </div>
                </section>

                <section class="stats" aria-label="Collection summary">
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Total Collected today</span></div>
                        <p class="stat-value">2000</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Cooperative Share</span></div>
                        <p class="stat-value">1120</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Owner Share</span></div>
                      <p class="stat-value">400</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-top"><span class="stat-label">Total transactions</span></div>
                        <p class="stat-value">40</p>
                    </article>
                </section>
                <section class="panel section-panel" id="collections" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <h3 id="pending-payments-title">Pending driver payments</h3>
                            <p>Taxi drivers with an outstanding balance</p>
                        </div>
                        <button class="btn btn--primary" type="button" id="add-payment-button">Add payment</button>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Driver</th>
                                    <th scope="col">Taxi unit</th>
                                    <th scope="col">Amount due</th>
                                    <th scope="col">Status</th>
                                    <th scope ="col">Date </th>
                                </tr>
                            </thead>
                            <tbody id="payment-rows">
                                        <tr>
                                            <td>John doe</td>
                                            <td>Txi-200</td>
                                            <td>1000</td>
                                            <td><span class="payment-status-pending">Pending</span></td>
                                            <td>2020-10-2</td>
                                        </tr>
                                          <tr>
                                            <td>John doe</td>
                                            <td>Txi-200</td>
                                            <td>1000</td>
                                            <td><span class="payment-status-paid">Paid</span></td>
                                            <td>2020-10-2</td>
                                        </tr>

                            </tbody>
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
            </div>
            <label>
                Driver
                <input name="driver" type="text" required>
            </label>
            <label>
                Taxi unit
                <input name="unit" type="text" required>
            </label>
            <label>
                Amount due
                <input name="amount" type="number" min="0" step="0.01" required>
            </label>
            <label>
                Status
                <select name="status" required>
                    <option value="Pending">Pending</option>
                    <option value="Paid">Paid</option>
                </select>
            </label>
            <label>
                Date
                <input name="date" type="date" required>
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

        document.getElementById('add-payment-button').addEventListener('click', () => {
            paymentDialog.showModal();
        });

        document.getElementById('close-payment-dialog').addEventListener('click', () => {
            paymentDialog.close();
        });

        document.getElementById('cancel-payment-button').addEventListener('click', () => {
            paymentDialog.close();
        });

        paymentForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const formData = new FormData(paymentForm);
            const row = document.createElement('tr');
            const values = [
                formData.get('driver'),
                formData.get('unit'),
                formData.get('amount'),
                formData.get('status'),
                formData.get('date'),
            ];

            values.forEach((value, index) => {
                const cell = document.createElement('td');

                if (index === 3) {
                    const status = document.createElement('span');
                    status.className = value === 'Paid' ? 'payment-status-paid' : 'payment-status-pending';
                    status.textContent = value;
                    cell.append(status);
                } else {
                    cell.textContent = value;
                }

                row.append(cell);
            });

            paymentRows.append(row);
            paymentForm.reset();
            paymentDialog.close();
        });
    </script>
</body>
</html>
