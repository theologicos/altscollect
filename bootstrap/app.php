<?php

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';
require_once APP_PATH . '/helpers.php';

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\DriverApiController;
use App\Controllers\Api\HealthController;
use App\Controllers\Api\OwnerApiController;
use App\Controllers\Api\ProfileApiController;
use App\Controllers\Api\TaxiApiController;
use App\Controllers\Api\UserApiController;
use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\TeamController;
use App\Controllers\UserController;
use App\Core\Database;
use App\Core\Router;
use App\Models\Driver;
use App\Models\Owner;
use App\Models\Taxi;
use App\Models\User;

$router = new Router();

// Lazy-load PDO models so non-DB routes still render if MySQL is offline.
$userFactory   = static fn (): User => new User(Database::get());
$ownerFactory  = static fn (): Owner => new Owner(Database::get());
$taxiFactory   = static fn (): Taxi => new Taxi(Database::get());
$driverFactory = static fn (): Driver => new Driver(Database::get());

$router->setController(AuthController::class, new AuthController($userFactory));
$router->setController(UserController::class, new UserController($userFactory));
$router->setController(
    DashboardController::class,
    new DashboardController($userFactory, $ownerFactory, $taxiFactory, $driverFactory)
);
$router->setController(HomeController::class, new HomeController());
$router->setController(CashierController::class, new CashierController());
$router->setController(TeamController::class, new TeamController());

$router->setController(HealthController::class, new HealthController());
$router->setController(AuthApiController::class, new AuthApiController($userFactory));
$router->setController(ProfileApiController::class, new ProfileApiController($userFactory));
$router->setController(UserApiController::class, new UserApiController($userFactory));
$router->setController(OwnerApiController::class, new OwnerApiController($ownerFactory));
$router->setController(TaxiApiController::class, new TaxiApiController($taxiFactory, $ownerFactory));
$router->setController(DriverApiController::class, new DriverApiController($driverFactory));

return $router;
