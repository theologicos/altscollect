<?php

namespace App\Core;

class Router
{
    protected array $routes = [];
    protected array $controllers = [];

    public function setController(string $class, object $instance): void
    {
        $this->controllers[$class] = $instance;
    }

    public function get(string $uri, array $action, array $middleware = []): void
    {
        $this->routes['GET'][$uri] = [
            'action' => $action,
            'middleware' => $middleware
        ];
    }

    public function post(string $uri, array $action, array $middleware = []): void
    {
        $this->routes['POST'][$uri] = [
            'action' => $action,
            'middleware' => $middleware
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $route = $this->routes[$method][$uri] ?? null;

        if ($route == null) {
            http_response_code(404);
            echo '404 - Page not found';
            return;
        }

        foreach ($route['middleware'] as $middleware) {
            (new $middleware())->handle();
        }

        [$controller, $method] = $route['action'];

        $instance = $this->controllers[$controller];

        $request = new Request();

        $instance->$method($request);
    }
}
