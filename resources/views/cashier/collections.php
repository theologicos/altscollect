<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet"  href="/assets/css/cashier.css">
</head>
<body>
    <div class = "dashboard">
     <aside class="sidebar">
            <a class="brand" href="#overview" aria-label="ALTSCOLLECT dashboard home">
                ALTSCOLLECT
            </a>
            <nav class="nav" aria-label="Dashboard modules">
                <a class="nav-link" href="/cashierdashboard">
                    Overview
                </a>
             
                <a class="nav-link is-active" href="/collections">Collections History</a>
                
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
                        <h2 id="welcome-title">Driver Collections</h2>
                        <p class="welcome-copy">Here is all of the drivers collections today</p>
                    </div>
                </section>
                <section class="panel section-panel" id="collections" aria-labelledby="pending-payments-title">
                    <div class="panel-heading">
                        <div>
                            <h3 id="pending-payments-title">Pending driver payments</h3>
                        </div>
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
                            <tbody>
                                        <tr>
                                            <td>John doe</td>
                                            <td>Txi-200</td>
                                            <td>1000</td>
                                            <td><span class="payment-status-pending">Pending</span></td>
                                            <td>2020-10-2</td>
                                        </tr>

                            </tbody>
                        </table>
                    </div>
                </section>

    </div>
    </div>
</main>
</body>
</html>