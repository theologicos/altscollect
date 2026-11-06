<?php
/**
 *
 * All dynamic content lives in the data section below. Every block is marked
 * with TODO(backend) so integration is a straight swap: replace the sample
 * array with the matching database / model call and the markup keeps working.
 */

/**
 * Escapes a value for safe HTML output. Use it on every piece of data that
 * can ever come from the database or user input.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Inline SVG icon helper (stroke icons). Trusted, hard-coded markup only.
 */
function icon(string $name, string $class = ''): string
{
    $paths = [
        'grid'      => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'car'       => '<path d="M19 17h2v-4l-2-5a2 2 0 0 0-1.9-1.3H8.9A2 2 0 0 0 7 8l-2 5v4h2"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M9 17h6"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'banknote'  => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01"/><path d="M18 12h.01"/>',
        'wallet'    => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>',
        'document'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/>',
        'gear'      => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'plus'      => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'chart'     => '<path d="M3 3v18h18"/><path d="M8 17v-6"/><path d="M13 17V8"/><path d="M18 17v-9"/>',
        'chevron'   => '<path d="m9 18 6-6-6-6"/>',
    ];

    $inner = $paths[$name] ?? '';
    if ($inner === '') {
        return '';
    }

    $classAttr = $class !== '' ? ' class="' . $class . '"' : '';

    return '<svg' . $classAttr
        . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $inner . '</svg>';
}

/**
 * Formats a money amount for display. Backend note: store amounts as DECIMAL
 * in the database and keep them numeric here — never store formatted strings.
 */
function money(float|int $amount): string
{
    return number_format((float) $amount, 2);
}

$todayLabel = date('l, F j, Y');
$flash      = null; // ['tone' => 'flash--success', 'text' => '...']

// ---------------------------------------------------------------------------
// Form handling. Every CTA below posts a hidden "action" field to this page.
// TODO(backend): implement each case — validate the input, persist it, then
// redirect (POST → GET) with a flash message, e.g.:
//     $_SESSION['flash'] = ...;
//     header('Location: dashboard.php#taxi-management');
//     exit;
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'record_payment':
        case 'post_day_close':
        case 'add_taxi':
        case 'add_driver':
        case 'new_entry':
        case 'save_profile':
        case 'save_preferences':
        case 'update_password':
            // Placeholder feedback until the real handlers exist.
            $flash = [
                'tone' => 'flash--info',
                'text' => 'Placeholder: "' . $action . '" was received. Persisted data will show here once the backend is integrated.',
            ];
            break;
    }
}

// ---------------------------------------------------------------------------
// Sample data — replace each section with real queries when integrating.
// ---------------------------------------------------------------------------

// TODO(backend): seed from the units table.
// status values drive the badge colours: "On trip" / "Available" / "Maintenance" / "Off duty".
$taxiUnits = [
    ['unit' => 'TX-01', 'model' => 'Toyota Vios',        'plate' => 'GDX-2841', 'driver' => 'A. Bennett', 'status' => 'On trip',     'statusTone' => 'badge--violet', 'trips' => 14],
    ['unit' => 'TX-02', 'model' => 'Toyota Vios',        'plate' => 'GDX-1102', 'driver' => 'C. Ortega',  'status' => 'Available',   'statusTone' => 'badge--green',  'trips' => 11],
    ['unit' => 'TX-03', 'model' => 'Honda City',         'plate' => 'MKT-9034', 'driver' => 'D. Kim',     'status' => 'On trip',     'statusTone' => 'badge--violet', 'trips' => 9],
    ['unit' => 'TX-04', 'model' => 'Toyota Wigo',        'plate' => 'KLM-5527', 'driver' => 'M. Adeyemi', 'status' => 'Maintenance', 'statusTone' => 'badge--amber',  'trips' => 0],
    ['unit' => 'TX-05', 'model' => 'Mitsubishi Mirage',  'plate' => 'PZT-1188', 'driver' => 'T. Nguyen',  'status' => 'Available',   'statusTone' => 'badge--green',  'trips' => 7],
    ['unit' => 'TX-06', 'model' => 'Hyundai Reina',      'plate' => 'HNR-7310', 'driver' => 'S. Wallace', 'status' => 'Off duty',    'statusTone' => 'badge--slate',  'trips' => 0],
];

// $_GET is where a detail page/route can later be wired from the row buttons.
$unitInFocus = isset($_GET['unit']) ? e((string) $_GET['unit']) : '';

// Overview stat cards ("of" adds the smaller suffix, e.g. "9 of 12 units").
$stats = [
    ['tone' => 'stat--green',  'icon' => 'banknote', 'label' => "Today's collections",         'value' => money(48760.00), 'of' => '',             'trend' => 'up',   'detail' => '12.4% vs yesterday'],
    ['tone' => 'stat--violet', 'icon' => 'car',      'label' => 'Active taxis',                'value' => '9',             'of' => 'of 12 units',  'trend' => 'down', 'detail' => '1 unit in maintenance'],
    ['tone' => 'stat--amber',  'icon' => 'users',    'label' => 'Drivers on shift',            'value' => '8',             'of' => 'of 9 drivers', 'trend' => 'up',   'detail' => 'next shift starts 10:00 PM'],
    ['tone' => 'stat--slate',  'icon' => 'wallet',   'label' => 'Net income (month to date)',  'value' => money(1284300.00), 'of' => '',           'trend' => 'up',   'detail' => '6.1% above target'],
];

// Sidebar modules. "group" controls the sidebar heading; "count" is optional.
$modules = [
    ['id' => 'taxi-management',     'label' => 'Taxi Management',     'icon' => 'car',      'count' => '12', 'group' => 'menu'],
    ['id' => 'driver-management',   'label' => 'Driver Management',   'icon' => 'users',    'count' => '9',  'group' => 'menu'],
    ['id' => 'daily-collections',   'label' => 'Daily Collections',   'icon' => 'banknote', 'count' => '',   'group' => 'menu'],
    ['id' => 'financial-records',   'label' => 'Financial Records',   'icon' => 'wallet',   'count' => '',   'group' => 'menu'],
    ['id' => 'reports',             'label' => 'Reports',             'icon' => 'document', 'count' => '',   'group' => 'menu'],
    ['id' => 'settings',            'label' => 'Settings',            'icon' => 'gear',     'count' => '',   'group' => 'system'],
];

// TODO(backend): seed from the drivers table.
$drivers = [
    ['initials' => 'AB', 'name' => 'A. Bennett', 'experience' => '8 yrs experience',  'license' => 'DL-18-262433', 'phone' => '555-0142', 'shift' => '6:00 AM – 2:00 PM',  'status' => 'On trip',   'statusTone' => 'badge--violet', 'rating' => 4.8],
    ['initials' => 'CO', 'name' => 'C. Ortega',  'experience' => '5 yrs experience',  'license' => 'DL-16-108772', 'phone' => '555-0177', 'shift' => '6:00 AM – 2:00 PM',  'status' => 'Available', 'statusTone' => 'badge--green',  'rating' => 4.7],
    ['initials' => 'DK', 'name' => 'D. Kim',     'experience' => '3 yrs experience',  'license' => 'DL-19-334105', 'phone' => '555-0129', 'shift' => '2:00 PM – 10:00 PM', 'status' => 'On trip',   'statusTone' => 'badge--violet', 'rating' => 4.9],
    ['initials' => 'MA', 'name' => 'M. Adeyemi', 'experience' => '10 yrs experience', 'license' => 'DL-15-998214', 'phone' => '555-0186', 'shift' => '2:00 PM – 10:00 PM', 'status' => 'On leave',  'statusTone' => 'badge--amber',  'rating' => 4.6],
    ['initials' => 'SW', 'name' => 'S. Wallace', 'experience' => '6 yrs experience',  'license' => 'DL-17-441083', 'phone' => '555-0163', 'shift' => '10:00 PM – 6:00 AM', 'status' => 'Off duty',  'statusTone' => 'badge--slate',  'rating' => 4.5],
    ['initials' => 'TN', 'name' => 'T. Nguyen',  'experience' => '2 yrs experience',  'license' => 'DL-14-209865', 'phone' => '555-0191', 'shift' => '10:00 PM – 6:00 AM', 'status' => 'On trip',   'statusTone' => 'badge--violet', 'rating' => 4.4],
];

// TODO(backend): today's receipts — typically the newest N rows, newest first.
$receipts = [
    ['id' => 'RC-9621', 'time' => '7:42 AM', 'unit' => 'TX-01', 'driver' => 'A. Bennett', 'method' => 'Cash',    'methodTone' => 'badge--slate',  'amount' => 425.00],
    ['id' => 'RC-9622', 'time' => '8:05 AM', 'unit' => 'TX-02', 'driver' => 'C. Ortega',  'method' => 'Digital', 'methodTone' => 'badge--violet', 'amount' => 380.00],
    ['id' => 'RC-9623', 'time' => '8:21 AM', 'unit' => 'TX-03', 'driver' => 'D. Kim',     'method' => 'Cash',    'methodTone' => 'badge--slate',  'amount' => 512.00],
    ['id' => 'RC-9624', 'time' => '9:02 AM', 'unit' => 'TX-05', 'driver' => 'T. Nguyen',  'method' => 'Card',    'methodTone' => 'badge--green',  'amount' => 347.00],
    ['id' => 'RC-9625', 'time' => '9:36 AM', 'unit' => 'TX-01', 'driver' => 'A. Bennett', 'method' => 'Digital', 'methodTone' => 'badge--violet', 'amount' => 460.00],
];

$receiptCount     = 96;        // total receipts issued today
$totalCollected   = 48760.00;  // must equal the "Today's collections" stat above

// type: "money" is formatted as an amount; "count" prints the raw number.
$collectionsSummary = [
    ['label' => 'Cash',             'value' => 31250.00, 'type' => 'money'],
    ['label' => 'Digital wallets',  'value' => 14910.00, 'type' => 'money'],
    ['label' => 'Fleet card',       'value' => 2600.00,  'type' => 'money'],
    ['label' => 'Trips completed',  'value' => 118,      'type' => 'count'],
];

// Last 7 days of collections. "height" is the bar height in percent.
$weeklyTrend = [
    ['day' => 'Sat', 'height' => 46, 'title' => 'Sat · 22,400',            'highlight' => false],
    ['day' => 'Sun', 'height' => 58, 'title' => 'Sun · 28,300',            'highlight' => false],
    ['day' => 'Mon', 'height' => 71, 'title' => 'Mon · 34,700',            'highlight' => false],
    ['day' => 'Tue', 'height' => 63, 'title' => 'Tue · 30,800',            'highlight' => false],
    ['day' => 'Wed', 'height' => 82, 'title' => 'Wed · 40,100',            'highlight' => false],
    ['day' => 'Thu', 'height' => 69, 'title' => 'Thu · 33,600',            'highlight' => false],
    ['day' => 'Fri', 'height' => 88, 'title' => 'Fri (today) · 48,760',    'highlight' => true],
];

// Month-to-date financial summary.
$financeSummary = [
    ['tone' => '',                 'label' => 'Gross income (month)', 'amount' => 1612400.00, 'note' => 'Fare, charter, and penalty collections combined.'],
    ['tone' => '',                 'label' => 'Total expenses',       'amount' => 328100.00,  'note' => 'Fuel, maintenance, salaries, and commissions.'],
    ['tone' => 'fin-card--primary', 'label' => 'Net income',           'amount' => 1284300.00, 'note' => '18.3% above October at the same period.'],
];

// TODO(backend): replace with a real ledger query; "amount" < 0 means expense.
$ledgerEntries = [
    ['date' => 'Nov 06, 2026', 'reference' => 'RC-9620',  'category' => 'Fare collections',    'type' => 'income',  'amount' => 12450.00,  'status' => 'Posted',  'statusTone' => 'badge--green'],
    ['date' => 'Nov 05, 2026', 'reference' => 'INV-2201', 'category' => 'Fuel & lubricants',   'type' => 'expense', 'amount' => -18200.00, 'status' => 'Posted',  'statusTone' => 'badge--green'],
    ['date' => 'Nov 05, 2026', 'reference' => 'REM-1142', 'category' => 'Bank remittance',     'type' => 'income',  'amount' => 38500.00,  'status' => 'Posted',  'statusTone' => 'badge--green'],
    ['date' => 'Nov 04, 2026', 'reference' => 'WT-0918',  'category' => 'Vehicle maintenance', 'type' => 'expense', 'amount' => -26480.00, 'status' => 'Pending', 'statusTone' => 'badge--amber'],
    ['date' => 'Nov 03, 2026', 'reference' => 'ADJ-0217', 'category' => 'Driver commissions',  'type' => 'expense', 'amount' => -9850.00,  'status' => 'Posted',  'statusTone' => 'badge--green'],
    ['date' => 'Nov 02, 2026', 'reference' => 'RC-9510',  'category' => 'Fare collections',    'type' => 'income',  'amount' => 11930.00,  'status' => 'Posted',  'statusTone' => 'badge--green'],
];

$reports = [
    ['tone' => 'report-icon--green', 'icon' => 'document', 'title' => 'Daily Collection Report',      'description' => 'Per-unit fare receipts and remittances for a single service day.', 'meta' => 'Generated today at 6:00 AM'],
    ['tone' => '',                   'icon' => 'users',    'title' => 'Driver Performance Summary',   'description' => 'Trips, revenue share, and penalties per driver for the week.',     'meta' => 'Week ending Nov 1, 2026'],
    ['tone' => 'report-icon--amber', 'icon' => 'wallet',   'title' => 'Monthly Financial Statement',  'description' => 'Income, expenses, and net position by category.',                  'meta' => 'October 2026 · finished'],
    ['tone' => '',                   'icon' => 'chart',    'title' => 'Fleet Utilization Report',     'description' => 'Trips, idle time, and maintenance downtime per unit.',             'meta' => 'October 2026 · finished'],
];

// TODO(backend): load the signed-in record; repopulate these after a successful save.
$profile = [
    'name'  => 'Alex Danvers',
    'email' => 'admin@altscollect.com',
    'phone' => '555-0100',
    'role'  => 'Fleet administrator',
];

$roleOptions = ['Fleet administrator', 'Operations manager', 'Cashier'];

$preferences = [
    'currency'       => 'US Dollar (USD)',
    'week_start'     => 'Monday',
    'receipt_prefix' => 'RC-',
    'day_close'      => '12:00 AM',
    'email_summary'  => true,
    'sms_alerts'     => false,
];

$currencyOptions = ['US Dollar (USD)', 'Euro (EUR)', 'British Pound (GBP)', 'Japanese Yen (JPY)'];
$weekStartOptions = ['Monday', 'Sunday'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f3f5fb">
    <link rel="icon" type="image/svg+xml" href="../favicon.svg">
    <title>Dashboard · ALTSCOLLECT</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <div class="dashboard">

        <!-- ============ Sidebar ============ -->
        <aside class="sidebar">
            <a class="brand" href="#overview" aria-label="ALTSCOLLECT dashboard home">
                <span class="brand-mark" aria-hidden="true">A</span>
                ALTSCOLLECT
            </a>

            <nav class="nav" aria-label="Dashboard modules">
                <a class="nav-link is-active" href="#overview">
                    <?= icon('grid', 'nav-icon') ?>
                    Overview
                </a>

                <?php foreach (['menu' => 'Menu', 'system' => 'System'] as $navGroup => $navLabel): ?>
                    <p class="nav-label"><?= e($navLabel) ?></p>
                    <?php foreach ($modules as $module): ?>
                        <?php if ($module['group'] !== $navGroup) continue; ?>
                        <a class="nav-link" href="#<?= e($module['id']) ?>">
                            <?= icon($module['icon'], 'nav-icon') ?>
                            <?= e($module['label']) ?>
                            <?php if ($module['count'] !== ''): ?>
                                <span class="nav-count"><?= e($module['count']) ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-user">
                <span class="avatar" aria-hidden="true"><?= e(mb_strimwidth(str_replace(' ', '', $profile['name']), 0, 2)) ?></span>
                <span class="user-meta">
                    <strong><?= e($profile['name']) ?></strong>
                    <small><?= e(ucwords($profile['role'])) ?></small>
                </span>
                <a class="icon-btn icon-btn--light" href="../login/logout.php" aria-label="Sign out">
                    <?= icon('logout') ?>
                </a>
            </div>
        </aside>

        <!-- ============ Workspace ============ -->
        <div class="workspace">
            <header class="topbar">
                <div class="topbar-title">
                    <h1>Dashboard</h1>
                    <p class="topbar-date"><?= e($todayLabel) ?></p>
                </div>

                <div class="topbar-actions">
                    <label class="search">
                        <?= icon('search') ?>
                        <input type="search" name="q" placeholder="Search units, drivers, receipts…" aria-label="Search">
                    </label>

                    <button class="icon-btn" type="button" aria-label="Notifications">
                        <?= icon('bell') ?>
                        <span class="ping" aria-hidden="true"></span>
                    </button>

                    <button class="btn btn--ghost" type="button">Export</button>

                    <form class="inline-form" method="post" action="dashboard.php#overview">
                        <input type="hidden" name="action" value="record_payment">
                        <button class="btn btn--primary" type="submit">
                            <?= icon('plus') ?>
                            Record payment
                        </button>
                    </form>
                </div>
            </header>

            <main class="content">

                <?php if ($flash !== null): ?>
                    <div class="flash <?= e($flash['tone']) ?>" role="status"><?= e($flash['text']) ?></div>
                <?php endif; ?>

                <!-- ============ Overview ============ -->
                <section class="stat-grid" id="overview" aria-label="Overview highlights">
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
                                <span class="trend trend--<?= $stat['trend'] === 'down' ? 'down' : 'up' ?>"><?= $stat['trend'] === 'down' ? '▼' : '▲' ?></span>
                                <?= e($stat['detail']) ?>
                            </p>
                        </article>
                    <?php endforeach; ?>
                </section>

                <!-- ============ Taxi Management ============ -->
                <section class="module" id="taxi-management" aria-labelledby="taxi-title">
                    <div class="module-head">
                        <div>
                            <h2 id="taxi-title">Taxi Management</h2>
                            <p class="module-sub"><?= count($taxiUnits) ?> units ·
                                <?= count(array_filter($taxiUnits, fn (array $u) => $u['status'] !== 'Maintenance' && $u['status'] !== 'Off duty')) ?> on the road ·
                                <?= count(array_filter($taxiUnits, fn (array $u) => $u['status'] === 'Maintenance')) ?> in maintenance ·
                                <?= count(array_filter($taxiUnits, fn (array $u) => $u['status'] === 'Off duty')) ?> off duty</p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button">Filter</button>
                            <form class="inline-form" method="post" action="dashboard.php#taxi-management">
                                <input type="hidden" name="action" value="add_taxi">
                                <button class="btn btn--primary" type="submit">
                                    <?= icon('plus') ?>
                                    Add taxi
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="panel panel--flush">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Unit</th>
                                        <th>Plate no.</th>
                                        <th>Assigned driver</th>
                                        <th>Status</th>
                                        <th class="td-num">Trips today</th>
                                        <th class="th-actions"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- TODO(backend): link each row to the unit detail route, e.g. unit.php?id=... -->
                                    <?php foreach ($taxiUnits as $unit): ?>
                                        <tr>
                                            <td><strong><?= e($unit['unit']) ?></strong><small><?= e($unit['model']) ?></small></td>
                                            <td><?= e($unit['plate']) ?></td>
                                            <td><?= e($unit['driver']) ?></td>
                                            <td><span class="badge <?= e($unit['statusTone']) ?>"><?= e($unit['status']) ?></span></td>
                                            <td class="td-num"><?= (int) $unit['trips'] ?></td>
                                            <td class="td-actions">
                                                <a class="icon-btn" href="dashboard.php?unit=<?= e(rawurlencode($unit['unit'])) ?>#taxi-management" aria-label="View unit <?= e($unit['unit']) ?>">
                                                    <?= icon('chevron') ?>
                                                </a>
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
                            <p class="module-sub"><?= count($drivers) ?> drivers ·
                                <?= count(array_filter($drivers, fn (array $d) => $d['status'] === 'On trip')) ?> on trip ·
                                <?= count(array_filter($drivers, fn (array $d) => $d['status'] === 'Available')) ?> available ·
                                <?= count(array_filter($drivers, fn (array $d) => $d['status'] === 'On leave')) ?> on leave ·
                                <?= count(array_filter($drivers, fn (array $d) => $d['status'] === 'Off duty')) ?> off duty</p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button">Filter</button>
                            <form class="inline-form" method="post" action="dashboard.php#driver-management">
                                <input type="hidden" name="action" value="add_driver">
                                <button class="btn btn--primary" type="submit">
                                    <?= icon('plus') ?>
                                    Add driver
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="panel panel--flush">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Driver</th>
                                        <th>License no.</th>
                                        <th>Phone</th>
                                        <th>Shift</th>
                                        <th>Status</th>
                                        <th>Rating</th>
                                        <th class="th-actions"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($drivers as $driver): ?>
                                        <tr>
                                            <td>
                                                <div class="driver">
                                                    <span class="mini-avatar" aria-hidden="true"><?= e($driver['initials']) ?></span>
                                                    <span class="driver-name">
                                                        <strong><?= e($driver['name']) ?></strong>
                                                        <small><?= e($driver['experience']) ?></small>
                                                    </span>
                                                </div>
                                            </td>
                                            <td><?= e($driver['license']) ?></td>
                                            <td><?= e($driver['phone']) ?></td>
                                            <td><?= e($driver['shift']) ?></td>
                                            <td><span class="badge <?= e($driver['statusTone']) ?>"><?= e($driver['status']) ?></span></td>
                                            <td><span class="star" aria-hidden="true">★</span> <?= number_format((float) $driver['rating'], 1) ?></td>
                                            <td class="td-actions">
                                                <a class="icon-btn" href="dashboard.php?driver=<?= e(rawurlencode($driver['license'])) ?>#driver-management" aria-label="View driver <?= e($driver['name']) ?>">
                                                    <?= icon('chevron') ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ============ Daily Collections ============ -->
                <section class="module" id="daily-collections" aria-labelledby="collections-title">
                    <div class="module-head">
                        <div>
                            <h2 id="collections-title">Daily Collections</h2>
                            <p class="module-sub"><?= (int) $receiptCount ?> receipts issued today · day closes automatically at <?= e($preferences['day_close']) ?></p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button">Export CSV</button>
                            <form class="inline-form" method="post" action="dashboard.php#daily-collections">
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
                                            <th>Receipt</th>
                                            <th>Time</th>
                                            <th>Unit</th>
                                            <th>Driver</th>
                                            <th>Method</th>
                                            <th class="td-num">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($receipts as $receipt): ?>
                                            <tr>
                                                <td><strong><?= e($receipt['id']) ?></strong></td>
                                                <td><?= e($receipt['time']) ?></td>
                                                <td><?= e($receipt['unit']) ?></td>
                                                <td><?= e($receipt['driver']) ?></td>
                                                <td><span class="badge badge--plain <?= e($receipt['methodTone']) ?>"><?= e($receipt['method']) ?></span></td>
                                                <td class="td-num"><?= e(money($receipt['amount'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5">Showing <?= count($receipts) ?> of <?= (int) $receiptCount ?> receipts · Total collected today</td>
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
                            <p class="module-sub">Posted entries for <?= date('F Y') ?> · ledger exports monthly</p>
                        </div>
                        <div class="module-actions">
                            <button class="btn btn--ghost" type="button">Download ledger</button>
                            <form class="inline-form" method="post" action="dashboard.php#financial-records">
                                <input type="hidden" name="action" value="new_entry">
                                <button class="btn btn--primary" type="submit">New entry</button>
                            </form>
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
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ledgerEntries as $entry): ?>
                                        <tr>
                                            <td><?= e($entry['date']) ?></td>
                                            <td><strong><?= e($entry['reference']) ?></strong></td>
                                            <td><?= e($entry['category']) ?></td>
                                            <td><span class="type type--<?= $entry['type'] === 'expense' ? 'out' : 'in' ?>"><?= $entry['type'] === 'expense' ? 'Expense' : 'Income' ?></span></td>
                                            <td class="td-num <?= $entry['amount'] >= 0 ? 'amount-in' : 'amount-out' ?>">
                                                <?= $entry['amount'] >= 0 ? '+' : '−' ?> <?= e(money(abs($entry['amount']))) ?>
                                            </td>
                                            <td><span class="badge badge--plain <?= e($entry['statusTone']) ?>"><?= e($entry['status']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ============ Reports ============ -->
                <section class="module" id="reports" aria-labelledby="reports-title">
                    <div class="module-head">
                        <div>
                            <h2 id="reports-title">Reports</h2>
                            <p class="module-sub">Ready-to-share summaries for operations and finance.</p>
                        </div>
                    </div>

                    <div class="report-grid">
                        <?php foreach ($reports as $report): ?>
                            <article class="panel report-card">
                                <span class="report-icon<?= $report['tone'] !== '' ? ' ' . e($report['tone']) : '' ?>" aria-hidden="true"><?= icon($report['icon']) ?></span>
                                <h3><?= e($report['title']) ?></h3>
                                <p><?= e($report['description']) ?></p>
                                <small class="report-meta"><?= e($report['meta']) ?></small>
                                <div class="report-actions">
                                    <!-- TODO(backend): build the report on demand and stream the PDF from this href. -->
                                    <a class="btn btn--ghost btn--sm" href="dashboard.php?report=<?= e(rawurlencode($report['title'])) ?>">
                                        <?= icon('download') ?>
                                        Download PDF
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
                            <p class="module-sub">Profile, workspace preferences, and account security.</p>
                        </div>
                    </div>

                    <div class="settings-grid">
                        <form class="settings-card" method="post" action="dashboard.php#settings">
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
                                        <label for="phone">Phone number</label>
                                        <input id="phone" name="phone" type="tel" value="<?= e($profile['phone']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="role">Role</label>
                                        <select id="role" name="role">
                                            <?php foreach ($roleOptions as $roleOption): ?>
                                                <option value="<?= e($roleOption) ?>"<?= $roleOption === $profile['role'] ? ' selected' : '' ?>><?= e($roleOption) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="settings-actions">
                                    <button class="btn btn--primary" type="submit">Save changes</button>
                                </div>
                            </fieldset>
                        </form>

                        <form class="settings-card" method="post" action="dashboard.php#settings">
                            <input type="hidden" name="action" value="save_preferences">
                            <fieldset>
                                <legend>Preferences &amp; alerts</legend>
                                <p class="settings-sub">Applied to new receipts, records, and notifications.</p>
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="currency">Currency</label>
                                        <select id="currency" name="currency">
                                            <?php foreach ($currencyOptions as $currencyOption): ?>
                                                <option value="<?= e($currencyOption) ?>"<?= $currencyOption === $preferences['currency'] ? ' selected' : '' ?>><?= e($currencyOption) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="week-start">Week starts on</label>
                                        <select id="week-start" name="week_start">
                                            <?php foreach ($weekStartOptions as $weekStartOption): ?>
                                                <option value="<?= e($weekStartOption) ?>"<?= $weekStartOption === $preferences['week_start'] ? ' selected' : '' ?>><?= e($weekStartOption) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="receipt-prefix">Receipt number prefix</label>
                                        <input id="receipt-prefix" name="receipt_prefix" type="text" value="<?= e($preferences['receipt_prefix']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="day-close">Automatic day close</label>
                                        <input id="day-close" name="day_close" type="text" value="<?= e($preferences['day_close']) ?>">
                                    </div>
                                </div>
                                <div class="settings-toggles">
                                    <label class="switch">
                                        <input type="checkbox" name="email_summary" value="1"<?= $preferences['email_summary'] ? ' checked' : '' ?>>
                                        <span class="track" aria-hidden="true"></span>
                                        <span class="switch-text">Email me the daily collection summary<small>Sent every morning at 6:00 AM</small></span>
                                    </label>
                                    <label class="switch">
                                        <input type="checkbox" name="sms_alerts" value="1"<?= $preferences['sms_alerts'] ? ' checked' : '' ?>>
                                        <span class="track" aria-hidden="true"></span>
                                        <span class="switch-text">Send SMS alerts for overdue remittances<small>Uses the fleet admin contact number</small></span>
                                    </label>
                                </div>
                                <div class="settings-actions">
                                    <button class="btn btn--primary" type="submit">Save preferences</button>
                                </div>
                            </fieldset>
                        </form>

                        <form class="settings-card settings-card--wide" method="post" action="dashboard.php#settings">
                            <input type="hidden" name="action" value="update_password">
                            <fieldset>
                                <legend>Security</legend>
                                <p class="settings-sub">Choose a strong password with at least 12 characters.</p>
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
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
