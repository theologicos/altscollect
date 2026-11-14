<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\User;

class AuthController extends Controller
{
    public function __construct(private User $user) {}

    public function loginForm(Request $request): void
    {
        $session = $request->session();

        $this->view('auth/login', [
            'errors' => $session->getFlash('errors', []),
            'old' => $session->getFlash('old', []),
        ]);
    }

    public function login(Request $request): void
    {
        try {
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required'
            ]);
        } catch (\InvalidArgumentException $e) {
            $request->session()->flash('errors', [
                'email' => 'Email must be valid.',
            ]);

            $request->session()->flash('old', [
                'email' => $request->input('email'),
            ]);

            $this->redirect('/login');
            return;
        }

        // $remember = $request->boolean('remember');

        $user = $this->user->findByEmail($credentials['email']);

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

        $session = $request->session();

        $session->regenerate();

        $session->put('user', [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
        ]);

        $session->flash('success', 'Welcome back!');

        $this->redirect('/');
    }

    public function logout(Request $request): void
    {
        $session = $request->session();

        $session->invalidate();
        $session->regenerateToken();

        $session->flash('success', 'You have been logged out.');

        $this->redirect('/');
    }
}
