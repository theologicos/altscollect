<?php

use App\Core\Model;

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';

use App\Controllers\AuthController;
use App\Core\Database;
use App\Core\Router;
use App\Models\User;

$db = Database::get();

$user = new User($db);
$auth = new AuthController($user);

$router = new Router();
$router->setController(AuthController::class, $auth);

return $router;
