<?php
class Router
{
    private array $routes = [];
    public function get(string $url, callable $controller): void
    {
        $this->routes['GET'][$url] = $controller;
    }
    public function post(string $url, callable $controller): void
    {
        $this->routes['POST'][$url] = $controller;
    }
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        if (isset($this->routes[$method][$url])) {
            call_user_func($this->routes[$method][$url]);
        } else {
            http_response_code(404);
            echo "Page introuvable";
        }
    }
}