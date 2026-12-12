<?php

namespace App\Core;

class Router
{
    protected array $routes = [];
    protected array $controllers = [];

    public function setController(string $class, object|callable $controller): void
    {
        $this->controllers[$class] = $controller;
    }

    public function get(string $uri, array $action, array $middleware = []): void
    {
        $this->addRoute('GET', $uri, $action, $middleware);
    }

    public function post(string $uri, array $action, array $middleware = []): void
    {
        $this->addRoute('POST', $uri, $action, $middleware);
    }

    public function put(string $uri, array $action, array $middleware = []): void
    {
        $this->addRoute('PUT', $uri, $action, $middleware);
    }

    public function patch(string $uri, array $action, array $middleware = []): void
    {
        $this->addRoute('PATCH', $uri, $action, $middleware);
    }

    public function delete(string $uri, array $action, array $middleware = []): void
    {
        $this->addRoute('DELETE', $uri, $action, $middleware);
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $uri = $this->normalizeUri($uri);
        $request = new Request();

        [$route, $params] = $this->matchRoute($method, $uri);

        if ($route === null) {
            http_response_code(404);
            if ($request->expectsJson()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Resource not found.',
                ], JSON_UNESCAPED_SLASHES);
                return;
            }

            echo '404 - Page not found';
            return;
        }

        $request->setRouteParams($params);

        foreach ($route['middleware'] as $middleware) {
            if (is_array($middleware)) {
                [$middlewareClass, $arg] = $middleware;
                (new $middlewareClass($arg))->handle();
            } else {
                (new $middleware())->handle();
            }
        }

        [$controller, $actionMethod] = $route['action'];
        $instance = $this->resolveController($controller);

        $instance->$actionMethod($request);
    }

    private function addRoute(string $method, string $uri, array $action, array $middleware): void
    {
        $normalized = $this->normalizeUri($uri);
        $this->routes[$method][$normalized] = [
            'action'     => $action,
            'middleware' => $middleware,
        ];
    }

    private function normalizeUri(string $uri): string
    {
        if ($uri === '' || $uri === '/') {
            return '/';
        }

        return rtrim($uri, '/') ?: '/';
    }

    private function matchRoute(string $method, string $uri): array
    {
        $methodRoutes = $this->routes[$method] ?? [];

        if (isset($methodRoutes[$uri])) {
            return [$methodRoutes[$uri], []];
        }

        foreach ($methodRoutes as $pattern => $route) {
            if (!str_contains($pattern, '{')) {
                continue;
            }

            $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
            if ($regex === null) {
                continue;
            }

            if (preg_match('#^' . $regex . '$#', $uri, $matches)) {
                $params = array_filter($matches, static fn (string|int $k): bool => is_string($k), ARRAY_FILTER_USE_KEY);
                return [$route, $params];
            }
        }

        return [null, []];
    }

    private function resolveController(string $controller): object
    {
        if (isset($this->controllers[$controller])) {
            $entry = $this->controllers[$controller];
            if (is_callable($entry)) {
                $entry = $entry();
                $this->controllers[$controller] = $entry;
            }
            return $entry;
        }

        $reflection = new \ReflectionClass($controller);
        $constructor = $reflection->getConstructor();

        if ($constructor === null || $constructor->getNumberOfRequiredParameters() === 0) {
            $instance = new $controller();
            $this->controllers[$controller] = $instance;
            return $instance;
        }

        throw new \RuntimeException("Controller {$controller} requires dependencies and is not registered in Router.");
    }
}
