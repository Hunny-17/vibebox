<?php

class Router
{
    private PDO $db;
    private array $routes = [];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function get(string $path, string $controller, string $method, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $controller, $method, $middleware);
    }

    public function post(string $path, string $controller, string $method, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $controller, $method, $middleware);
    }

    private function addRoute(string $httpMethod, string $path, string $controller, string $method, array $middleware): void
    {
        $this->routes[] = [
            'method'     => $httpMethod,
            'path'       => $path,
            'controller' => $controller,
            'action'     => $method,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $uri, string $httpMethod): void
    {
        $uri = '/' . trim(parse_url($uri, PHP_URL_PATH) ?? '', '/');
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $httpMethod || $route['path'] !== $uri) {
                continue;
            }

            foreach ($route['middleware'] as $middleware) {
                Middleware::$middleware();
            }

            $controllerFile = __DIR__ . '/../app/controllers/' . $route['controller'] . '.php';

            if (!file_exists($controllerFile)) {
                http_response_code(500);
                echo 'Controller not found.';
                return;
            }

            require_once $controllerFile;

            $controllerClass = $route['controller'];
            $controller = new $controllerClass($this->db);

            if (!method_exists($controller, $route['action'])) {
                http_response_code(500);
                echo 'Action not found.';
                return;
            }

            $controller->{$route['action']}();
            return;
        }

        http_response_code(404);
        echo '404 Not Found';
    }
}
