<?php
/**
 * Simple API Router
 * Menghubungkan action GET/POST ke controller method
 */
class Router {
    private array $routes = [];

    /**
     * Daftarkan route GET
     * @param string   $action  nilai ?action=...
     * @param callable $handler closure atau [Controller, 'method']
     */
    public function get(string $action, callable $handler): void {
        $this->routes['GET'][$action] = $handler;
    }

    /**
     * Daftarkan route POST
     */
    public function post(string $action, callable $handler): void {
        $this->routes['POST'][$action] = $handler;
    }

    /**
     * Dispatch request ke handler yang sesuai
     */
    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $action = $_GET['action'] ?? 'getData';

        // Handle preflight CORS
        if ($method === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        if (isset($this->routes[$method][$action])) {
            try {
                call_user_func($this->routes[$method][$action]);
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'error'   => $e->getMessage(),
                ]);
            }
            return;
        }

        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error'   => "Route tidak ditemukan: [{$method}] action={$action}",
        ]);
    }
}
