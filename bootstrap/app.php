<?php

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';
require_once APP_PATH . '/helpers.php';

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
use App\Core\Database;
use App\Core\Router;
use App\Models\Collection;
use App\Models\Driver;
use App\Models\FinancialRecord;
use App\Models\Owner;
use App\Models\SplitSetting;
use App\Models\Taxi;
use App\Models\User;

$router = new Router();

// Lazy-load PDO models so non-DB routes still render if MySQL is offline.
$userFactory       = static fn (): User => new User(Database::get());
$ownerFactory      = static fn (): Owner => new Owner(Database::get());
$taxiFactory       = static fn (): Taxi => new Taxi(Database::get());
$driverFactory     = static fn (): Driver => new Driver(Database::get());
$collectionFactory = static fn (): Collection => new Collection(Database::get());
$splitFactory      = static fn (): SplitSetting => new SplitSetting(Database::get());
$financialFactory  = static fn (): FinancialRecord => new FinancialRecord(Database::get());

$router->setController(AuthController::class, new AuthController($userFactory));
$router->setController(ProfileController::class, new ProfileController($userFactory));
$router->setController(UserController::class, new UserController($userFactory));
$router->setController(
    DashboardController::class,
    new DashboardController(
        $userFactory,
        $ownerFactory,
        $taxiFactory,
        $driverFactory,
        $collectionFactory,
        $splitFactory,
        $financialFactory
    )
);
$router->setController(
    CashierController::class,
    new CashierController($userFactory, $taxiFactory, $driverFactory, $collectionFactory, $splitFactory)
);
$router->setController(
    ReportController::class,
    new ReportController($collectionFactory, $financialFactory, $driverFactory, $taxiFactory, $ownerFactory)
);
$router->setController(HomeController::class, new HomeController());
$router->setController(TeamController::class, new TeamController());

$router->setController(HealthController::class, new HealthController());
$router->setController(AuthApiController::class, new AuthApiController($userFactory));
$router->setController(ProfileApiController::class, new ProfileApiController($userFactory));
$router->setController(UserApiController::class, new UserApiController($userFactory));
$router->setController(OwnerApiController::class, new OwnerApiController($ownerFactory));
$router->setController(TaxiApiController::class, new TaxiApiController($taxiFactory, $ownerFactory, $collectionFactory));
$router->setController(DriverApiController::class, new DriverApiController($driverFactory, $collectionFactory));
$router->setController(SplitSettingApiController::class, new SplitSettingApiController($splitFactory));
$router->setController(
    CollectionApiController::class,
    new CollectionApiController($collectionFactory, $taxiFactory, $driverFactory, $splitFactory)
);
$router->setController(FinancialRecordApiController::class, new FinancialRecordApiController($financialFactory));

return $router;
