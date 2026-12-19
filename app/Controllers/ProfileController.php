<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\User;

class ProfileController extends Controller
{
    public function __construct(private User|\Closure $user) {}

    public function index(Request $request): void
    {
        $session  = $request->session();
        $authUser = $session->get('user', []);
        $authId   = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;

        if ($authId <= 0) {
            $this->redirect('/login');
            return;
        }

        $liveUser = $this->userModel()->findPublicById($authId);
        if ($liveUser !== null) {
            $session->put('user', $liveUser);
            $authUser = $liveUser;
        }

        $role      = (string) ($authUser['role'] ?? Roles::CASHIER);
        $name      = (string) ($authUser['name'] ?? 'Staff Member');
        $roleLabel = (string) ($authUser['role_label'] ?? Roles::label($role));
        $initials  = mb_strimwidth(str_replace(' ', '', $name), 0, 2) ?: 'ST';

        $this->view('profile/index', [
            'todayLabel'         => date('l, F j, Y'),
            'flash'              => takeFlash(),
            'canAccessDashboard' => in_array($role, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER], true),
            'canAccessCashier'   => in_array($role, [Roles::FLEET_ADMIN, Roles::CASHIER], true),
            'profile'            => [
                'name'       => $name,
                'username'   => (string) ($authUser['username'] ?? ''),
                'email'      => (string) ($authUser['email'] ?? ''),
                'role'       => $role,
                'role_label' => $roleLabel,
            ],
            'sidebarProfile'     => [
                'name'       => $name,
                'role'       => $role,
                'role_label' => $roleLabel,
                'initials'   => $initials,
            ],
        ]);
    }

    public function updateProfile(Request $request): void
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
            $this->redirect('/profile');
            return;
        }

        if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $data['username'])) {
            flash('error', 'Username may only contain letters, numbers, underscores, hyphens, and dots.');
            $this->redirect('/profile');
            return;
        }

        $users      = $this->userModel();
        $cleanEmail = strtolower($data['email']);

        $emailOwner = $users->findByEmail($cleanEmail);
        if ($emailOwner !== null && (int) $emailOwner['id'] !== $userId) {
            flash('error', 'That email address is already assigned to another staff account.');
            $this->redirect('/profile');
            return;
        }

        $usernameOwner = $users->findByUsername($data['username']);
        if ($usernameOwner !== null && (int) $usernameOwner['id'] !== $userId) {
            flash('error', 'That username is already in use by another staff account.');
            $this->redirect('/profile');
            return;
        }

        // Only update safe self-profile fields; role and is_active cannot be self-modified.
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
        $this->redirect('/profile');
    }

    public function updatePassword(Request $request): void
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
            $this->redirect('/profile');
            return;
        }

        $currentPassword = (string) $request->input('current_password', '');
        $newPassword     = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');

        if ($newPassword !== $confirmPassword) {
            flash('error', 'New password and confirmation do not match.');
            $this->redirect('/profile');
            return;
        }

        $users = $this->userModel();
        $raw   = $users->findById($userId);

        if (!$raw || !password_verify($currentPassword, (string) $raw['password'])) {
            flash('error', 'Your current password is incorrect.');
            $this->redirect('/profile');
            return;
        }

        $users->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        $session->regenerate();
        $session->regenerateToken();

        flash('success', 'Password updated successfully.');
        $this->redirect('/profile');
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
    }
}
