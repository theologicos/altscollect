<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\Collection;
use App\Models\Driver;
use App\Models\FinancialRecord;
use App\Models\Owner;
use App\Models\SplitSetting;
use App\Models\Taxi;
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
    public function __construct(
        private User|\Closure $user,
        private Owner|\Closure $owner,
        private Taxi|\Closure $taxi,
        private Driver|\Closure $driver,
        private Collection|\Closure $collection,
        private SplitSetting|\Closure $splitSetting,
        private FinancialRecord|\Closure $financialRecord
    ) {}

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

        // Live Phase 3 & Phase 4 data from MySQL
        $today      = date('Y-m-d');
        $taxiRows   = $this->taxiModel()->findAllWithOwner();
        $driverRows = $this->driverModel()->findAllOrdered();
        $ownerRows  = $this->ownerModel()->findAllWithTaxiCount();

        $collections      = $this->collectionModel();
        $todaySummary     = $collections->summarizeForDate($today);
        $todayCollections = $collections->findAllDetailed($today, null, 20);
        $ownerDaily       = $collections->ownerDailySummary($today);
        $weeklyTrend      = $collections->weeklyTrend(7);

        $splits       = $this->splitModel();
        $activeSplit  = $splits->getActive() ?? [
            'cooperative_percent' => '60.00',
            'owner_percent'       => '40.00',
            'updated_by_name'     => null,
            'effective_from'      => null,
            'notes'               => null,
        ];
        $splitHistory = $splits->getHistory(5);

        $taxiUnits = array_map(static fn (array $row): array => [
            'id'       => $row['id'],
            'unit'     => $row['taxi_number'],
            'plate'    => $row['plate_number'],
            'owner_id' => $row['owner_id'],
            'owner'    => $row['owner_name'],
        ], $taxiRows);

        $unitInFocus = isset($_GET['unit']) ? e((string) $_GET['unit']) : '';

        $taxiCount      = count($taxiUnits);
        $driverCount    = count($driverRows);
        $ownerCount     = count($ownerRows);
        $ownersWithTaxi = count(array_unique(array_column($taxiUnits, 'owner_id')));

        $totalCollected = $todaySummary['total_amount'];
        $receiptCount   = $todaySummary['total_count'];

        // Overview stat cards ("of" adds the smaller suffix, e.g. "3 of 5 today").
        $stats = [
            ['tone' => 'stat--green',  'icon' => 'banknote', 'label' => "Today's collections", 'value' => money($totalCollected),                       'of' => '',                              'trend' => '', 'detail' => $todaySummary['closed_count'] . ' closed today'],
            ['tone' => 'stat--violet', 'icon' => 'car',      'label' => 'Registered taxis',    'value' => (string) $taxiCount,                          'of' => '',                              'trend' => '', 'detail' => "across {$ownersWithTaxi} owner(s)"],
            ['tone' => 'stat--amber',  'icon' => 'users',    'label' => 'Registered drivers',  'value' => (string) $driverCount,                        'of' => '',                              'trend' => '', 'detail' => 'on file'],
            ['tone' => 'stat--slate',  'icon' => 'document', 'label' => 'Open collections',    'value' => (string) $todaySummary['open_count'],         'of' => "of {$receiptCount} today",      'trend' => '', 'detail' => money($todaySummary['outstanding_total']) . ' awaiting close'],
        ];

        // Sidebar modules. "group" controls the sidebar heading; "count" is optional.
        $modules = [
            ['id' => 'taxi-management',     'label' => 'Taxi Management',     'icon' => 'car',      'count' => (string) $taxiCount,   'group' => 'menu'],
            ['id' => 'driver-management',   'label' => 'Driver Management',   'icon' => 'users',    'count' => (string) $driverCount, 'group' => 'menu'],
            ['id' => 'owners',              'label' => 'Owners',              'icon' => 'building', 'count' => (string) $ownerCount,  'group' => 'menu'],
            ['id' => 'daily-collections',   'label' => 'Daily Collections',   'icon' => 'banknote', 'count' => (string) $receiptCount,'group' => 'menu'],
            ['id' => 'financial-records',   'label' => 'Financial Records',   'icon' => 'wallet',   'count' => '',   'group' => 'menu'],
            ['id' => 'reports',             'label' => 'Reports',             'icon' => 'document', 'count' => '',   'group' => 'menu'],
            ['id' => 'settings',            'label' => 'Settings',            'icon' => 'gear',     'count' => '',   'group' => 'system'],
        ];

        $drivers = array_map(static fn (array $row): array => [
            'id'               => $row['id'],
            'initials'         => $row['initials'],
            'name'             => $row['name'],
            'contact'          => $row['contact_number'],
            'address'          => $row['address'],
            'application_date' => $row['application_date'],
            'applied'          => $row['applied_label'],
        ], $driverRows);

        $owners = array_map(static function (array $row) use ($ownerDaily): array {
            $oid = (int) $row['id'];
            return [
                'id'        => $oid,
                'name'      => $row['name'],
                'contact'   => $row['contact_number'],
                'address'   => $row['address'],
                'taxis'     => $row['taxi_count'],
                'open'      => $ownerDaily[$oid]['open_count'] ?? 0,
                'collected' => $ownerDaily[$oid]['collected_today'] ?? 0.00,
            ];
        }, $ownerRows);

        $receipts = array_map(static fn (array $row): array => [
            'id'         => $row['receipt_number'],
            'time'       => $row['time_label'],
            'unit'       => $row['taxi_number'],
            'owner'      => $row['owner_name'],
            'driver'     => $row['driver_name'],
            'recordedBy' => $row['recorded_by_name'],
            'amount'     => (float) $row['amount'],
            'remarks'    => $row['remarks'],
            'status'     => $row['status'],
            'statusTone' => $row['status'] === 'Closed' ? 'badge--green' : 'badge--amber',
        ], $todayCollections);

        $uniqueTaxisRemitted = count(array_unique(array_column($todayCollections, 'taxi_id')));

        // type: "money" is formatted as an amount; "count" prints the raw number.
        $collectionsSummary = [
            ['label' => 'Closed collections',  'value' => $todaySummary['closed_total'],             'type' => 'money'],
            ['label' => 'Open collections',    'value' => $todaySummary['outstanding_total'],        'type' => 'money'],
            ['label' => "Coop share ({$activeSplit['cooperative_percent']}%)", 'value' => $todaySummary['cooperative_share_all'], 'type' => 'money'],
            ['label' => "Owner share ({$activeSplit['owner_percent']}%)",      'value' => $todaySummary['owner_share_all'],       'type' => 'money'],
            ['label' => 'Records today',       'value' => $receiptCount,                             'type' => 'count'],
            ['label' => 'Taxis remitted',      'value' => $uniqueTaxisRemitted,                      'type' => 'count'],
        ];

        // Live Phase 5 Financial Records & Report Aggregates from MySQL
        $currentMonth    = date('Y-m');
        $financialModel  = $this->financialModel();
        $finMonthSummary = $financialModel->summarizeMonth($currentMonth);
        $finRows         = $financialModel->findAllDetailed($currentMonth, null, null, 100);

        $financeSummary = [
            [
                'tone'   => '',
                'label'  => 'Posted income (' . date('M Y') . ')',
                'amount' => $finMonthSummary['gross_income'],
                'note'   => $finMonthSummary['posted_count'] . ' posted entry/entries this month.',
            ],
            [
                'tone'   => '',
                'label'  => 'Posted expenses',
                'amount' => $finMonthSummary['total_expenses'],
                'note'   => $finMonthSummary['pending_count'] . ' pending entry/entries awaiting approval.',
            ],
            [
                'tone'   => 'fin-card--primary',
                'label'  => 'Net position (' . date('M Y') . ')',
                'amount' => $finMonthSummary['net_income'],
                'note'   => 'Calculated from Posted ledger entries.',
            ],
        ];

        $ledgerEntries = array_map(static fn (array $row): array => [
            'id'          => $row['id'],
            'record_date' => $row['record_date'],
            'date'        => $row['date_label'],
            'reference'   => $row['reference_code'],
            'category'    => $row['category'],
            'type'        => $row['entry_type'],
            'amount'      => $row['signed_amount'],
            'raw_amount'  => $row['amount'],
            'status'      => $row['status'],
            'statusTone'  => $row['status'] === 'Posted' ? 'badge--green' : 'badge--amber',
            'notes'       => $row['notes'],
        ], $finRows);

        $reports = [
            [
                'tone'        => 'report-icon--green',
                'icon'        => 'document',
                'title'       => 'Daily Collection Report',
                'description' => 'Per-unit fare receipts, split snapshots, and remittances.',
                'meta'        => $receiptCount . ' record(s) today · live CSV export',
                'exportType'  => 'collections',
            ],
            [
                'tone'        => '',
                'icon'        => 'users',
                'title'       => 'Driver Performance Summary',
                'description' => 'Registered drivers, contact info, and cumulative remitted totals.',
                'meta'        => $driverCount . ' driver(s) on file · live CSV export',
                'exportType'  => 'drivers',
            ],
            [
                'tone'        => 'report-icon--amber',
                'icon'        => 'wallet',
                'title'       => 'Monthly Financial Statement',
                'description' => 'Income, expenses, approvals, and category ledger entries.',
                'meta'        => $finMonthSummary['total_count'] . ' entry/entries in ' . date('F Y'),
                'exportType'  => 'financial',
            ],
            [
                'tone'        => '',
                'icon'        => 'chart',
                'title'       => 'Fleet Utilization Report',
                'description' => 'Registered taxi units, owner mapping, and remittance volume.',
                'meta'        => $taxiCount . ' taxi(s) across ' . $ownerCount . ' owner(s)',
                'exportType'  => 'fleet',
            ],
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
            'activeSplit'        => $activeSplit,
            'splitHistory'       => $splitHistory,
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
            'update_taxi'      => 'taxi-management',
            'delete_taxi'      => 'taxi-management',
            'add_driver'       => 'driver-management',
            'update_driver'    => 'driver-management',
            'delete_driver'    => 'driver-management',
            'add_owner'        => 'owners',
            'update_owner'     => 'owners',
            'delete_owner'     => 'owners',
            'new_entry'               => 'financial-records',
            'update_financial_record' => 'financial-records',
            'post_financial_record'   => 'financial-records',
            'delete_financial_record' => 'financial-records',
            'save_profile'            => 'settings',
            'save_preferences'        => 'settings',
            'update_password'         => 'settings',
            'update_split_settings'   => 'settings',
        ];

        if (!isset($sectionByAction[$action])) {
            // Unknown/tampered action: silently bounce back, nothing stored.
            $this->redirect('/dashboard');
            return;
        }

        match ($action) {
            'add_owner'               => $this->handleAddOwner($request),
            'update_owner'            => $this->handleUpdateOwner($request),
            'delete_owner'            => $this->handleDeleteOwner($request),
            'add_taxi'                => $this->handleAddTaxi($request),
            'update_taxi'             => $this->handleUpdateTaxi($request),
            'delete_taxi'             => $this->handleDeleteTaxi($request),
            'add_driver'              => $this->handleAddDriver($request),
            'update_driver'           => $this->handleUpdateDriver($request),
            'delete_driver'           => $this->handleDeleteDriver($request),
            'post_day_close'          => $this->handlePostDayClose($request),
            'new_entry'               => $this->handleNewFinancialEntry($request),
            'update_financial_record' => $this->handleUpdateFinancialRecord($request),
            'post_financial_record'   => $this->handlePostFinancialRecord($request),
            'delete_financial_record' => $this->handleDeleteFinancialRecord($request),
            'update_split_settings'   => $this->handleUpdateSplitSettings($request),
            'save_profile'            => $this->handleSaveProfile($request),
            'update_password'         => $this->handleUpdatePassword($request),
            default                   => $this->handlePlaceholder($action, $sectionByAction[$action]),
        };
    }

    private function handlePlaceholder(string $action, string $section): void
    {
        flash('info', 'Placeholder: "' . $action . '" was received. Persisted data will show here once the next phase is integrated.');
        $this->redirect('/dashboard#' . $section);
    }

    private function isCurrentUserAdmin(Request $request): bool
    {
        $authUser = $request->session()->get('user');
        $role     = is_array($authUser) ? (string) ($authUser['role'] ?? '') : '';
        return Roles::isAdmin($role);
    }

    private function handleAddOwner(Request $request): void
    {
        try {
            $data = $request->validate([
                'name'           => 'required|min:2|max:150',
                'contact_number' => 'required|min:5|max:50',
                'address'        => 'required|min:5|max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please provide valid owner details.');
            $this->redirect('/dashboard#owners');
            return;
        }

        $owners = $this->ownerModel();
        if ($owners->findByName($data['name']) !== null) {
            flash('error', 'An owner with that name already exists.');
            $this->redirect('/dashboard#owners');
            return;
        }

        $created = $owners->createAndFetch($data);
        if ($created === null) {
            flash('error', 'Failed to add owner.');
            $this->redirect('/dashboard#owners');
            return;
        }

        flash('success', "Owner '{$created['name']}' added.");
        $this->redirect('/dashboard#owners');
    }

    private function handleUpdateOwner(Request $request): void
    {
        $id     = (int) $request->input('id', 0);
        $owners = $this->ownerModel();

        if ($id <= 0 || $owners->findPublicById($id) === null) {
            flash('error', 'Owner not found.');
            $this->redirect('/dashboard#owners');
            return;
        }

        try {
            $data = $request->validate([
                'name'           => 'required|min:2|max:150',
                'contact_number' => 'required|min:5|max:50',
                'address'        => 'required|min:5|max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please review owner details.');
            $this->redirect('/dashboard#owners');
            return;
        }

        $existing = $owners->findByName($data['name']);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            flash('error', 'Another owner already uses that name.');
            $this->redirect('/dashboard#owners');
            return;
        }

        $owners->update($id, $data);
        flash('success', "Owner '{$data['name']}' updated.");
        $this->redirect('/dashboard#owners');
    }

    private function handleDeleteOwner(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators can delete fleet master records.');
            $this->redirect('/dashboard#owners');
            return;
        }

        $id     = (int) $request->input('id', 0);
        $owners = $this->ownerModel();
        $owner  = $id > 0 ? $owners->findPublicById($id) : null;

        if ($owner === null) {
            flash('error', 'Owner not found.');
            $this->redirect('/dashboard#owners');
            return;
        }

        $assigned = $owners->countTaxis($id);
        if ($assigned > 0) {
            flash('error', "Cannot delete '{$owner['name']}' while {$assigned} taxi unit(s) remain assigned.");
            $this->redirect('/dashboard#owners');
            return;
        }

        $owners->destroy($id);
        flash('success', "Owner '{$owner['name']}' deleted.");
        $this->redirect('/dashboard#owners');
    }

    private function handleAddTaxi(Request $request): void
    {
        try {
            $data = $request->validate([
                'taxi_number'  => 'required|min:2|max:50',
                'plate_number' => 'required|min:3|max:50',
                'owner_id'     => 'required|numeric',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please provide valid taxi details.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $ownerId     = (int) $data['owner_id'];
        $taxiNumber  = strtoupper($data['taxi_number']);
        $plateNumber = strtoupper($data['plate_number']);

        if ($ownerId <= 0 || $this->ownerModel()->findPublicById($ownerId) === null) {
            flash('error', 'Selected owner does not exist.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $taxis = $this->taxiModel();
        if ($taxis->findByTaxiNumber($taxiNumber) !== null) {
            flash('error', "Taxi number '{$taxiNumber}' is already registered.");
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        if ($taxis->findByPlateNumber($plateNumber) !== null) {
            flash('error', "Plate number '{$plateNumber}' is already registered.");
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $created = $taxis->createAndFetch([
            'taxi_number'  => $taxiNumber,
            'plate_number' => $plateNumber,
            'owner_id'     => $ownerId,
        ]);

        if ($created === null) {
            flash('error', 'Failed to add taxi unit.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        flash('success', "Taxi unit '{$created['taxi_number']}' ({$created['plate_number']}) added.");
        $this->redirect('/dashboard#taxi-management');
    }

    private function handleUpdateTaxi(Request $request): void
    {
        $id    = (int) $request->input('id', 0);
        $taxis = $this->taxiModel();

        if ($id <= 0 || $taxis->findPublicById($id) === null) {
            flash('error', 'Taxi unit not found.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        try {
            $data = $request->validate([
                'taxi_number'  => 'required|min:2|max:50',
                'plate_number' => 'required|min:3|max:50',
                'owner_id'     => 'required|numeric',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please review taxi details.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $ownerId     = (int) $data['owner_id'];
        $taxiNumber  = strtoupper($data['taxi_number']);
        $plateNumber = strtoupper($data['plate_number']);

        if ($ownerId <= 0 || $this->ownerModel()->findPublicById($ownerId) === null) {
            flash('error', 'Selected owner does not exist.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $numOwner = $taxis->findByTaxiNumber($taxiNumber);
        if ($numOwner !== null && (int) $numOwner['id'] !== $id) {
            flash('error', "Another unit already uses taxi number '{$taxiNumber}'.");
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $plateOwner = $taxis->findByPlateNumber($plateNumber);
        if ($plateOwner !== null && (int) $plateOwner['id'] !== $id) {
            flash('error', "Another unit already uses plate number '{$plateNumber}'.");
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $taxis->update($id, [
            'taxi_number'  => $taxiNumber,
            'plate_number' => $plateNumber,
            'owner_id'     => $ownerId,
        ]);

        flash('success', "Taxi unit '{$taxiNumber}' updated.");
        $this->redirect('/dashboard#taxi-management');
    }

    private function handleDeleteTaxi(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators can delete fleet master records.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $id    = (int) $request->input('id', 0);
        $taxis = $this->taxiModel();
        $taxi  = $id > 0 ? $taxis->findPublicById($id) : null;

        if ($taxi === null) {
            flash('error', 'Taxi unit not found.');
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $linked = $this->collectionModel()->countByTaxiId($id);
        if ($linked > 0) {
            flash('error', "Cannot delete taxi '{$taxi['taxi_number']}' while {$linked} collection record(s) reference it.");
            $this->redirect('/dashboard#taxi-management');
            return;
        }

        $taxis->destroy($id);
        flash('success', "Taxi unit '{$taxi['taxi_number']}' deleted.");
        $this->redirect('/dashboard#taxi-management');
    }

    private function handleAddDriver(Request $request): void
    {
        try {
            $data = $request->validate([
                'name'             => 'required|min:2|max:150',
                'contact_number'   => 'required|min:5|max:50',
                'address'          => 'required|min:5|max:255',
                'application_date' => 'required',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please provide valid driver details.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $data['application_date']);
        if ($dt === false || $dt->format('Y-m-d') !== $data['application_date']) {
            flash('error', 'Application date must be a valid YYYY-MM-DD date.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $drivers = $this->driverModel();
        if ($drivers->findByNameAndContact($data['name'], $data['contact_number']) !== null) {
            flash('error', 'A driver with that name and contact number already exists.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $created = $drivers->createAndFetch($data);
        if ($created === null) {
            flash('error', 'Failed to register driver.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        flash('success', "Driver '{$created['name']}' registered.");
        $this->redirect('/dashboard#driver-management');
    }

    private function handleUpdateDriver(Request $request): void
    {
        $id      = (int) $request->input('id', 0);
        $drivers = $this->driverModel();

        if ($id <= 0 || $drivers->findPublicById($id) === null) {
            flash('error', 'Driver not found.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        try {
            $data = $request->validate([
                'name'             => 'required|min:2|max:150',
                'contact_number'   => 'required|min:5|max:50',
                'address'          => 'required|min:5|max:255',
                'application_date' => 'required',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please review driver details.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $data['application_date']);
        if ($dt === false || $dt->format('Y-m-d') !== $data['application_date']) {
            flash('error', 'Application date must be a valid YYYY-MM-DD date.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $duplicate = $drivers->findByNameAndContact($data['name'], $data['contact_number']);
        if ($duplicate !== null && (int) $duplicate['id'] !== $id) {
            flash('error', 'Another driver already uses that name and contact number.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $drivers->update($id, $data);
        flash('success', "Driver '{$data['name']}' updated.");
        $this->redirect('/dashboard#driver-management');
    }

    private function handleDeleteDriver(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators can delete fleet master records.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $id      = (int) $request->input('id', 0);
        $drivers = $this->driverModel();
        $driver  = $id > 0 ? $drivers->findPublicById($id) : null;

        if ($driver === null) {
            flash('error', 'Driver not found.');
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $linked = $this->collectionModel()->countByDriverId($id);
        if ($linked > 0) {
            flash('error', "Cannot delete driver '{$driver['name']}' while {$linked} collection record(s) reference them.");
            $this->redirect('/dashboard#driver-management');
            return;
        }

        $drivers->destroy($id);
        flash('success', "Driver '{$driver['name']}' deleted.");
        $this->redirect('/dashboard#driver-management');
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

    private function handlePostDayClose(Request $request): void
    {
        $authUser = $request->session()->get('user');
        $closedBy = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;
        $today    = date('Y-m-d');

        $closed = $this->collectionModel()->closeAllOpenForDate($today, $closedBy);
        if ($closed === 0) {
            flash('info', 'There are no open collections left to close for today.');
        } else {
            flash('success', "Posted day close: {$closed} open collection(s) finalized for today.");
        }

        $this->redirect('/dashboard#daily-collections');
    }

    private function handleUpdateSplitSettings(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators may update the cooperative/owner split configuration.');
            $this->redirect('/dashboard#settings');
            return;
        }

        try {
            $data = $request->validate([
                'cooperative_percent' => 'required|numeric',
                'owner_percent'       => 'required|numeric',
                'notes'               => 'max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please provide valid split percentages.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $coopStr  = trim((string) $data['cooperative_percent']);
        $ownerStr = trim((string) $data['owner_percent']);

        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $coopStr) || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', $ownerStr)) {
            flash('error', 'Percentages must be nonnegative numbers with up to 2 decimal places.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $coopBps  = (int) round((float) $coopStr * 100, 0, PHP_ROUND_HALF_UP);
        $ownerBps = (int) round((float) $ownerStr * 100, 0, PHP_ROUND_HALF_UP);

        if ($coopBps < 0 || $ownerBps < 0 || ($coopBps + $ownerBps) !== 10000) {
            flash('error', 'Cooperative percentage and owner percentage must each be >= 0 and total exactly 100.00%.');
            $this->redirect('/dashboard#settings');
            return;
        }

        $authUser = $request->session()->get('user');
        $adminId  = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $updated = $this->splitModel()->updateActiveSplit(
            number_format($coopBps / 100, 2, '.', ''),
            number_format($ownerBps / 100, 2, '.', ''),
            $adminId,
            isset($data['notes']) ? (string) $data['notes'] : null
        );

        flash('success', "Updated active split to {$updated['cooperative_percent']}% cooperative / {$updated['owner_percent']}% owner. Existing collections keep their original snapshots.");
        $this->redirect('/dashboard#settings');
    }

    private function handleNewFinancialEntry(Request $request): void
    {
        try {
            $data = $request->validate([
                'record_date'    => 'required',
                'reference_code' => 'required|min:2|max:50',
                'category'       => 'required|min:2|max:120',
                'entry_type'     => 'required|in:income,expense',
                'amount'         => 'required|numeric',
                'status'         => 'in:Pending,Posted',
                'notes'          => 'max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please provide valid financial entry details.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $data['record_date']);
        if ($dt === false || $dt->format('Y-m-d') !== (string) $data['record_date']) {
            flash('error', 'Record date must be a valid YYYY-MM-DD date.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $amount = trim((string) $data['amount']);
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            flash('error', 'Amount must be greater than 0.00 (up to 2 decimal places).');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $model   = $this->financialModel();
        $refCode = strtoupper(trim((string) $data['reference_code']));
        if ($model->findByReferenceCode($refCode) !== null) {
            flash('error', "Reference code '{$refCode}' already exists.");
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $authUser = $request->session()->get('user');
        $userId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;
        $isAdmin  = $this->isCurrentUserAdmin($request);
        $status   = $isAdmin && ($data['status'] ?? 'Pending') === 'Posted' ? 'Posted' : 'Pending';
        $isPosted = $status === 'Posted';

        $created = $model->createAndFetch([
            'record_date'    => $data['record_date'],
            'reference_code' => $refCode,
            'category'       => $data['category'],
            'entry_type'     => $data['entry_type'],
            'amount'         => number_format((float) $amount, 2, '.', ''),
            'status'         => $status,
            'notes'          => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
            'recorded_by'    => $userId,
            'posted_by'      => $isPosted ? $userId : null,
            'posted_at'      => $isPosted ? date('Y-m-d H:i:s') : null,
        ]);

        if ($created === null) {
            flash('error', 'Failed to save financial entry.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        flash('success', "Financial entry '{$created['reference_code']}' recorded as {$created['status']}.");
        $this->redirect('/dashboard#financial-records');
    }

    private function handleUpdateFinancialRecord(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators can edit ledger records.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $id    = (int) $request->input('id', 0);
        $model = $this->financialModel();
        if ($id <= 0 || $model->findDetailedById($id) === null) {
            flash('error', 'Financial record not found.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        try {
            $data = $request->validate([
                'record_date'    => 'required',
                'reference_code' => 'required|min:2|max:50',
                'category'       => 'required|min:2|max:120',
                'entry_type'     => 'required|in:income,expense',
                'amount'         => 'required|numeric',
                'notes'          => 'max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please review financial record details.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $data['record_date']);
        if ($dt === false || $dt->format('Y-m-d') !== (string) $data['record_date']) {
            flash('error', 'Record date must be a valid YYYY-MM-DD date.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $amount = trim((string) $data['amount']);
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            flash('error', 'Amount must be greater than 0.00 (up to 2 decimal places).');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $refCode  = strtoupper(trim((string) $data['reference_code']));
        $refOwner = $model->findByReferenceCode($refCode);
        if ($refOwner !== null && (int) $refOwner['id'] !== $id) {
            flash('error', "Another entry already uses reference code '{$refCode}'.");
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $model->update($id, [
            'record_date'    => $data['record_date'],
            'reference_code' => $refCode,
            'category'       => $data['category'],
            'entry_type'     => $data['entry_type'],
            'amount'         => number_format((float) $amount, 2, '.', ''),
            'notes'          => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
        ]);

        flash('success', "Financial record '{$refCode}' updated.");
        $this->redirect('/dashboard#financial-records');
    }

    private function handlePostFinancialRecord(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators can post ledger entries.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $id       = (int) $request->input('id', 0);
        $authUser = $request->session()->get('user');
        $adminId  = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $result = $id > 0 ? $this->financialModel()->postById($id, $adminId) : null;
        if ($result === null) {
            flash('error', 'Financial record not found.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        if (!empty($result['already_posted'])) {
            flash('info', 'That financial record is already posted.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        flash('success', "Financial record '{$result['reference_code']}' approved and posted.");
        $this->redirect('/dashboard#financial-records');
    }

    private function handleDeleteFinancialRecord(Request $request): void
    {
        if (!$this->isCurrentUserAdmin($request)) {
            flash('error', 'Only Fleet Administrators can delete ledger entries.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $id       = (int) $request->input('id', 0);
        $model    = $this->financialModel();
        $existing = $id > 0 ? $model->findDetailedById($id) : null;

        if ($existing === null) {
            flash('error', 'Financial record not found.');
            $this->redirect('/dashboard#financial-records');
            return;
        }

        $model->destroy($id);
        flash('success', "Financial record '{$existing['reference_code']}' deleted.");
        $this->redirect('/dashboard#financial-records');
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
    }

    private function ownerModel(): Owner
    {
        if ($this->owner instanceof \Closure) {
            $this->owner = ($this->owner)();
        }

        return $this->owner;
    }

    private function taxiModel(): Taxi
    {
        if ($this->taxi instanceof \Closure) {
            $this->taxi = ($this->taxi)();
        }

        return $this->taxi;
    }

    private function driverModel(): Driver
    {
        if ($this->driver instanceof \Closure) {
            $this->driver = ($this->driver)();
        }

        return $this->driver;
    }

    private function collectionModel(): Collection
    {
        if ($this->collection instanceof \Closure) {
            $this->collection = ($this->collection)();
        }

        return $this->collection;
    }

    private function splitModel(): SplitSetting
    {
        if ($this->splitSetting instanceof \Closure) {
            $this->splitSetting = ($this->splitSetting)();
        }

        return $this->splitSetting;
    }

    private function financialModel(): FinancialRecord
    {
        if ($this->financialRecord instanceof \Closure) {
            $this->financialRecord = ($this->financialRecord)();
        }

        return $this->financialRecord;
    }
}
