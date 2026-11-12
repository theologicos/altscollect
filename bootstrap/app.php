<?php
require_once dirname(__DIR__) . '/config/paths.php';
require_once APP_PATH . '/Core/Controller.php';
require_once APP_PATH . '/Core/Router.php';
require_once APP_PATH . '/Controllers/UserController.php';

use App\Core\Router;

$router = new Router();

return $router;
