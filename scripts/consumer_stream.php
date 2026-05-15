<?php
$root = __DIR__ . '/..';
require_once $root . '/core/functions.php';

$redis = new Redis();
$redis->connect('redis', 6379);

$streamKey = 'weather_stream';
$messages = $redis->xRange($streamKey, '-', '+');
if (empty($messages)) {
    echo "No hay mensajes en el stream.\n";
    exit;
}

$now = time();
$threeHoursAgo = $now - 10800;
$temps = [];
foreach ($messages as $id => $msg) {
    $msgTime = (int)explode('-', $id)[0];
    if ($msgTime >= $threeHoursAgo) {
        $temps[] = (float)$msg['temp'];
    }
}

$avgTemp = !empty($temps) ? round(array_sum($temps) / count($temps), 2) : null;
if ($avgTemp !== null) {
    $redis->setex('avg_temp_last_3h', 10800, $avgTemp);
    echo "Temperatura media últimas 3 horas: $avgTemp °C\n";
} else {
    echo "No hay datos suficientes.\n";
}