<?php

// ========================================
// Router - Dinh tuyen URL -> Controller
// Phan tich URL, goi Middleware, tao Controller, chay Action
// Ho tro GET va POST, middleware chaining
// ========================================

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

    // Dieu phoi request: tim route khop -> chay middleware -> tao controller -> goi action
    public function dispatch(string $uri, string $httpMethod): void
    {
        $uri = '/' . trim(parse_url($uri, PHP_URL_PATH) ?? '', '/');
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }
        $pathMethods = [];

        foreach ($this->routes as $route) {
            if ($route['path'] !== $uri) {
                continue;
            }
            $pathMethods[] = $route['method'];
            if ($route['method'] !== $httpMethod) continue;

            try {
                foreach ($route['middleware'] as $middleware) {
                    Middleware::$middleware();
                }

                $controllerFile = __DIR__ . '/../app/controllers/' . $route['controller'] . '.php';

                if (!file_exists($controllerFile)) {
                    throw new RuntimeException('Controller file not found: ' . $route['controller']);
                }

                require_once $controllerFile;

                $controllerClass = $route['controller'];
                $controller = new $controllerClass($this->db);

                if (!method_exists($controller, $route['action'])) {
                    throw new RuntimeException('Action not found: ' . $route['controller'] . '@' . $route['action']);
                }

                $controller->{$route['action']}();
            } catch (Throwable $e) {
                ErrorHandler::handleException($e);
            }
            return;
        }

        if (str_starts_with($uri, '/api/')) {
            $status = $pathMethods ? 405 : 404;
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            if ($pathMethods) header('Allow: ' . implode(', ', array_unique($pathMethods)));
            echo json_encode(['error' => [
                'code' => $pathMethods ? 'method_not_allowed' : 'route_not_found',
                'message' => $pathMethods ? 'This method is not allowed for the endpoint.' : 'API endpoint not found.',
            ]], JSON_UNESCAPED_SLASHES);
            return;
        }

        http_response_code(404);

        $viewFile = __DIR__ . '/../app/views/errors/404.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            echo '<h1>404 — Page Not Found</h1>';
        }
    }
}
