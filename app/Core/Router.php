<?php

namespace App\Core;

class Router
{
    protected array $routes = [];

    public function get(string $uri, array $action): void
    {
        $this->routes['GET'][$uri] = $action;
    }

    public function post(string $uri, array $action): void
    {
        $this->routes['POST'][$uri] = $action;
    }

    public function dispatch(string $method, string $uri): void
    {
        $action = $this->routes[$method][$uri] ?? null;

        if ($action == null) {
            http_response_code(404);
            echo '404 - Page not found';
            return;
        }

        [$controller, $method] = $action;

        $instance = new $controller;
        $instance->$method();
    }
}
