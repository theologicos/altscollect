<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\Collection;
use App\Models\Owner;
use App\Models\Taxi;

class TaxiApiController extends Controller
{
    public function __construct(
        private Taxi|\Closure $taxi,
        private Owner|\Closure $owner,
        private Collection|\Closure|null $collection = null
    ) {}

    public function index(Request $request): void
    {
        $rows = $this->taxiModel()->findAllWithOwner();

        $this->json([
            'success' => true,
            'message' => 'Taxis retrieved successfully.',
            'data'    => [
                'taxis' => $rows,
            ],
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid taxi ID.',
            ], 400);
            return;
        }

        $record = $this->taxiModel()->findPublicById($id);
        if ($record === null) {
            $this->json([
                'success' => false,
                'message' => 'Taxi not found.',
            ], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Taxi retrieved successfully.',
            'data'    => [
                'taxi' => $record,
            ],
        ]);
    }

    public function store(Request $request): void
    {
        try {
            $data = $request->validate([
                'taxi_number'  => 'required|min:2|max:50',
                'plate_number' => 'required|min:3|max:50',
                'owner_id'     => 'required|numeric',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $ownerId     = (int) $data['owner_id'];
        $taxiNumber  = strtoupper($data['taxi_number']);
        $plateNumber = strtoupper($data['plate_number']);

        if ($ownerId <= 0 || $this->ownerModel()->findPublicById($ownerId) === null) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'owner_id' => 'Selected owner does not exist.',
                ],
            ], 422);
            return;
        }

        $taxis = $this->taxiModel();

        if ($taxis->findByTaxiNumber($taxiNumber) !== null) {
            $this->json([
                'success' => false,
                'message' => 'A taxi with that taxi number already exists.',
            ], 409);
            return;
        }

        if ($taxis->findByPlateNumber($plateNumber) !== null) {
            $this->json([
                'success' => false,
                'message' => 'A taxi with that plate number already exists.',
            ], 409);
            return;
        }

        $created = $taxis->createAndFetch([
            'taxi_number'  => $taxiNumber,
            'plate_number' => $plateNumber,
            'owner_id'     => $ownerId,
        ]);

        $this->json([
            'success' => true,
            'message' => 'Taxi created successfully.',
            'data'    => [
                'taxi' => $created,
            ],
        ], 201);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid taxi ID.',
            ], 400);
            return;
        }

        $taxis    = $this->taxiModel();
        $existing = $taxis->findPublicById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Taxi not found.',
            ], 404);
            return;
        }

        try {
            $data = $request->validate([
                'taxi_number'  => 'required|min:2|max:50',
                'plate_number' => 'required|min:3|max:50',
                'owner_id'     => 'required|numeric',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $ownerId     = (int) $data['owner_id'];
        $taxiNumber  = strtoupper($data['taxi_number']);
        $plateNumber = strtoupper($data['plate_number']);

        if ($ownerId <= 0 || $this->ownerModel()->findPublicById($ownerId) === null) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'owner_id' => 'Selected owner does not exist.',
                ],
            ], 422);
            return;
        }

        $numOwner = $taxis->findByTaxiNumber($taxiNumber);
        if ($numOwner !== null && (int) $numOwner['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'A taxi with that taxi number already exists.',
            ], 409);
            return;
        }

        $plateOwner = $taxis->findByPlateNumber($plateNumber);
        if ($plateOwner !== null && (int) $plateOwner['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'A taxi with that plate number already exists.',
            ], 409);
            return;
        }

        $taxis->update($id, [
            'taxi_number'  => $taxiNumber,
            'plate_number' => $plateNumber,
            'owner_id'     => $ownerId,
        ]);

        $updated = $taxis->findPublicById($id);

        $this->json([
            'success' => true,
            'message' => 'Taxi updated successfully.',
            'data'    => [
                'taxi' => $updated,
            ],
        ]);
    }

    public function destroy(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid taxi ID.',
            ], 400);
            return;
        }

        $taxis    = $this->taxiModel();
        $existing = $taxis->findPublicById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Taxi not found.',
            ], 404);
            return;
        }

        $linkedCollections = $this->collectionModel()?->countByTaxiId($id) ?? 0;
        if ($linkedCollections > 0) {
            $this->json([
                'success' => false,
                'message' => "Cannot delete taxi unit while {$linkedCollections} collection record(s) reference it.",
            ], 409);
            return;
        }

        $taxis->destroy($id);

        $this->json([
            'success' => true,
            'message' => 'Taxi deleted successfully.',
            'data'    => [
                'id' => $id,
            ],
        ]);
    }

    private function taxiModel(): Taxi
    {
        if ($this->taxi instanceof \Closure) {
            $this->taxi = ($this->taxi)();
        }

        return $this->taxi;
    }

    private function ownerModel(): Owner
    {
        if ($this->owner instanceof \Closure) {
            $this->owner = ($this->owner)();
        }

        return $this->owner;
    }

    private function collectionModel(): ?Collection
    {
        if ($this->collection instanceof \Closure) {
            $this->collection = ($this->collection)();
        }

        return $this->collection;
    }
}
