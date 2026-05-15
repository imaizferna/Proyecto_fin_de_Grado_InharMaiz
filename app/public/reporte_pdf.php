<?php
require_once __DIR__ . '/../core/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$db = get_db_connection();
$stmt = $db->prepare("SELECT wd.fetched_at, wd.temperature, wd.humidity, wd.pressure, wd.wind_speed, l.city
                      FROM weather_data wd
                      JOIN locations l ON wd.location_id = l.id
                      WHERE wd.location_id = 1
                      ORDER BY wd.fetched_at DESC
                      LIMIT 100");
$stmt->execute();
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Informe Meteorológico</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; }
        h1 { color: #333; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <h1>Informe Meteorológico</h1>
    <p>Generado el: ' . date('d/m/Y H:i:s') . '</p>
    <table>
        <tr>
            <th>Fecha</th>
            <th>Temperatura (°C)</th>
            <th>Humedad (%)</th>
            <th>Presión (hPa)</th>
            <th>Viento (km/h)</th>
            <th>Ciudad</th>
        </tr>';

foreach ($data as $row) {
    $html .= '<tr>
        <td>' . htmlspecialchars($row['fetched_at']) . '</td>
        <td>' . htmlspecialchars($row['temperature']) . '</td>
        <td>' . htmlspecialchars($row['humidity']) . '</td>
        <td>' . htmlspecialchars($row['pressure']) . '</td>
        <td>' . htmlspecialchars($row['wind_speed']) . '</td>
        <td>' . htmlspecialchars($row['city']) . '</td>
    </tr>';
}

$html .= '</table>
    <div class="footer">Panel Meteorológico - Datos históricos</div>
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("informe_meteorologico.pdf", ["Attachment" => true]);