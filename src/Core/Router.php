<?php
// src/Core/Router.php

namespace App\Core;

class Router
{
    private array $routes   = [];
    private array $groups   = [];
    private string $prefix  = '';
    private array $middleware = [];

    // ── Registration ───────────────────────────────────────────

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $prevPrefix     = $this->prefix;
        $prevMiddleware = $this->middleware;

        $this->prefix     = $prevPrefix . $prefix;
        $this->middleware = [...$prevMiddleware, ...$middleware];

        $callback($this);

        $this->prefix     = $prevPrefix;
        $this->middleware = $prevMiddleware;
    }

    private function addRoute(string $method, string $path, array|callable $handler, array $middleware): void
    {
        $fullPath = $this->prefix . $path;
        $this->routes[] = [
            'method'     => $method,
            'path'       => $fullPath,
            'pattern'    => $this->buildPattern($fullPath),
            'handler'    => $handler,
            'middleware' => [...$this->middleware, ...$middleware],
        ];
    }

    private function buildPattern(string $path): string
    {
        $pattern = preg_replace('/\{([a-z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    // ── Dispatch ───────────────────────────────────────────────

    public function dispatch(string $method, string $uri): void
    {
        $uri = strtok($uri, '?'); // strip query string

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) continue;
            if (!preg_match($route['pattern'], $uri, $matches)) continue;

            // Extract named params
            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

            // Run middleware stack
            foreach ($route['middleware'] as $mw) {
                if (is_string($mw)) {
                    $mwInstance = new $mw();
                    $mwInstance->handle();
                } elseif (is_callable($mw)) {
                    $mw();
                }
            }

            // Call handler
            $this->callHandler($route['handler'], $params);
            return;
        }

        // 404
        http_response_code(404);
        $viewPath = dirname(__DIR__) . '/Views/errors/404.php';
        if (file_exists($viewPath)) require $viewPath;
        else echo '<h1>404 — Page introuvable</h1>';
    }

    private function callHandler(array|callable $handler, array $params): void
    {
        if (is_callable($handler)) {
            $handler($params);
            return;
        }

        [$controllerClass, $method] = $handler;

        if (!class_exists($controllerClass)) {
            throw new \RuntimeException("Controller $controllerClass not found.");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $method)) {
            throw new \RuntimeException("Method $method not found in $controllerClass.");
        }

        $controller->$method($params);
    }
}
