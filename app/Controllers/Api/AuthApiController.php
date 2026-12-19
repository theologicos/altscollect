<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Core\ValidationException;
use App\Models\User;

class AuthApiController extends Controller
{
    public function __construct(private User|\Closure $user) {}

    public function csrf(Request $request): void
    {
        $token = $request->session()->token();

        $this->json([
            'success' => true,
            'message' => 'CSRF token issued.',
            'data'    => [
                'csrf_token' => $token,
            ],
        ]);
    }

    public function login(Request $request): void
    {
        try {
            $credentials = $request->validate([
                'email'    => 'required|email',
                'password' => 'required',
            ]);
        } catch (ValidationException $e) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
            return;
        }

        $user = $this->userModel()->findByEmail($credentials['email']);

        if (!$user || !password_verify((string) $request->input('password', ''), (string) $user['password'])) {
            $this->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
            return;
        }

        if (!(bool) ((int) ($user['is_active'] ?? 1))) {
            $this->json([
                'success' => false,
                'message' => 'This staff account is deactivated. Contact your Fleet Administrator.',
            ], 403);
            return;
        }

        $session = $request->session();
        $session->regenerate();
        $session->regenerateToken();

        $publicUser = User::toPublicArray($user);
        $session->put('user', $publicUser);

        $this->json([
            'success' => true,
            'message' => 'Authenticated successfully.',
            'data'    => [
                'user'       => $publicUser,
                'csrf_token' => $session->token(),
            ],
        ]);
    }

    public function logout(Request $request): void
    {
        $session = $request->session();
        $session->invalidate();
        $session->regenerateToken();

        $this->json([
            'success' => true,
            'message' => 'Logged out successfully.',
            'data'    => [
                'csrf_token' => $session->token(),
            ],
        ]);
    }

    public function me(Request $request): void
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

        $publicUser = $this->userModel()->findPublicById($userId);

        if ($publicUser === null) {
            $this->json([
                'success' => false,
                'message' => 'Authenticated account no longer exists.',
            ], 401);
            return;
        }

        if (!($publicUser['is_active'] ?? false)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->json([
                'success' => false,
                'message' => 'This staff account is deactivated. Contact your Fleet Administrator.',
            ], 403);
            return;
        }

        $request->session()->put('user', $publicUser);

        $this->json([
            'success' => true,
            'message' => 'Authenticated user retrieved.',
            'data'    => [
                'user' => $publicUser,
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
