<?php

// One shared session for the whole app: login state, one-shot flash messages.
session_start();

$router = require_once dirname(__DIR__) . '/bootstrap/app.php';

require_once ROUTES_PATH . '/web.php';

$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    parse_url($_SERVER['REQUEST_URI'],  PHP_URL_PATH)
);
