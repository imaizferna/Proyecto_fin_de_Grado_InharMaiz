<?php
require_once __DIR__ . '/../core/functions.php';

try {
    $db = get_db_connection();
    $data = get_historical_weather($db);
    header('Content-Type: application/json');
    echo json_encode(array_reverse($data));
} catch (Exception $e) {
    echo json_encode([]);
}  