<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\Collection;
use App\Models\Driver;

class DriverApiController extends Controller
{
    public function __construct(
        private Driver|\Closure $driver,
        private Collection|\Closure|null $collection = null
    ) {}

    public function index(Request $request): void
    {
        $rows = $this->driverModel()->findAllOrdered();

        $this->json([
            'success' => true,
            'message' => 'Drivers retrieved successfully.',
            'data'    => [
                'drivers' => $rows,
            ],
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid driver ID.',
            ], 400);
            return;
        }

        $record = $this->driverModel()->findPublicById($id);
        if ($record === null) {
            $this->json([
                'success' => false,
                'message' => 'Driver not found.',
            ], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Driver retrieved successfully.',
            'data'    => [
                'driver' => $record,
            ],
        ]);
    }

    public function store(Request $request): void
    {
        try {
            $data = $request->validate([
                'name'             => 'required|min:2|max:150',
                'contact_number'   => 'required|min:5|max:50',
                'address'          => 'required|min:5|max:255',
                'application_date' => 'required',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        if (!$this->isValidDate($data['application_date'])) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'application_date' => 'Application date must be a valid date in YYYY-MM-DD format.',
                ],
            ], 422);
            return;
        }

        $drivers = $this->driverModel();
        if ($drivers->findByNameAndContact($data['name'], $data['contact_number']) !== null) {
            $this->json([
                'success' => false,
                'message' => 'A driver with that name and contact number already exists.',
            ], 409);
            return;
        }

        $created = $drivers->createAndFetch([
            'name'             => $data['name'],
            'contact_number'   => $data['contact_number'],
            'address'          => $data['address'],
            'application_date' => $data['application_date'],
        ]);

        $this->json([
            'success' => true,
            'message' => 'Driver created successfully.',
            'data'    => [
                'driver' => $created,
            ],
        ], 201);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid driver ID.',
            ], 400);
            return;
        }

        $drivers  = $this->driverModel();
        $existing = $drivers->findPublicById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Driver not found.',
            ], 404);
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
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        if (!$this->isValidDate($data['application_date'])) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'application_date' => 'Application date must be a valid date in YYYY-MM-DD format.',
                ],
            ], 422);
            return;
        }

        $duplicate = $drivers->findByNameAndContact($data['name'], $data['contact_number']);
        if ($duplicate !== null && (int) $duplicate['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'A driver with that name and contact number already exists.',
            ], 409);
            return;
        }

        $drivers->update($id, [
            'name'             => $data['name'],
            'contact_number'   => $data['contact_number'],
            'address'          => $data['address'],
            'application_date' => $data['application_date'],
        ]);

        $updated = $drivers->findPublicById($id);

        $this->json([
            'success' => true,
            'message' => 'Driver updated successfully.',
            'data'    => [
                'driver' => $updated,
            ],
        ]);
    }

    public function destroy(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid driver ID.',
            ], 400);
            return;
        }

        $drivers  = $this->driverModel();
        $existing = $drivers->findPublicById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Driver not found.',
            ], 404);
            return;
        }

        $linkedCollections = $this->collectionModel()?->countByDriverId($id) ?? 0;
        if ($linkedCollections > 0) {
            $this->json([
                'success' => false,
                'message' => "Cannot delete driver while {$linkedCollections} collection record(s) reference them.",
            ], 409);
            return;
        }

        $drivers->destroy($id);

        $this->json([
            'success' => true,
            'message' => 'Driver deleted successfully.',
            'data'    => [
                'id' => $id,
            ],
        ]);
    }

    private function isValidDate(string $value): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private function driverModel(): Driver
    {
        if ($this->driver instanceof \Closure) {
            $this->driver = ($this->driver)();
        }

        return $this->driver;
    }

    private function collectionModel(): ?Collection
    {
        if ($this->collection instanceof \Closure) {
            $this->collection = ($this->collection)();
        }

        return $this->collection;
    }
}
