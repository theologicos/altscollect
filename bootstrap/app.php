<?php

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';
require_once APP_PATH . '/helpers.php';

use App\Controllers\Api\HealthController;
use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\TeamController;
use App\Controllers\UserController;
use App\Core\Database;
use App\Core\Router;
use App\Models\User;

$router = new Router();

// Lazy-load User/DB inside AuthController so GET /login and non-DB routes still render if DB is offline.
$router->setController(
    AuthController::class,
    new AuthController(static fn (): User => new User(Database::get()))
);

$router->setController(UserController::class, new UserController());
$router->setController(HomeController::class, new HomeController());
$router->setController(DashboardController::class, new DashboardController());
$router->setController(CashierController::class, new CashierController());
$router->setController(TeamController::class, new TeamController());
$router->setController(HealthController::class, new HealthController());

return $router;
