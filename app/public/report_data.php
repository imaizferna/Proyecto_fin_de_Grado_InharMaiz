<?php
require_once __DIR__ . '/../core/functions.php';

header('Content-Type: application/json');

try {
    $db = get_db_connection();
    $stmt = $db->prepare("SELECT wd.fetched_at, wd.temperature, wd.humidity, wd.pressure, wd.wind_speed, l.city
                          FROM weather_data wd
                          JOIN locations l ON wd.location_id = l.id
                          WHERE wd.location_id = 1
                          ORDER BY wd.fetched_at DESC");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($data);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}