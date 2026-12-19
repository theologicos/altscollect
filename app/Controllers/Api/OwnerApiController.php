<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\Owner;

class OwnerApiController extends Controller
{
    public function __construct(private Owner|\Closure $owner) {}

    public function index(Request $request): void
    {
        $rows = $this->ownerModel()->findAllWithTaxiCount();

        $this->json([
            'success' => true,
            'message' => 'Owners retrieved successfully.',
            'data'    => [
                'owners' => $rows,
            ],
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid owner ID.',
            ], 400);
            return;
        }

        $record = $this->ownerModel()->findPublicById($id);
        if ($record === null) {
            $this->json([
                'success' => false,
                'message' => 'Owner not found.',
            ], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Owner retrieved successfully.',
            'data'    => [
                'owner' => $record,
            ],
        ]);
    }

    public function store(Request $request): void
    {
        try {
            $data = $request->validate([
                'name'           => 'required|min:2|max:150',
                'contact_number' => 'required|min:5|max:50',
                'address'        => 'required|min:5|max:255',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $owners = $this->ownerModel();
        if ($owners->findByName($data['name']) !== null) {
            $this->json([
                'success' => false,
                'message' => 'An owner with that name already exists.',
            ], 409);
            return;
        }

        $created = $owners->createAndFetch([
            'name'           => $data['name'],
            'contact_number' => $data['contact_number'],
            'address'        => $data['address'],
        ]);

        $this->json([
            'success' => true,
            'message' => 'Owner created successfully.',
            'data'    => [
                'owner' => $created,
            ],
        ], 201);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid owner ID.',
            ], 400);
            return;
        }

        $owners   = $this->ownerModel();
        $existing = $owners->findPublicById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Owner not found.',
            ], 404);
            return;
        }

        try {
            $data = $request->validate([
                'name'           => 'required|min:2|max:150',
                'contact_number' => 'required|min:5|max:50',
                'address'        => 'required|min:5|max:255',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $nameOwner = $owners->findByName($data['name']);
        if ($nameOwner !== null && (int) $nameOwner['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'An owner with that name already exists.',
            ], 409);
            return;
        }

        $owners->update($id, [
            'name'           => $data['name'],
            'contact_number' => $data['contact_number'],
            'address'        => $data['address'],
        ]);

        $updated = $owners->findPublicById($id);

        $this->json([
            'success' => true,
            'message' => 'Owner updated successfully.',
            'data'    => [
                'owner' => $updated,
            ],
        ]);
    }

    public function destroy(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid owner ID.',
            ], 400);
            return;
        }

        $owners   = $this->ownerModel();
        $existing = $owners->findPublicById($id);
        if ($existing === null) {
            $this->json([
                'success' => false,
                'message' => 'Owner not found.',
            ], 404);
            return;
        }

        $assignedTaxis = $owners->countTaxis($id);
        if ($assignedTaxis > 0) {
            $this->json([
                'success' => false,
                'message' => "Cannot delete owner while {$assignedTaxis} taxi unit(s) remain assigned. Reassign or remove those taxis first.",
            ], 409);
            return;
        }

        $owners->destroy($id);

        $this->json([
            'success' => true,
            'message' => 'Owner deleted successfully.',
            'data'    => [
                'id' => $id,
            ],
        ]);
    }

    private function ownerModel(): Owner
    {
        if ($this->owner instanceof \Closure) {
            $this->owner = ($this->owner)();
        }

        return $this->owner;
    }
}
