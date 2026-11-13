<?php

use App\Controllers\UserController;
use App\Middleware\AuthMiddleware;

$router->get('/users', [UserController::class, 'index'], [AuthMiddleware::class]);
