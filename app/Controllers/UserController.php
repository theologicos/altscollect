<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\User;

class UserController extends Controller
{
    public function __construct(private User|\Closure $user) {}

    public function index(Request $request): void
    {
        $session = $request->session();
        $staff   = $this->userModel()->findAllWithCreator();

        $counts = [
            'total'    => count($staff),
            'active'   => 0,
            'admins'   => 0,
            'cashiers' => 0,
        ];

        foreach ($staff as $member) {
            if ($member['is_active']) {
                $counts['active']++;
            }
            if ($member['role'] === Roles::FLEET_ADMIN || $member['role'] === Roles::OPERATIONS_MANAGER) {
                $counts['admins']++;
            }
            if ($member['role'] === Roles::CASHIER) {
                $counts['cashiers']++;
            }
        }

        $currentUser = $session->get('user', []);
        $adminId     = is_array($currentUser) ? (int) ($currentUser['id'] ?? 0) : 0;
        $liveAdmin   = $adminId > 0 ? $this->userModel()->findPublicById($adminId) : null;
        if ($liveAdmin !== null) {
            $session->put('user', $liveAdmin);
            $currentUser = $liveAdmin;
        }

        $name           = (string) ($currentUser['name'] ?? 'Administrator');
        $role           = (string) ($currentUser['role'] ?? Roles::FLEET_ADMIN);
        $roleLabel      = (string) ($currentUser['role_label'] ?? Roles::label($role));
        $sidebarProfile = [
            'name'       => $name,
            'role'       => $role,
            'role_label' => $roleLabel,
            'initials'   => mb_strimwidth(str_replace(' ', '', $name), 0, 2) ?: 'AD',
        ];
        $sidebarCounts = [
            'users' => (string) $counts['total'],
        ];

        $this->view('users/index', [
            'staff'          => $staff,
            'counts'         => $counts,
            'roleLabels'     => Roles::labels(),
            'currentUser'    => $currentUser,
            'sidebarProfile' => $sidebarProfile,
            'sidebarCounts'  => $sidebarCounts,
            'flash'       => takeFlash(),
            'errors'      => $session->getFlash('errors', []),
            'old'         => $session->getFlash('old', []),
        ]);
    }

    public function store(Request $request): void
    {
        $session = $request->session();

        try {
            $data = $request->validate([
                'name'     => 'required|min:2|max:120',
                'username' => 'required|min:3|max:100',
                'email'    => 'required|email|max:255',
                'password' => 'required|min:8|max:128',
                'role'     => 'required|in:' . Roles::csv(),
            ]);
        } catch (ValidationException $e) {
            $session->flash('errors', $e->errors());
            $session->flash('old', [
                'name'     => (string) $request->input('name', ''),
                'username' => (string) $request->input('username', ''),
                'email'    => (string) $request->input('email', ''),
                'role'     => (string) $request->input('role', Roles::CASHIER),
            ]);
            flash('error', reset($e->errors()) ?: 'Please review the highlighted staff details.');
            $this->redirect('/users');
            return;
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $data['username'])) {
            $session->flash('errors', [
                'username' => 'Username may only contain letters, numbers, underscores, hyphens, and dots.',
            ]);
            $session->flash('old', [
                'name'     => $data['name'],
                'username' => $data['username'],
                'email'    => $data['email'],
                'role'     => $data['role'],
            ]);
            flash('error', 'Username may only contain letters, numbers, underscores, hyphens, and dots.');
            $this->redirect('/users');
            return;
        }

        $users      = $this->userModel();
        $cleanEmail = strtolower($data['email']);

        if ($users->findByEmail($cleanEmail) !== null) {
            $session->flash('errors', ['email' => 'That email address is already registered.']);
            $session->flash('old', [
                'name'     => $data['name'],
                'username' => $data['username'],
                'email'    => $cleanEmail,
                'role'     => $data['role'],
            ]);
            flash('error', 'A staff account with that email address already exists.');
            $this->redirect('/users');
            return;
        }

        if ($users->findByUsername($data['username']) !== null) {
            $session->flash('errors', ['username' => 'That username is already taken.']);
            $session->flash('old', [
                'name'     => $data['name'],
                'username' => $data['username'],
                'email'    => $cleanEmail,
                'role'     => $data['role'],
            ]);
            flash('error', 'A staff account with that username already exists.');
            $this->redirect('/users');
            return;
        }

        $authUser  = $session->get('user');
        $creatorId = is_array($authUser) && isset($authUser['id']) ? (int) $authUser['id'] : null;

        $created = $users->createAndFetch([
            'name'       => $data['name'],
            'username'   => $data['username'],
            'email'      => $cleanEmail,
            'password'   => password_hash((string) $request->input('password', ''), PASSWORD_DEFAULT),
            'role'       => $data['role'],
            'is_active'  => $request->input('is_active') === null ? 1 : ($request->boolean('is_active') ? 1 : 0),
            'created_by' => $creatorId,
        ]);

        if ($created === null) {
            flash('error', 'Unable to create staff account. Please try again.');
            $this->redirect('/users');
            return;
        }

        flash('success', "Staff account for {$created['name']} ({$created['role_label']}) has been created.");
        $this->redirect('/users');
    }

    public function update(Request $request): void
    {
        $id      = (int) $request->param('id', 0);
        $session = $request->session();
        $users   = $this->userModel();

        $existing = $id > 0 ? $users->findById($id) : false;
        if (!$existing) {
            flash('error', 'Staff account not found.');
            $this->redirect('/users');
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
            flash('error', reset($e->errors()) ?: 'Validation failed while updating staff account.');
            $this->redirect('/users');
            return;
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $data['username'])) {
            flash('error', 'Username may only contain letters, numbers, underscores, hyphens, and dots.');
            $this->redirect('/users');
            return;
        }

        $newPassword = (string) $request->input('password', '');
        if ($newPassword !== '' && (strlen($newPassword) < 8 || strlen($newPassword) > 128)) {
            flash('error', 'Optional new password must be between 8 and 128 characters.');
            $this->redirect('/users');
            return;
        }

        $cleanEmail = strtolower($data['email']);

        $emailOwner = $users->findByEmail($cleanEmail);
        if ($emailOwner !== null && (int) $emailOwner['id'] !== $id) {
            flash('error', 'That email address is already assigned to another staff account.');
            $this->redirect('/users');
            return;
        }

        $usernameOwner = $users->findByUsername($data['username']);
        if ($usernameOwner !== null && (int) $usernameOwner['id'] !== $id) {
            flash('error', 'That username is already assigned to another staff account.');
            $this->redirect('/users');
            return;
        }

        $authUser       = $session->get('user');
        $currentAdminId = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        if ($id === $currentAdminId && $data['role'] !== Roles::FLEET_ADMIN) {
            flash('error', 'You cannot remove your own Fleet Administrator role.');
            $this->redirect('/users');
            return;
        }

        if (
            $existing['role'] === Roles::FLEET_ADMIN
            && (int) $existing['is_active'] === 1
            && $data['role'] !== Roles::FLEET_ADMIN
            && $users->countActiveAdmins() <= 1
        ) {
            flash('error', 'At least one active Fleet Administrator must remain in the system.');
            $this->redirect('/users');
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
            $session->put('user', $updated);
        }

        flash('success', "Updated staff account for {$data['name']}.");
        $this->redirect('/users');
    }

    public function toggleStatus(Request $request): void
    {
        $id      = (int) $request->param('id', 0);
        $session = $request->session();
        $users   = $this->userModel();

        $existing = $id > 0 ? $users->findById($id) : false;
        if (!$existing) {
            flash('error', 'Staff account not found.');
            $this->redirect('/users');
            return;
        }

        $hasExplicit = $request->input('is_active') !== null;
        $targetState = $hasExplicit
            ? ($request->boolean('is_active') ? 1 : 0)
            : ((int) $existing['is_active'] === 1 ? 0 : 1);

        $authUser       = $session->get('user');
        $currentAdminId = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        if ($targetState === 0 && $id === $currentAdminId) {
            flash('error', 'You cannot deactivate your own active administrator account.');
            $this->redirect('/users');
            return;
        }

        if (
            $targetState === 0
            && $existing['role'] === Roles::FLEET_ADMIN
            && (int) $existing['is_active'] === 1
            && $users->countActiveAdmins() <= 1
        ) {
            flash('error', 'Cannot deactivate the last active Fleet Administrator.');
            $this->redirect('/users');
            return;
        }

        $users->update($id, ['is_active' => $targetState]);

        $statusWord = $targetState === 1 ? 'activated' : 'deactivated';
        flash('success', "Account '{$existing['username']}' has been {$statusWord}.");
        $this->redirect('/users');
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
    }
}
