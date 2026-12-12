<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\User;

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
    public function __construct(private User|\Closure $user) {}

    /**
     * GET /dashboard — render the whole dashboard.
     */
    public function index(Request $request): void
    {
        $session = $request->session();

        // -----------------------------------------------------------------
        // Page chrome
        // -----------------------------------------------------------------
        $todayLabel = date('l, F j, Y');

        // One-shot flash message queued by handle() via App\Core\Session.
        $storedFlash = takeFlash();
        if ($storedFlash === null) {
            $success = $session->getFlash('success', '');
            if ($success !== '') {
                $storedFlash = ['type' => 'info', 'text' => (string) $success];
            }
        }
        $flash = $storedFlash === null
            ? null
            : ['tone' => 'flash--' . $storedFlash['type'], 'text' => $storedFlash['text']];

        // -----------------------------------------------------------------
        // Sample data — replace each section with real queries when
        // integrating. TODO(backend) markers show the exact swap points.
        // -----------------------------------------------------------------

        // TODO(backend): seed from the taxis table (taxi_number, plate_number,
        // owner via owner_id).
        $taxiUnits = [
            ['id' => 1, 'unit' => 'TX-01', 'plate' => 'GDX-2841', 'owner' => 'Rivera Transport'],
            ['id' => 2, 'unit' => 'TX-02', 'plate' => 'GDX-1102', 'owner' => 'Santos Fleet'],
            ['id' => 3, 'unit' => 'TX-03', 'plate' => 'MKT-9034', 'owner' => 'Delgado Holdings'],
            ['id' => 4, 'unit' => 'TX-04', 'plate' => 'KLM-5527', 'owner' => 'Mercado Transit'],
            ['id' => 5, 'unit' => 'TX-05', 'plate' => 'PZT-1188', 'owner' => 'Rivera Transport'],
            ['id' => 6, 'unit' => 'TX-06', 'plate' => 'HNR-7310', 'owner' => 'Delgado Holdings'],
        ];

        // $_GET is where a detail page/route can later be wired from the row
        // buttons (e.g. /dashboard?unit=1 focuses taxi id 1).
        $unitInFocus = isset($_GET['unit']) ? e((string) $_GET['unit']) : '';

        // Overview stat cards ("of" adds the smaller suffix, e.g. "38 of 96 today").
        // "trend" is 'up', 'down' or '' (no arrow).
        $stats = [
            ['tone' => 'stat--green',  'icon' => 'banknote', 'label' => "Today's collections", 'value' => money(48760.00), 'of' => '',            'trend' => 'up', 'detail' => '12.4% vs yesterday'],
            ['tone' => 'stat--violet', 'icon' => 'car',      'label' => 'Registered taxis',    'value' => '6',             'of' => '',            'trend' => '',   'detail' => 'across 4 owners'],
            ['tone' => 'stat--amber',  'icon' => 'users',    'label' => 'Registered drivers',  'value' => '6',             'of' => '',            'trend' => '',   'detail' => 'on file'],
            ['tone' => 'stat--slate',  'icon' => 'document', 'label' => 'Open collections',    'value' => '38',            'of' => 'of 96 today', 'trend' => '',   'detail' => 'awaiting close'],
        ];

        // Sidebar modules. "group" controls the sidebar heading; "count" is optional.
        $modules = [
            ['id' => 'taxi-management',     'label' => 'Taxi Management',     'icon' => 'car',      'count' => '6',  'group' => 'menu'],
            ['id' => 'driver-management',   'label' => 'Driver Management',   'icon' => 'users',    'count' => '6',  'group' => 'menu'],
            ['id' => 'owners',              'label' => 'Owners',              'icon' => 'building', 'count' => '5',  'group' => 'menu'],
            ['id' => 'daily-collections',   'label' => 'Daily Collections',   'icon' => 'banknote', 'count' => '',   'group' => 'menu'],
            ['id' => 'financial-records',   'label' => 'Financial Records',   'icon' => 'wallet',   'count' => '',   'group' => 'menu'],
            ['id' => 'reports',             'label' => 'Reports',             'icon' => 'document', 'count' => '',   'group' => 'menu'],
            ['id' => 'settings',            'label' => 'Settings',            'icon' => 'gear',     'count' => '',   'group' => 'system'],
        ];

        // TODO(backend): seed from the drivers table (name, contact_number,
        // address, application_date). "initials" is display-only.
        $drivers = [
            ['id' => 1, 'initials' => 'AB', 'name' => 'A. Bennett', 'contact' => '555-0142', 'address' => '14 Mabini St., Quezon City',    'applied' => 'Mar 12, 2019'],
            ['id' => 2, 'initials' => 'CO', 'name' => 'C. Ortega',  'contact' => '555-0177', 'address' => '8 Rizal Ave., Manila',          'applied' => 'Jun 3, 2021'],
            ['id' => 3, 'initials' => 'DK', 'name' => 'D. Kim',     'contact' => '555-0129', 'address' => '27 Luna St., Pasig',            'applied' => 'Jan 18, 2023'],
            ['id' => 4, 'initials' => 'MA', 'name' => 'M. Adeyemi', 'contact' => '555-0186', 'address' => '5 Bonifacio Rd., Makati',       'applied' => 'Sep 9, 2016'],
            ['id' => 5, 'initials' => 'SW', 'name' => 'S. Wallace', 'contact' => '555-0163', 'address' => '102 Aguinaldo Hwy., Cavite',    'applied' => 'Feb 22, 2020'],
            ['id' => 6, 'initials' => 'TN', 'name' => 'T. Nguyen',  'contact' => '555-0191', 'address' => '33 Del Pilar St., Mandaluyong', 'applied' => 'Nov 4, 2024'],
        ];

        // TODO(backend): seed from the owners table (name, contact_number,
        // address). taxis / open / collected are derived from taxis and
        // collections, not stored on the owner.
        $owners = [
            ['id' => 1, 'name' => 'Rivera Transport', 'contact' => '+1 (555) 0102', 'address' => '210 Katipunan Ave., Quezon City', 'taxis' => 2, 'open' => 2, 'collected' => 14260.00],
            ['id' => 2, 'name' => 'Delgado Holdings', 'contact' => '+1 (555) 0114', 'address' => '45 Shaw Blvd., Pasig',            'taxis' => 2, 'open' => 1, 'collected' => 11840.00],
            ['id' => 3, 'name' => 'Santos Fleet',     'contact' => '+1 (555) 0126', 'address' => '9 Taft Ave., Manila',             'taxis' => 1, 'open' => 0, 'collected' => 9420.00],
            ['id' => 4, 'name' => 'Mercado Transit',  'contact' => '+1 (555) 0138', 'address' => '61 Ayala Ave., Makati',           'taxis' => 1, 'open' => 0, 'collected' => 7980.00],
            ['id' => 5, 'name' => 'Cruz Mobility',    'contact' => '+1 (555) 0149', 'address' => '17 Ortigas Ave., San Juan',       'taxis' => 0, 'open' => 0, 'collected' => 0.00],
        ];

        // TODO(backend): today's collections — typically the newest N rows,
        // newest first. Each row is one collections record: taxi (+ its owner),
        // driver, recorded_by user, amount, remarks, status Open/Closed.
        $receipts = [
            ['id' => 'RC-9621', 'time' => '7:42 AM', 'unit' => 'TX-01', 'owner' => 'Rivera Transport', 'driver' => 'A. Bennett', 'recordedBy' => 'Maya Reyes', 'amount' => 425.00, 'remarks' => '',                    'status' => 'Open',   'statusTone' => 'badge--amber'],
            ['id' => 'RC-9622', 'time' => '8:05 AM', 'unit' => 'TX-02', 'owner' => 'Santos Fleet',     'driver' => 'C. Ortega',  'recordedBy' => 'Grace Tan',  'amount' => 380.00, 'remarks' => '',                    'status' => 'Closed', 'statusTone' => 'badge--green'],
            ['id' => 'RC-9623', 'time' => '8:21 AM', 'unit' => 'TX-03', 'owner' => 'Delgado Holdings', 'driver' => 'D. Kim',     'recordedBy' => 'Maya Reyes', 'amount' => 512.00, 'remarks' => 'Short 50.00, to follow', 'status' => 'Open',   'statusTone' => 'badge--amber'],
            ['id' => 'RC-9624', 'time' => '9:02 AM', 'unit' => 'TX-05', 'owner' => 'Rivera Transport', 'driver' => 'T. Nguyen',  'recordedBy' => 'Grace Tan',  'amount' => 347.00, 'remarks' => '',                    'status' => 'Closed', 'statusTone' => 'badge--green'],
            ['id' => 'RC-9625', 'time' => '9:36 AM', 'unit' => 'TX-01', 'owner' => 'Rivera Transport', 'driver' => 'A. Bennett', 'recordedBy' => 'Maya Reyes', 'amount' => 460.00, 'remarks' => '',                    'status' => 'Open',   'statusTone' => 'badge--amber'],
        ];

        $receiptCount     = 96;        // total receipts issued today
        $totalCollected   = 48760.00;  // must equal the "Today's collections" stat above

        // type: "money" is formatted as an amount; "count" prints the raw number.
        $collectionsSummary = [
            ['label' => 'Closed collections',  'value' => 30340.00, 'type' => 'money'],
            ['label' => 'Open collections',    'value' => 18420.00, 'type' => 'money'],
            ['label' => 'Records today',       'value' => 96,       'type' => 'count'],
            ['label' => 'Taxis remitted',      'value' => 6,        'type' => 'count'],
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

        $authUser = $session->get('user', []);
        $authId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;
        $users    = $this->userModel();
        $liveUser = $authId > 0 ? $users->findPublicById($authId) : null;

        if ($liveUser !== null) {
            $session->put('user', $liveUser);
            $authUser = $liveUser;
        }

        $role    = (string) ($authUser['role'] ?? Roles::OPERATIONS_MANAGER);
        $isAdmin = Roles::isAdmin($role);

        $profile = [
            'name'       => (string) ($authUser['name'] ?? 'Staff Member'),
            'username'   => (string) ($authUser['username'] ?? ''),
            'email'      => (string) ($authUser['email'] ?? ''),
            'role'       => $role,
            'role_label' => (string) ($authUser['role_label'] ?? Roles::label($role)),
        ];

        $userCount   = $isAdmin ? count($users->findAllWithCreator()) : 0;
        $roleOptions = array_values(Roles::labels());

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
            'owners'             => $owners,
            'receipts'           => $receipts,
            'receiptCount'       => $receiptCount,
            'totalCollected'     => $totalCollected,
            'collectionsSummary' => $collectionsSummary,
            'weeklyTrend'        => $weeklyTrend,
            'financeSummary'     => $financeSummary,
            'ledgerEntries'      => $ledgerEntries,
            'reports'            => $reports,
            'profile'            => $profile,
            'isAdmin'            => $isAdmin,
            'userCount'          => $userCount,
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
    public function handle(Request $request): void
    {
        if ($request->method() !== 'POST') {
            $this->redirect('/dashboard');
        }

        $action = (string) $request->input('action', '');

        // action → the dashboard section the submitting button lives in, so
        // the redirect lands the user back where they started. The fragment
        // (#section) never reaches PHP — it is put back on the Location here.
        $sectionByAction = [
            'record_payment'   => 'overview',
            'post_day_close'   => 'daily-collections',
            'add_taxi'         => 'taxi-management',
            'add_driver'       => 'driver-management',
            'add_owner'        => 'owners',
            'new_entry'        => 'financial-records',
            'save_profile'     => 'settings',
            'save_preferences' => 'settings',
            'update_password'  => 'settings',
        ];

        if (!isset($sectionByAction[$action])) {
            // Unknown/tampered action: silently bounce back, nothing stored.
            $this->redirect('/dashboard');
            return;
        }

        if ($action === 'save_profile') {
            $this->handleSaveProfile($request);
            return;
        }

        if ($action === 'update_password') {
            $this->handleUpdatePassword($request);
            return;
        }

        // Placeholder feedback until Phase 3-5 domain handlers are implemented.
        flash('info', 'Placeholder: "' . $action . '" was received. Persisted data will show here once the backend is integrated.');

        $this->redirect('/dashboard#' . $sectionByAction[$action]);
    }

    private function handleSaveProfile(Request $request): void
    {
        $session  = $request->session();
        $authUser = $session->get('user');
        $userId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        if ($userId <= 0) {
            $this->redirect('/login');
            return;
        }

        try {
            $data = $request->validate([
                'full_name' => 'required|min:2|max:120',
                'username'  => 'required|min:3|max:100',
                'email'     => 'required|email|max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please review your profile information.');
            $this->redirect('/dashboard#settings');
            return;
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $data['username'])) {
            flash('error', 'Username may only contain letters, numbers, underscores, hyphens, and dots.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $users      = $this->userModel();
        $cleanEmail = strtolower($data['email']);

        $emailOwner = $users->findByEmail($cleanEmail);
        if ($emailOwner !== null && (int) $emailOwner['id'] !== $userId) {
            flash('error', 'That email address is already assigned to another staff account.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $usernameOwner = $users->findByUsername($data['username']);
        if ($usernameOwner !== null && (int) $usernameOwner['id'] !== $userId) {
            flash('error', 'That username is already in use by another staff account.');
            $this->redirect('/dashboard#settings');
            return;
        }

        // Only update safe self-profile fields; role cannot be self-modified.
        $users->update($userId, [
            'name'     => $data['full_name'],
            'username' => $data['username'],
            'email'    => $cleanEmail,
        ]);

        $updated = $users->findPublicById($userId);
        if ($updated !== null) {
            $session->put('user', $updated);
        }

        flash('success', 'Profile details saved.');
        $this->redirect('/dashboard#settings');
    }

    private function handleUpdatePassword(Request $request): void
    {
        $session  = $request->session();
        $authUser = $session->get('user');
        $userId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        if ($userId <= 0) {
            $this->redirect('/login');
            return;
        }

        try {
            $request->validate([
                'current_password' => 'required',
                'new_password'     => 'required|min:8|max:128',
                'confirm_password' => 'required',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please check your password fields.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $currentPassword = (string) $request->input('current_password', '');
        $newPassword     = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');

        if ($newPassword !== $confirmPassword) {
            flash('error', 'New password and confirmation do not match.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $users = $this->userModel();
        $raw   = $users->findById($userId);

        if (!$raw || !password_verify($currentPassword, (string) $raw['password'])) {
            flash('error', 'Your current password is incorrect.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $users->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        $session->regenerate();
        $session->regenerateToken();

        flash('success', 'Password updated successfully.');
        $this->redirect('/dashboard#settings');
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
    }
}
