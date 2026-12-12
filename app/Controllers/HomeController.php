<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

class HomeController extends Controller
{
    public function index(Request $request): void
    {
        $signedIn = $request->session()->has('user');

        $this->redirect($signedIn ? '/dashboard' : '/login');
    }
}
