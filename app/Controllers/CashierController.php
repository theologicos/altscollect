<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\Collection;
use App\Models\Driver;
use App\Models\SplitSetting;
use App\Models\Taxi;
use App\Models\User;

class CashierController extends Controller
{
    public function __construct(
        private User|\Closure $user,
        private Taxi|\Closure $taxi,
        private Driver|\Closure $driver,
        private Collection|\Closure $collection,
        private SplitSetting|\Closure $splitSetting
    ) {}

    public function cashierdashboard(Request $request): void
    {
        $filters = $this->readLedgerFilters($request);

        $taxis       = $this->taxiModel()->findAllWithOwner();
        $drivers     = $this->driverModel()->findAllOrdered();
        $collections = $this->collectionModel()->findAllDetailed(
            $filters['queryDate'],
            null,
            250,
            $filters['sort']
        );
        $rawSummary  = $this->collectionModel()->summarizeForDate($filters['queryDate']);
        $activeSplit = $this->splitModel()->getActive() ?? [
            'cooperative_percent' => '60.00',
            'owner_percent'       => '40.00',
        ];

        $summary = [
            'totalCollected'   => $rawSummary['closed_total'],
            'outstanding'      => $rawSummary['outstanding_total'],
            'cooperativeShare' => $rawSummary['cooperative_share_closed'],
            'ownerShare'       => $rawSummary['owner_share_closed'],
            'transactions'     => $rawSummary['total_count'],
            'closedCount'      => $rawSummary['closed_count'],
            'openCount'        => $rawSummary['open_count'],
        ];

        $context = $this->buildUserContext($request);

        $this->view('cashier/cashierdashboard', [
            'todayLabel'  => date('l, F j, Y'),
            'flash'       => takeFlash(),
            'profile'     => $context['profile'],
            'navFlags'    => $context['navFlags'],
            'taxis'       => $taxis,
            'drivers'     => $drivers,
            'collections' => $collections,
            'summary'     => $summary,
            'activeSplit' => $activeSplit,
            'filters'     => $filters,
        ]);
    }

    public function collections(Request $request): void
    {
        $filters     = $this->readLedgerFilters($request);
        $collections = $this->collectionModel()->findAllDetailed(
            $filters['queryDate'],
            null,
            250,
            $filters['sort']
        );
        $rawSummary  = $this->collectionModel()->summarizeForDate($filters['queryDate']);
        $activeSplit = $this->splitModel()->getActive() ?? [
            'cooperative_percent' => '60.00',
            'owner_percent'       => '40.00',
        ];

        $context = $this->buildUserContext($request);

        $this->view('cashier/collections', [
            'todayLabel'  => date('l, F j, Y'),
            'flash'       => takeFlash(),
            'profile'     => $context['profile'],
            'navFlags'    => $context['navFlags'],
            'collections' => $collections,
            'summary'     => $rawSummary,
            'activeSplit' => $activeSplit,
            'filters'     => $filters,
        ]);
    }

    public function store(Request $request): void
    {
        try {
            $data = $request->validate([
                'taxi_id'         => 'required|numeric',
                'driver_id'       => 'required|numeric',
                'amount'          => 'required|numeric',
                'collection_date' => 'required',
                'status'          => 'in:Open,Closed',
                'remarks'         => 'max:255',
            ]);
        } catch (ValidationException $e) {
            flash('error', reset($e->errors()) ?: 'Please provide valid collection details.');
            $this->redirect('/cashierdashboard#pending-payments');
            return;
        }

        $taxiId   = (int) $data['taxi_id'];
        $driverId = (int) $data['driver_id'];
        $amount   = trim((string) $data['amount']);

        if ($taxiId <= 0 || $this->taxiModel()->findPublicById($taxiId) === null) {
            flash('error', 'Selected taxi unit does not exist.');
            $this->redirect('/cashierdashboard#pending-payments');
            return;
        }

        if ($driverId <= 0 || $this->driverModel()->findPublicById($driverId) === null) {
            flash('error', 'Selected driver does not exist.');
            $this->redirect('/cashierdashboard#pending-payments');
            return;
        }

        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            flash('error', 'Collection amount must be greater than 0.00 (up to 2 decimal places).');
            $this->redirect('/cashierdashboard#pending-payments');
            return;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $data['collection_date']);
        if ($dt === false || $dt->format('Y-m-d') !== (string) $data['collection_date']) {
            flash('error', 'Collection date must be a valid YYYY-MM-DD date.');
            $this->redirect('/cashierdashboard#pending-payments');
            return;
        }

        $authUser   = $request->session()->get('user');
        $recordedBy = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $created = $this->collectionModel()->createWithActiveSplit([
            'taxi_id'         => $taxiId,
            'driver_id'       => $driverId,
            'collection_date' => $data['collection_date'],
            'amount'          => $amount,
            'status'          => (string) ($data['status'] ?? 'Open'),
            'remarks'         => (string) ($data['remarks'] ?? ''),
        ], $recordedBy);

        flash('success', "Recorded collection {$created['receipt_number']} ({$created['taxi_number']} · {$created['driver_name']}).");
        $target = $data['collection_date'] === date('Y-m-d')
            ? '/cashierdashboard#pending-payments'
            : '/cashierdashboard?date=' . rawurlencode((string) $data['collection_date']) . '#pending-payments';
        $this->redirect($target);
    }

    public function close(Request $request): void
    {
        $id       = (int) $request->param('id', 0);
        $returnTo = $this->sanitizeReturnUrl((string) $request->input('return_to', '/cashierdashboard'));

        if ($id <= 0) {
            flash('error', 'Invalid collection record.');
            $this->redirect($returnTo);
            return;
        }

        $authUser = $request->session()->get('user');
        $closedBy = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $result = $this->collectionModel()->closeById($id, $closedBy);
        if ($result === null) {
            flash('error', 'Collection record not found.');
            $this->redirect($returnTo);
            return;
        }

        if (!empty($result['already_closed'])) {
            flash('info', 'That collection is already closed.');
            $this->redirect($returnTo);
            return;
        }

        flash('success', "Collection {$result['receipt_number']} closed cleanly (split snapshot preserved at {$result['cooperative_percent_snapshot']}% / {$result['owner_percent_snapshot']}%).");
        $this->redirect($returnTo);
    }

    /**
     * Parse and normalize GET ledger filters shared by Cashier Desk and Collections History.
     *
     * @return array{
     *     dateParam: string,
     *     dateInput: string,
     *     queryDate: ?string,
     *     isAllDates: bool,
     *     isToday: bool,
     *     scopeLabel: string,
     *     status: string,
     *     sort: string,
     *     q: string,
     *     queryString: string
     * }
     */
    private function readLedgerFilters(Request $request): array
    {
        $today   = date('Y-m-d');
        $rawDate = trim((string) $request->input('date', $today));

        if (strtolower($rawDate) === 'all') {
            $isAllDates = true;
            $isToday    = false;
            $queryDate  = null;
            $dateParam  = 'all';
            $dateInput  = '';
            $scopeLabel = 'All dates';
        } else {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $rawDate);
            if ($dt === false || $dt->format('Y-m-d') !== $rawDate) {
                $rawDate = $today;
                $dt      = new \DateTimeImmutable($today);
            }
            $isAllDates = false;
            $isToday    = $rawDate === $today;
            $queryDate  = $rawDate;
            $dateParam  = $rawDate;
            $dateInput  = $rawDate;
            $scopeLabel = $isToday ? 'Today' : $dt->format('M j, Y');
        }

        $rawStatus = (string) $request->input('status', 'all');
        $status    = in_array($rawStatus, ['all', 'Open', 'Closed'], true) ? $rawStatus : 'all';

        $rawSort = strtolower((string) $request->input('sort', 'newest'));
        $sort    = in_array($rawSort, ['newest', 'oldest'], true) ? $rawSort : 'newest';

        $q = trim((string) $request->input('q', ''));

        $params = ['date' => $dateParam];
        if ($status !== 'all') {
            $params['status'] = $status;
        }
        if ($sort !== 'newest') {
            $params['sort'] = $sort;
        }
        if ($q !== '') {
            $params['q'] = $q;
        }

        return [
            'dateParam'   => $dateParam,
            'dateInput'   => $dateInput,
            'queryDate'   => $queryDate,
            'isAllDates'  => $isAllDates,
            'isToday'     => $isToday,
            'scopeLabel'  => $scopeLabel,
            'status'      => $status,
            'sort'        => $sort,
            'q'           => $q,
            'queryString' => http_build_query($params),
        ];
    }

    private function sanitizeReturnUrl(string $raw): string
    {
        $parts = parse_url($raw);
        $path  = is_array($parts) ? (string) ($parts['path'] ?? '') : '';

        if (!in_array($path, ['/cashierdashboard', '/collections'], true)) {
            $path = '/cashierdashboard';
        }

        $safeQuery = [];
        if (is_array($parts) && !empty($parts['query'])) {
            parse_str($parts['query'], $parsed);
            foreach (['date', 'status', 'sort', 'q'] as $key) {
                if (isset($parsed[$key]) && is_string($parsed[$key]) && $parsed[$key] !== '') {
                    $safeQuery[$key] = $parsed[$key];
                }
            }
        }

        return $safeQuery === [] ? $path : ($path . '?' . http_build_query($safeQuery));
    }

    private function buildUserContext(Request $request): array
    {
        $session  = $request->session();
        $authUser = $session->get('user', []);
        $authId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;
        $liveUser = $authId > 0 ? $this->userModel()->findPublicById($authId) : null;

        if ($liveUser !== null) {
            $session->put('user', $liveUser);
            $authUser = $liveUser;
        }

        $name      = (string) ($authUser['name'] ?? 'Staff Member');
        $role      = (string) ($authUser['role'] ?? Roles::CASHIER);
        $roleLabel = (string) ($authUser['role_label'] ?? Roles::label($role));
        $initials  = mb_strimwidth(str_replace(' ', '', $name), 0, 2) ?: 'ST';

        return [
            'profile' => [
                'name'       => $name,
                'role'       => $role,
                'role_label' => $roleLabel,
                'initials'   => $initials,
            ],
            'navFlags' => [
                'isAdmin'            => Roles::isAdmin($role),
                'canAccessDashboard' => in_array($role, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER], true),
                'canAccessCashier'   => in_array($role, [Roles::FLEET_ADMIN, Roles::CASHIER], true),
            ],
        ];
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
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
}
