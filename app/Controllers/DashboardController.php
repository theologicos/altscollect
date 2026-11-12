<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * DashboardController — the fleet dashboard and all six modules.
 *
 * Ported from frontend/Dashboard/dashboard.php. The old file was one big
 * script; it is now split the MVC way:
 *
 *   index()  — builds EVERY piece of data the page shows (the big sample
 *              arrays below) and hands it to resources/views/dashboard/
 *              index.php, which only loops + escapes it.
 *   handle() — single POST endpoint for every dashboard button/form
 *              (POST /dashboard/action). The forms each carry a hidden
 *              "action" field; the switch below dispatches on it.
 *
 * Data flow, GET /dashboard:
 *   sample arrays (here) → view extracts them → HTML.
 * Data flow, POST /dashboard/action:
 *   hidden action field → handle() → placeholder flash → redirect back to
 *   /dashboard#section (POST → GET, so refresh never re-submits).
 *
 * Every array below is marked TODO(backend) at the spot where a real query
 * replaces the sample data — the markup keeps working unchanged.
 */
class DashboardController extends Controller
{
    /**
     * GET /dashboard — render the whole dashboard.
     *
     * TODO(backend): add a real auth guard here (redirect to /login when the
     * session has no user), once accounts exist. The old page had none
     * either; parity is kept for now.
     */
    public function index(): void
    {
        // -----------------------------------------------------------------
        // Page chrome
        // -----------------------------------------------------------------
        $todayLabel = date('l, F j, Y');

        // One-shot flash message queued by handle() (helpers flash/takeFlash).
        // takeFlash() reads AND deletes it, so a refresh shows it only once.
        // Shape: ['tone' => 'flash--info', 'text' => '...'] — exactly what the
        // old page's $flash variable looked like, so the view is unchanged.
        $storedFlash = takeFlash();
        $flash = $storedFlash === null
            ? null
            : ['tone' => 'flash--' . $storedFlash['type'], 'text' => $storedFlash['text']];

        // -----------------------------------------------------------------
        // Sample data — replace each section with real queries when
        // integrating. TODO(backend) markers show the exact swap points.
        // -----------------------------------------------------------------

        // TODO(backend): seed from the units table.
        // status values drive the badge colours: "On trip" / "Available" /
        // "Maintenance" / "Off duty".
        $taxiUnits = [
            ['unit' => 'TX-01', 'model' => 'Toyota Vios',        'plate' => 'GDX-2841', 'driver' => 'A. Bennett', 'status' => 'On trip',     'statusTone' => 'badge--violet', 'trips' => 14],
            ['unit' => 'TX-02', 'model' => 'Toyota Vios',        'plate' => 'GDX-1102', 'driver' => 'C. Ortega',  'status' => 'Available',   'statusTone' => 'badge--green',  'trips' => 11],
            ['unit' => 'TX-03', 'model' => 'Honda City',         'plate' => 'MKT-9034', 'driver' => 'D. Kim',     'status' => 'On trip',     'statusTone' => 'badge--violet', 'trips' => 9],
            ['unit' => 'TX-04', 'model' => 'Toyota Wigo',        'plate' => 'KLM-5527', 'driver' => 'M. Adeyemi', 'status' => 'Maintenance', 'statusTone' => 'badge--amber',  'trips' => 0],
            ['unit' => 'TX-05', 'model' => 'Mitsubishi Mirage',  'plate' => 'PZT-1188', 'driver' => 'T. Nguyen',  'status' => 'Available',   'statusTone' => 'badge--green',  'trips' => 7],
            ['unit' => 'TX-06', 'model' => 'Hyundai Reina',      'plate' => 'HNR-7310', 'driver' => 'S. Wallace', 'status' => 'Off duty',    'statusTone' => 'badge--slate',  'trips' => 0],
        ];

        // $_GET is where a detail page/route can later be wired from the row
        // buttons (e.g. /dashboard?unit=TX-01 focuses that unit).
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

        // TODO(backend): load the signed-in record; repopulate these after a
        // successful save.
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

        $currencyOptions  = ['US Dollar (USD)', 'Euro (EUR)', 'British Pound (GBP)', 'Japanese Yen (JPY)'];
        $weekStartOptions = ['Monday', 'Sunday'];

        // Core Controller::view() does extract($data), so every key above
        // becomes a normal variable inside the view file — same names the old
        // single-file dashboard used.
        $this->view('dashboard/index', [
            'todayLabel'         => $todayLabel,
            'flash'              => $flash,
            'taxiUnits'          => $taxiUnits,
            'unitInFocus'        => $unitInFocus,
            'stats'              => $stats,
            'modules'            => $modules,
            'drivers'            => $drivers,
            'receipts'           => $receipts,
            'receiptCount'       => $receiptCount,
            'totalCollected'     => $totalCollected,
            'collectionsSummary' => $collectionsSummary,
            'weeklyTrend'        => $weeklyTrend,
            'financeSummary'     => $financeSummary,
            'ledgerEntries'      => $ledgerEntries,
            'reports'            => $reports,
            'profile'            => $profile,
            'roleOptions'        => $roleOptions,
            'preferences'        => $preferences,
            'currencyOptions'    => $currencyOptions,
            'weekStartOptions'   => $weekStartOptions,
        ]);
    }

    /**
     * POST /dashboard/action — the ONE endpoint every dashboard form posts
     * to. Instead of eight separate routes, each form carries a hidden
     * "action" field and this switch dispatches on it (the old page did the
     * same switch inline; it just lived in the same file as the markup).
     *
     * Every case is a placeholder: queue a one-shot flash message, then
     * redirect back to the section the button came from. TODO(backend):
     * implement each case — validate the input, persist it, then redirect
     * (POST → GET) with a real success/error flash.
     */
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard');
        }

        $action = (string) ($_POST['action'] ?? '');

        // action → the dashboard section the submitting button lives in, so
        // the redirect lands the user back where they started. The fragment
        // (#section) never reaches PHP — it is put back on the Location here.
        $sectionByAction = [
            'record_payment'   => 'overview',
            'post_day_close'   => 'daily-collections',
            'add_taxi'         => 'taxi-management',
            'add_driver'       => 'driver-management',
            'new_entry'        => 'financial-records',
            'save_profile'     => 'settings',
            'save_preferences' => 'settings',
            'update_password'  => 'settings',
        ];

        if (!isset($sectionByAction[$action])) {
            // Unknown/tampered action: silently bounce back, nothing stored.
            $this->redirect('/dashboard');
        }

        // Placeholder feedback until the real handlers exist. flash() queues
        // it in the session; index() turns it into $flash on the next load.
        flash('info', 'Placeholder: "' . $action . '" was received. Persisted data will show here once the backend is integrated.');

        $this->redirect('/dashboard#' . $sectionByAction[$action]);
    }
}
