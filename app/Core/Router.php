<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router HTTP ringan mendukung metode GET dan POST berbasis parameter rute (?r=...).
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    /**
     * @param class-string $controllerClass
     */
    public function get(string $route, string $controllerClass, string $method): void
    {
        $this->routes['GET'][trim($route, '/')] = [$controllerClass, $method];
    }

    /**
     * @param class-string $controllerClass
     */
    public function post(string $route, string $controllerClass, string $method): void
    {
        $this->routes['POST'][trim($route, '/')] = [$controllerClass, $method];
    }

    public function dispatch(): void
    {
        $httpMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!isset($this->routes[$httpMethod])) {
            $httpMethod = 'GET';
        }

        $route = isset($_GET['r']) ? trim((string) $_GET['r'], '/') : '';
        if ($route === '') {
            $route = 'beranda';
        }

        if (!isset($this->routes[$httpMethod][$route])) {
            http_response_code(404);
            $views404 = dirname(__DIR__, 2) . '/views/errors/404.php';
            if (is_file($views404)) {
                require $views404;
            } else {
                echo '404 - Halaman tidak ditemukan.';
            }
            return;
        }

        [$controllerClass, $action] = $this->routes[$httpMethod][$route];
        if (!class_exists($controllerClass)) {
            http_response_code(500);
            echo 'Modul aplikasi belum tersedia.';
            return;
        }

        $controller = new $controllerClass();
        $controller->{$action}();
    }
}
