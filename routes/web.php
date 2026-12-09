<?php

use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\LoginController;
use App\Controllers\RegisterController;
use App\Controllers\UserController;
use App\Controllers\CashierController;
use App\Controllers\TeamController;

$router->get('/users', [UserController::class, 'index']);

/* ==========================================================================
 * Frontend pages (Features/Frontend) — same style as the /users route above:
 * exact path + [Controller::class, 'method'].
 * ========================================================================== */

// Site front door: signed-in visitors → /dashboard, everyone else → /login.
$router->get('/', [HomeController::class, 'index']);

// Sign in / sign out. POST /login is the placeholder handler until the
// backend integration; it keeps the same session-based flow.
$router->get('/login', [LoginController::class, 'index']);
$router->post('/login', [LoginController::class, 'authenticate']);
$router->get('/logout', [LoginController::class, 'logout']);

// Create an account.
$router->get('/register', [RegisterController::class, 'index']);
$router->post('/register', [RegisterController::class, 'store']);

// Fleet dashboard (all six modules) + its mock form endpoint.
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->post('/dashboard/action', [DashboardController::class, 'handle']);

//Cashier
$router->get('/cashierdashboard', [CashierController::class, 'cashierdashboard']);
$router->get('/collections', [CashierController::class, 'collections']);

// Public Development Team directory (accessible without signing in).
$router->get('/team', [TeamController::class, 'index']);