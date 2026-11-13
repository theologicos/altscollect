<?php
require_once dirname(__DIR__) . '/config/paths.php';
require_once __DIR__ . '/autoload.php';

use App\Core\Router;

$router = new Router();

return $router;
