<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\Collection;
use App\Models\Driver;
use App\Models\SplitSetting;
use App\Models\Taxi;

class CollectionApiController extends Controller
{
    public function __construct(
        private Collection|\Closure $collection,
        private Taxi|\Closure $taxi,
        private Driver|\Closure $driver,
        private SplitSetting|\Closure $splitSetting
    ) {}

    public function index(Request $request): void
    {
        $rawDate = isset($_GET['date']) ? trim((string) $_GET['date']) : null;
        $date    = ($rawDate === null || $rawDate === '' || strtolower($rawDate) === 'all') ? null : $rawDate;

        if ($date !== null && !$this->isValidDate($date)) {
            $this->json([
                'success' => false,
                'message' => 'Invalid date filter. Expected YYYY-MM-DD or all.',
            ], 422);
            return;
        }

        $rawStatus = isset($_GET['status']) ? trim((string) $_GET['status']) : null;
        $status    = ($rawStatus === null || $rawStatus === '' || strtolower($rawStatus) === 'all') ? null : $rawStatus;
        if ($status !== null && !in_array($status, ['Open', 'Closed'], true)) {
            $this->json([
                'success' => false,
                'message' => 'Invalid status filter. Expected Open, Closed, or all.',
            ], 422);
            return;
        }

        $sortParam = strtolower(trim((string) ($_GET['sort'] ?? 'newest')));
        $sort      = $sortParam === 'oldest' ? 'oldest' : 'newest';
        $search    = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        $limit     = isset($_GET['limit']) ? max(1, min(500, (int) $_GET['limit'])) : 100;

        $rows    = $this->collectionModel()->findAllDetailed($date, $status, $limit, $sort, $search !== '' ? $search : null);
        $summary = $this->collectionModel()->summarizeForDate($date);
        $split   = $this->splitModel()->getActive();

        $this->json([
            'success' => true,
            'message' => 'Collections retrieved successfully.',
            'data'    => [
                'collections'  => $rows,
                'summary'      => $summary,
                'active_split' => $split,
            ],
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid collection ID.',
            ], 400);
            return;
        }

        $record = $this->collectionModel()->findDetailedById($id);
        if ($record === null) {
            $this->json([
                'success' => false,
                'message' => 'Collection record not found.',
            ], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Collection retrieved successfully.',
            'data'    => [
                'collection' => $record,
            ],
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
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $taxiId   = (int) $data['taxi_id'];
        $driverId = (int) $data['driver_id'];
        $amount   = trim((string) $data['amount']);

        $errors = [];
        if ($taxiId <= 0 || $this->taxiModel()->findPublicById($taxiId) === null) {
            $errors['taxi_id'] = 'Selected taxi unit does not exist.';
        }
        if ($driverId <= 0 || $this->driverModel()->findPublicById($driverId) === null) {
            $errors['driver_id'] = 'Selected driver does not exist.';
        }
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            $errors['amount'] = 'Amount must be greater than 0.00 (max 2 decimal places).';
        }
        if (!$this->isValidDate((string) $data['collection_date'])) {
            $errors['collection_date'] = 'Collection date must be a valid YYYY-MM-DD date.';
        }

        if ($errors !== []) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $errors,
            ], 422);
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

        $this->json([
            'success' => true,
            'message' => 'Collection recorded successfully.',
            'data'    => [
                'collection' => $created,
            ],
        ], 201);
    }

    public function close(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid collection ID.',
            ], 400);
            return;
        }

        $authUser = $request->session()->get('user');
        $closedBy = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $result = $this->collectionModel()->closeById($id, $closedBy);
        if ($result === null) {
            $this->json([
                'success' => false,
                'message' => 'Collection record not found.',
            ], 404);
            return;
        }

        if (!empty($result['already_closed'])) {
            $this->json([
                'success' => false,
                'message' => 'Collection is already closed.',
            ], 409);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Collection closed successfully.',
            'data'    => [
                'collection' => $result,
            ],
        ]);
    }

    public function dayClose(Request $request): void
    {
        $date = trim((string) $request->input('date', date('Y-m-d')));
        if (!$this->isValidDate($date)) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'date' => 'Date must be a valid YYYY-MM-DD date.',
                ],
            ], 422);
            return;
        }

        $authUser = $request->session()->get('user');
        $closedBy = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        $closedCount = $this->collectionModel()->closeAllOpenForDate($date, $closedBy);

        $this->json([
            'success' => true,
            'message' => "Closed {$closedCount} open collection(s) for {$date}.",
            'data'    => [
                'date'         => $date,
                'closed_count' => $closedCount,
            ],
        ]);
    }

    private function isValidDate(string $value): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private function collectionModel(): Collection
    {
        if ($this->collection instanceof \Closure) {
            $this->collection = ($this->collection)();
        }

        return $this->collection;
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

    private function splitModel(): SplitSetting
    {
        if ($this->splitSetting instanceof \Closure) {
            $this->splitSetting = ($this->splitSetting)();
        }

        return $this->splitSetting;
    }
}
