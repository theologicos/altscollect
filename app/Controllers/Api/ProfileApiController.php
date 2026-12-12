<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\User;

class ProfileApiController extends Controller
{
    public function __construct(private User|\Closure $user) {}

    public function updateProfile(Request $request): void
    {
        $sessionUser = $request->session()->get('user');
        $userId      = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        if ($userId <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Authentication required.',
            ], 401);
            return;
        }

        try {
            $data = $request->validate([
                'name'     => 'required|min:2|max:120',
                'username' => 'required|min:3|max:100',
                'email'    => 'required|email|max:255',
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

        $emailOwner = $users->findByEmail($cleanEmail);
        if ($emailOwner !== null && (int) $emailOwner['id'] !== $userId) {
            $this->json([
                'success' => false,
                'message' => 'Email address is already in use by another staff account.',
            ], 409);
            return;
        }

        $usernameOwner = $users->findByUsername($data['username']);
        if ($usernameOwner !== null && (int) $usernameOwner['id'] !== $userId) {
            $this->json([
                'success' => false,
                'message' => 'Username is already in use by another staff account.',
            ], 409);
            return;
        }

        // Only safe profile attributes are updated; role and is_active cannot be self-modified.
        $users->update($userId, [
            'name'     => $data['name'],
            'username' => $data['username'],
            'email'    => $cleanEmail,
        ]);

        $updated = $users->findPublicById($userId);
        if ($updated !== null) {
            $request->session()->put('user', $updated);
        }

        $this->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data'    => [
                'user' => $updated,
            ],
        ]);
    }

    public function updatePassword(Request $request): void
    {
        $session     = $request->session();
        $sessionUser = $session->get('user');
        $userId      = is_array($sessionUser) ? (int) ($sessionUser['id'] ?? 0) : 0;

        if ($userId <= 0) {
            $this->json([
                'success' => false,
                'message' => 'Authentication required.',
            ], 401);
            return;
        }

        try {
            $request->validate([
                'current_password' => 'required',
                'new_password'     => 'required|min:8|max:128',
                'confirm_password' => 'required',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $currentPassword = (string) $request->input('current_password', '');
        $newPassword     = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');

        if ($newPassword !== $confirmPassword) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'confirm_password' => 'Password confirmation does not match.',
                ],
            ], 422);
            return;
        }

        $users = $this->userModel();
        $raw   = $users->findById($userId);

        if (!$raw || !password_verify($currentPassword, (string) $raw['password'])) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => [
                    'current_password' => 'Current password is incorrect.',
                ],
            ], 422);
            return;
        }

        $users->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        $session->regenerate();
        $session->regenerateToken();

        $this->json([
            'success' => true,
            'message' => 'Password updated successfully.',
            'data'    => [
                'csrf_token' => $session->token(),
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
