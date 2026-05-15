<?php
header('Content-Type: application/json');

$centerLat = 42.8125;
$centerLon = -1.6458;

$redis = new Redis();
$redis->connect('redis', 6379);
$cached = $redis->get('current_weather');
if ($cached) {
    $weather = json_decode($cached, true);
    $temp = $weather['temp'] ?? 15.0;
} else {
    $temp = 15.0;
}

$points = [];
for ($i = -3; $i <= 3; $i++) {
    for ($j = -3; $j <= 3; $j++) {
        $lat = $centerLat + ($i * 0.01);
        $lon = $centerLon + ($j * 0.01);
        $dist = abs($i) + abs($j);
        $tempPoint = $temp - ($dist * 0.3);
        $points[] = [$lat, $lon, $tempPoint];
    }
}
echo json_encode($points);