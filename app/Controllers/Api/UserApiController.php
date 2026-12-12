<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\User;

class UserApiController extends Controller
{
    public function __construct(private User|\Closure $user) {}

    public function index(Request $request): void
    {
        $staff = $this->userModel()->findAllWithCreator();

        $this->json([
            'success' => true,
            'message' => 'Staff accounts retrieved successfully.',
            'data'    => [
                'users' => $staff,
            ],
        ]);
    }

    public function show(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid user ID.',
            ], 400);
            return;
        }

        $record = $this->userModel()->findPublicById($id);
        if ($record === null) {
            $this->json([
                'success' => false,
                'message' => 'Staff account not found.',
            ], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Staff account retrieved successfully.',
            'data'    => [
                'user' => $record,
            ],
        ]);
    }

    public function store(Request $request): void
    {
        try {
            $data = $request->validate([
                'name'     => 'required|min:2|max:120',
                'username' => 'required|min:3|max:100',
                'email'    => 'required|email|max:255',
                'password' => 'required|min:8|max:128',
                'role'     => 'required|in:' . Roles::csv(),
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $data['username'])) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'username' => 'Username may only contain letters, numbers, underscores, hyphens, and dots.',
                ],
            ], 422);
            return;
        }

        $users      = $this->userModel();
        $cleanEmail = strtolower($data['email']);

        if ($users->findByEmail($cleanEmail) !== null) {
            $this->json([
                'success' => false,
                'message' => 'A staff account with that email already exists.',
            ], 409);
            return;
        }

        if ($users->findByUsername($data['username']) !== null) {
            $this->json([
                'success' => false,
                'message' => 'A staff account with that username already exists.',
            ], 409);
            return;
        }

        $isActive = $request->input('is_active') === null
            ? 1
            : ($request->boolean('is_active') ? 1 : 0);

        $sessionUser = $request->session()->get('user');
        $creatorId   = is_array($sessionUser) && isset($sessionUser['id'])
            ? (int) $sessionUser['id']
            : null;

        $created = $users->createAndFetch([
            'name'       => $data['name'],
            'username'   => $data['username'],
            'email'      => $cleanEmail,
            'password'   => password_hash((string) $request->input('password', ''), PASSWORD_DEFAULT),
            'role'       => $data['role'],
            'is_active'  => $isActive,
            'created_by' => $creatorId,
        ]);

        $this->json([
            'success' => true,
            'message' => 'Staff account created successfully.',
            'data'    => [
                'user' => $created,
            ],
        ], 201);
    }

    public function update(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid user ID.',
            ], 400);
            return;
        }

        $users    = $this->userModel();
        $existing = $users->findById($id);
        if (!$existing) {
            $this->json([
                'success' => false,
                'message' => 'Staff account not found.',
            ], 404);
            return;
        }

        try {
            $data = $request->validate([
                'name'     => 'required|min:2|max:120',
                'username' => 'required|min:3|max:100',
                'email'    => 'required|email|max:255',
                'role'     => 'required|in:' . Roles::csv(),
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $data['username'])) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'username' => 'Username may only contain letters, numbers, underscores, hyphens, and dots.',
                ],
            ], 422);
            return;
        }

        $newPassword = (string) $request->input('password', '');
        if ($newPassword !== '' && (strlen($newPassword) < 8 || strlen($newPassword) > 128)) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'password' => 'Password must be between 8 and 128 characters.',
                ],
            ], 422);
            return;
        }

        $cleanEmail = strtolower($data['email']);

        $emailOwner = $users->findByEmail($cleanEmail);
        if ($emailOwner !== null && (int) $emailOwner['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'Email address is already in use by another staff account.',
            ], 409);
            return;
        }

        $usernameOwner = $users->findByUsername($data['username']);
        if ($usernameOwner !== null && (int) $usernameOwner['id'] !== $id) {
            $this->json([
                'success' => false,
                'message' => 'Username is already in use by another staff account.',
            ], 409);
            return;
        }

        $sessionUser    = $request->session()->get('user');
        $currentAdminId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        if ($id === $currentAdminId && $data['role'] !== Roles::FLEET_ADMIN) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'role' => 'You cannot remove your own Fleet Administrator role.',
                ],
            ], 422);
            return;
        }

        if (
            $existing['role'] === Roles::FLEET_ADMIN
            && (int) $existing['is_active'] === 1
            && $data['role'] !== Roles::FLEET_ADMIN
            && $users->countActiveAdmins() <= 1
        ) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'role' => 'At least one active Fleet Administrator must remain in the system.',
                ],
            ], 422);
            return;
        }

        $payload = [
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => $cleanEmail,
            'role'     => $data['role'],
        ];

        if ($newPassword !== '') {
            $payload['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $users->update($id, $payload);
        $updated = $users->findPublicById($id);

        if ($updated !== null && $id === $currentAdminId) {
            $request->session()->put('user', $updated);
        }

        $this->json([
            'success' => true,
            'message' => 'Staff account updated successfully.',
            'data'    => [
                'user' => $updated,
            ],
        ]);
    }

    public function toggleStatus(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        if ($id <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Invalid user ID.',
            ], 400);
            return;
        }

        $users    = $this->userModel();
        $existing = $users->findById($id);
        if (!$existing) {
            $this->json([
                'success' => false,
                'message' => 'Staff account not found.',
            ], 404);
            return;
        }

        $hasExplicit = $request->input('is_active') !== null;
        $targetState = $hasExplicit
            ? ($request->boolean('is_active') ? 1 : 0)
            : ((int) $existing['is_active'] === 1 ? 0 : 1);

        $sessionUser    = $request->session()->get('user');
        $currentAdminId = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        if ($targetState === 0 && $id === $currentAdminId) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'is_active' => 'You cannot deactivate your own active administrator session.',
                ],
            ], 422);
            return;
        }

        if (
            $targetState === 0
            && $existing['role'] === Roles::FLEET_ADMIN
            && (int) $existing['is_active'] === 1
            && $users->countActiveAdmins() <= 1
        ) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'is_active' => 'Cannot deactivate the last active Fleet Administrator.',
                ],
            ], 422);
            return;
        }

        $users->update($id, ['is_active' => $targetState]);
        $updated = $users->findPublicById($id);

        $this->json([
            'success' => true,
            'message' => $targetState === 1 ? 'Staff account activated.' : 'Staff account deactivated.',
            'data'    => [
                'user' => $updated,
            ],
        ]);
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
    }
}
