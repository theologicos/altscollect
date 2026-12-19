<?php

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\CollectionApiController;
use App\Controllers\Api\DriverApiController;
use App\Controllers\Api\FinancialRecordApiController;
use App\Controllers\Api\HealthController;
use App\Controllers\Api\OwnerApiController;
use App\Controllers\Api\ProfileApiController;
use App\Controllers\Api\SplitSettingApiController;
use App\Controllers\Api\TaxiApiController;
use App\Controllers\Api\UserApiController;
use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\TeamController;
use App\Controllers\UserController;
use App\Core\Roles;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;

// Public routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/team', [TeamController::class, 'index']);

// Guest authentication routes (public self-registration disabled; staff accounts created by admins)
$router->get('/login', [AuthController::class, 'loginForm'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, CsrfMiddleware::class]);

// Authenticated session routes
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Authenticated staff self-profile settings (Web UI, all staff roles)
$router->get('/profile', [ProfileController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->post('/profile', [ProfileController::class, 'updateProfile'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
    CsrfMiddleware::class,
]);
$router->post('/profile/password', [ProfileController::class, 'updatePassword'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
    CsrfMiddleware::class,
]);

// Operations & Fleet Administrator workspace
$router->get('/dashboard', [DashboardController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
]);
$router->post('/dashboard/action', [DashboardController::class, 'handle'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->get('/reports/export', [ReportController::class, 'exportCsv'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
]);

// Cashier workspace & shared collections view.
// Only cashiers record payments; admins review and approve (close) them.
$router->get('/cashierdashboard', [CashierController::class, 'cashierdashboard'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::CASHIER]],
]);
$router->post('/cashier/collections', [CashierController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::CASHIER]],
    CsrfMiddleware::class,
]);
$router->post('/cashier/collections/{id}/close', [CashierController::class, 'close'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
    CsrfMiddleware::class,
]);
$router->get('/collections', [CashierController::class, 'collections'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);

// Fleet Administrator-only staff user management (Web UI)
$router->get('/users', [UserController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
]);
$router->post('/users', [UserController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->post('/users/{id}/update', [UserController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->post('/users/{id}/status', [UserController::class, 'toggleStatus'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);

// JSON API routes
$router->get('/api/health', [HealthController::class, 'index']);
$router->get('/api/auth/csrf', [AuthApiController::class, 'csrf']);
$router->post('/api/auth/login', [AuthApiController::class, 'login'], [
    GuestMiddleware::class,
    CsrfMiddleware::class,
]);
$router->post('/api/auth/logout', [AuthApiController::class, 'logout'], [
    AuthMiddleware::class,
    CsrfMiddleware::class,
]);
$router->get('/api/auth/me', [AuthApiController::class, 'me'], [AuthMiddleware::class]);

// Authenticated self-profile API
$router->put('/api/profile', [ProfileApiController::class, 'updateProfile'], [
    AuthMiddleware::class,
    CsrfMiddleware::class,
]);
$router->put('/api/profile/password', [ProfileApiController::class, 'updatePassword'], [
    AuthMiddleware::class,
    CsrfMiddleware::class,
]);

// Fleet Administrator-only User Management API
$router->get('/api/users', [UserApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
]);
$router->get('/api/users/{id}', [UserApiController::class, 'show'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
]);
$router->post('/api/users', [UserApiController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->put('/api/users/{id}', [UserApiController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->patch('/api/users/{id}/status', [UserApiController::class, 'toggleStatus'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);

// Fleet Master Data APIs (Phase 3)
$router->get('/api/owners', [OwnerApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->get('/api/owners/{id}', [OwnerApiController::class, 'show'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->post('/api/owners', [OwnerApiController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->put('/api/owners/{id}', [OwnerApiController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->delete('/api/owners/{id}', [OwnerApiController::class, 'destroy'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);

$router->get('/api/taxis', [TaxiApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->get('/api/taxis/{id}', [TaxiApiController::class, 'show'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->post('/api/taxis', [TaxiApiController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->put('/api/taxis/{id}', [TaxiApiController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->delete('/api/taxis/{id}', [TaxiApiController::class, 'destroy'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);

$router->get('/api/drivers', [DriverApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->get('/api/drivers/{id}', [DriverApiController::class, 'show'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->post('/api/drivers', [DriverApiController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->put('/api/drivers/{id}', [DriverApiController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->delete('/api/drivers/{id}', [DriverApiController::class, 'destroy'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);

// Phase 4: Configurable Split Settings & Collections APIs
$router->get('/api/settings/split', [SplitSettingApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->put('/api/settings/split', [SplitSettingApiController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);

$router->get('/api/collections', [CollectionApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->get('/api/collections/{id}', [CollectionApiController::class, 'show'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
]);
$router->post('/api/collections', [CollectionApiController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::CASHIER]],
    CsrfMiddleware::class,
]);
$router->patch('/api/collections/{id}/close', [CollectionApiController::class, 'close'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, Roles::ALL],
    CsrfMiddleware::class,
]);
$router->post('/api/collections/day-close', [CollectionApiController::class, 'dayClose'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);

// Phase 5: Financial Records & Live Report Summary APIs
$router->get('/api/financial-records', [FinancialRecordApiController::class, 'index'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
]);
$router->get('/api/financial-records/{id}', [FinancialRecordApiController::class, 'show'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
]);
$router->post('/api/financial-records', [FinancialRecordApiController::class, 'store'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
    CsrfMiddleware::class,
]);
$router->put('/api/financial-records/{id}', [FinancialRecordApiController::class, 'update'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->patch('/api/financial-records/{id}/post', [FinancialRecordApiController::class, 'post'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->delete('/api/financial-records/{id}', [FinancialRecordApiController::class, 'destroy'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN]],
    CsrfMiddleware::class,
]);
$router->get('/api/reports/summary', [ReportController::class, 'summary'], [
    AuthMiddleware::class,
    [RoleMiddleware::class, [Roles::FLEET_ADMIN, Roles::OPERATIONS_MANAGER]],
]);
