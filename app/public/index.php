<?php
require_once __DIR__ . '/../core/functions.php';

$routes = [
    '/' => 'show_dashboard',
    '/dashboard' => 'show_dashboard',
    '/api/historical' => 'get_historical_json',
    '/login' => 'handle_login',
    '/logout' => 'handle_logout',
    '/umbrales' => 'show_umbrales',
    '/umbrales/crear' => 'create_umbral',
    '/umbrales/editar' => 'edit_umbral',
    '/umbrales/eliminar' => 'delete_umbral',
];

$requestUri = $_SERVER['REQUEST_URI'];
$uri = strtok($requestUri, '?');

if (isset($routes[$uri])) {
    $function = $routes[$uri];
    if ($function === 'edit_umbral' || $function === 'delete_umbral') {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $db = get_db_connection();
            $function($db, $id);
        } else {
            http_response_code(400);
            echo "ID requerido";
        }
    } elseif ($function === 'show_dashboard') {
        $function();
    } else {
        $db = get_db_connection();
        $function($db);
    }
} else {
    http_response_code(404);
    echo "404 Not Found";
}
?>