<?php
require_once dirname(__DIR__) . '/config/paths.php';
require_once APP_PATH . '/Core/Controller.php';
require_once APP_PATH . '/Core/Router.php';
require_once APP_PATH . '/Controllers/UserController.php';

// Frontend feature controllers (registered the same way UserController is).
require_once APP_PATH . '/Controllers/HomeController.php';
require_once APP_PATH . '/Controllers/LoginController.php';
require_once APP_PATH . '/Controllers/RegisterController.php';
require_once APP_PATH . '/Controllers/DashboardController.php';
require_once APP_PATH . '/Controllers/CashierController.php';
require_once APP_PATH . '/Controllers/TeamController.php';

// View helpers (e(), icon(), money(), flash) — plain functions, no autoload.
require_once APP_PATH . '/helpers.php';

use App\Core\Router;

$router = new Router();

return $router;
