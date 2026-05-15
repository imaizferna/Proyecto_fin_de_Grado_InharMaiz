<?php
require_once __DIR__ . '/../core/functions.php';

$db = get_db_connection();
$stmt = $db->prepare("SELECT wd.fetched_at, wd.temperature, wd.humidity, wd.pressure, wd.wind_speed, l.city
                      FROM weather_data wd
                      JOIN locations l ON wd.location_id = l.id
                      WHERE wd.location_id = 1
                      ORDER BY wd.fetched_at DESC");
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="informe_meteorologico.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Fecha', 'Temperatura (°C)', 'Humedad (%)', 'Presión (hPa)', 'Viento (km/h)', 'Ciudad']);

foreach ($data as $row) {
    fputcsv($output, [
        $row['fetched_at'],
        $row['temperature'],
        $row['humidity'],
        $row['pressure'],
        $row['wind_speed'],
        $row['city']
    ]);
}
fclose($output);
exit;