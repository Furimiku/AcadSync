<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, path: string, handler: callable}> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes[] = ['method' => 'GET', 'path' => $path, 'handler' => $handler];
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes[] = ['method' => 'POST', 'path' => $path, 'handler' => $handler];
    }

    public function dispatch(string $method, string $route): void
    {
        $route = '/' . trim($route, '/');
        if ($route === '//') {
            $route = '/';
        }

        foreach ($this->routes as $r) {
            if ($r['method'] === strtoupper($method) && $r['path'] === $route) {
                ($r['handler'])();
                return;
            }
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Page Not Found']);
    }
}
