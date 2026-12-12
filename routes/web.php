<?php

use App\Controllers\Api\HealthController;
use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\TeamController;
use App\Controllers\UserController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

// Public routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/team', [TeamController::class, 'index']);

// Guest authentication routes (public self-registration disabled; staff accounts created by admins)
$router->get('/login', [AuthController::class, 'loginForm'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, CsrfMiddleware::class]);

// Authenticated routes (POST-only logout with CSRF protection)
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);
$router->post('/dashboard/action', [DashboardController::class, 'handle'], [AuthMiddleware::class, CsrfMiddleware::class]);

$router->get('/cashierdashboard', [CashierController::class, 'cashierdashboard'], [AuthMiddleware::class]);
$router->get('/collections', [CashierController::class, 'collections'], [AuthMiddleware::class]);

$router->get('/users', [UserController::class, 'index'], [AuthMiddleware::class]);

// JSON API routes
$router->get('/api/health', [HealthController::class, 'index']);
