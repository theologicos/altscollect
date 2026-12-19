<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;
use App\Core\ValidationException;
use App\Models\User;

class AuthController extends Controller
{
    public function __construct(private User|\Closure $user) {}

    public function loginForm(Request $request): void
    {
        $session = $request->session();

        $this->view('auth/login', [
            'errors'  => $session->getFlash('errors', []),
            'old'     => $session->getFlash('old', []),
            'success' => $session->getFlash('success', ''),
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
            $request->session()->flash('errors', $e->errors());
            $request->session()->flash('old', [
                'email' => (string) $request->input('email', ''),
            ]);

            $this->redirect('/login');
            return;
        }

        $user = $this->userModel()->findByEmail($credentials['email']);

        if (!$user || !password_verify(
            $credentials['password'],
            $user['password']
        )) {
            $request->session()->flash('errors', [
                'email' => 'The provided credentials do not match our records.',
            ]);

            $request->session()->flash('old', [
                'email' => $credentials['email'],
            ]);

            $this->redirect('/login');
            return;
        }

        if (!(bool) ((int) ($user['is_active'] ?? 1))) {
            $request->session()->flash('errors', [
                'email' => 'This staff account is deactivated. Contact your Fleet Administrator.',
            ]);

            $request->session()->flash('old', [
                'email' => $credentials['email'],
            ]);

            $this->redirect('/login');
            return;
        }

        $session = $request->session();

        $session->regenerate();
        $session->regenerateToken();

        $publicUser = User::toPublicArray($user);
        $session->put('user', $publicUser);

        $session->flash('success', 'Welcome back!');

        $this->redirect(Roles::homePath($publicUser['role']));
    }

    public function logout(Request $request): void
    {
        $session = $request->session();

        $session->invalidate();
        $session->regenerateToken();

        $session->flash('success', 'You have been logged out.');

        $this->redirect('/login');
    }

    private function userModel(): User
    {
        if ($this->user instanceof \Closure) {
            $this->user = ($this->user)();
        }

        return $this->user;
    }
}
