<?php
header('Content-Type: application/json');
$redis = new Redis();
$redis->connect('redis', 6379);
$avg = $redis->get('avg_temp_last_3h');

if ($avg !== false) {
    echo json_encode(['avg' => (float)$avg]);
} else {
    $messages = $redis->xRange('weather_stream', '-', '+');
    if (empty($messages)) {
        echo json_encode(['avg' => null]);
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
    $avg = !empty($temps) ? round(array_sum($temps) / count($temps), 2) : null;
    if ($avg !== null) {
        $redis->setex('avg_temp_last_3h', 10800, $avg);
    }
    echo json_encode(['avg' => $avg]);
}