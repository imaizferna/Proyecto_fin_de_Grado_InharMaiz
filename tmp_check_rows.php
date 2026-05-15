<?php
try {
    $pdo = new PDO('mysql:host=db;dbname=weather_db', 'weather_user', 'weather_pass');
    $stmt = $pdo->query('SELECT COUNT(*) AS c FROM weather_data');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo $row['c'];
} catch (Exception $e) {
    echo 'ERROR: ' . $e->getMessage();
}
