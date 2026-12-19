<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;

class HomeController extends Controller
{
    public function index(Request $request): void
    {
        $user = $request->session()->get('user');

        if (!is_array($user)) {
            $this->redirect('/login');
            return;
        }

        $role = (string) ($user['role'] ?? Roles::CASHIER);
        $this->redirect(Roles::homePath($role));
    }
}
