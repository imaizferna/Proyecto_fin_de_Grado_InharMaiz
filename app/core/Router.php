<?php
class Router {
    private $routes = [];

    public function add($uri, $controller, $method = 'index') {
        $this->routes[$uri] = ['controller' => $controller, 'method' => $method];
    }

    public function dispatch($uri) {
        $uri = strtok($uri, '?');
        
        if (isset($this->routes[$uri])) {
            $controllerName = $this->routes[$uri]['controller'];
            $methodName = $this->routes[$uri]['method'];
            require_once __DIR__ . '/../controllers/' . $controllerName . '.php';
            $controller = new $controllerName();
            if (method_exists($controller, $methodName)) {
                $controller->$methodName();
            } else {
                echo "Error: método $methodName no encontrado en $controllerName";
            }
        } else {
            http_response_code(404);
            echo "404 Not Found";
        }
    }
}