<?php
function get_db_connection() {
    require_once __DIR__ . '/Database.php';
    $db = (new Database())->getConnection();
    return $db;
}

function show_dashboard($db = null) {
    $current = null;
    $from_cache = false;

    try {
        $redis = new Redis();
        $redis->connect('redis', 6379);
        $cached = $redis->get('current_weather');
        if ($cached) {
            $current = json_decode($cached, true);
            $current['fetched_at'] = date('Y-m-d H:i:s');
            $from_cache = true;
        }
    } catch (Exception $e) {
        // Redis unavailable — we'll try DB fallback
    }

    if (!$current) {
        try {
            if ($db === null) {
                $db = get_db_connection();
            }
            $stmt = $db->prepare("SELECT * FROM weather_data WHERE location_id = 1 ORDER BY fetched_at DESC LIMIT 1");
            $stmt->execute();
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $current = null;
        }
    }

    session_start();
    $is_logged_in = isset($_SESSION['user_id']);
    $username = $_SESSION['username'] ?? '';

    require_once __DIR__ . '/../views/dashboard.php';
}

function get_historical_json($db) {
    header('Content-Type: application/json');
    $stmt = $db->prepare("SELECT fetched_at, temperature FROM weather_data WHERE location_id = 1 ORDER BY fetched_at DESC LIMIT 24");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(array_reverse($data));
}

function handle_login($db) {
    session_start();
    if (isset($_SESSION['user_id'])) {
        header('Location: /umbrales');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $stmt = $db->prepare("SELECT id, username FROM users WHERE username = ? AND password = ?");
        $stmt->execute([$username, $password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header('Location: /umbrales');
            exit;
        } else {
            $error = "Credenciales incorrectas";
        }
    }
    require_once __DIR__ . '/../views/login.php';
}

function handle_logout($db) {
    session_start();
    session_destroy();
    header('Location: /login');
    exit;
}

function show_umbrales($db) {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login');
        exit;
    }
    $stmt = $db->prepare("SELECT ac.*, l.city FROM alert_config ac JOIN locations l ON ac.location_id = l.id");
    $stmt->execute();
    $umbrales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../views/umbrales/index.php';
}

function create_umbral($db) {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $location_id = $_POST['location_id'] ?? 1;
        $tipo = $_POST['tipo'];
        $operador = $_POST['operador'];
        $valor = $_POST['valor'];
        $activo = isset($_POST['activo']) ? 1 : 0;
        $stmt = $db->prepare("INSERT INTO alert_config (location_id, tipo, operador, valor, activo) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$location_id, $tipo, $operador, $valor, $activo]);
        header('Location: /umbrales');
        exit;
    }
    $stmt = $db->query("SELECT id, city FROM locations");
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../views/umbrales/form.php';
}

function edit_umbral($db, $id) {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tipo = $_POST['tipo'];
        $operador = $_POST['operador'];
        $valor = $_POST['valor'];
        $activo = isset($_POST['activo']) ? 1 : 0;
        $stmt = $db->prepare("UPDATE alert_config SET tipo = ?, operador = ?, valor = ?, activo = ? WHERE id = ?");
        $stmt->execute([$tipo, $operador, $valor, $activo, $id]);
        header('Location: /umbrales');
        exit;
    }
    $stmt = $db->prepare("SELECT * FROM alert_config WHERE id = ?");
    $stmt->execute([$id]);
    $umbral = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmtLoc = $db->query("SELECT id, city FROM locations");
    $locations = $stmtLoc->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/../views/umbrales/form.php';
}

function delete_umbral($db, $id) {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login');
        exit;
    }
    $stmt = $db->prepare("DELETE FROM alert_config WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: /umbrales');
    exit;
}

function fetch_from_openweather($city, $apiKey) {
    $url = "https://api.openweathermap.org/data/2.5/weather?q={$city}&appid={$apiKey}&units=metric";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode == 200 && $response) {
        $data = json_decode($response, true);
        return [
            'temp' => $data['main']['temp'],
            'humidity' => $data['main']['humidity'],
            'pressure' => $data['main']['pressure'],
            'wind_speed' => $data['wind']['speed'],
            'wind_deg' => $data['wind']['deg'] ?? 0
        ];
    }
    return false;
}

function fetch_from_weatherapi($city, $apiKey) {
    $url = "https://api.weatherapi.com/v1/current.json?key={$apiKey}&q={$city}";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode == 200 && $response) {
        $data = json_decode($response, true);
        return [
            'temp' => $data['current']['temp_c'],
            'humidity' => $data['current']['humidity'],
            'pressure' => $data['current']['pressure_mb'],
            'wind_speed' => $data['current']['wind_kph'],
            'wind_deg' => $data['current']['wind_degree'] ?? 0
        ];
    }
    return false;
}

function fetch_weather_with_fallback($city, $apiKeyOpen, $apiKeyWeather) {
    $weather = fetch_from_openweather($city, $apiKeyOpen);
    if ($weather) return $weather;
    echo "OpenWeatherMap falló, intentando con WeatherAPI...\n";
    return fetch_from_weatherapi($city, $apiKeyWeather);
}

function save_weather_data($db, $weather, $locationId) {
    $stmt = $db->prepare("INSERT INTO weather_data (location_id, temperature, humidity, pressure, wind_speed, wind_deg, fetched_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$locationId, $weather['temp'], $weather['humidity'], $weather['pressure'], $weather['wind_speed'], $weather['wind_deg']]);
}

function get_alert_configs($db, $locationId) {
    $stmt = $db->prepare("SELECT * FROM alert_config WHERE location_id = ? AND activo = 1");
    $stmt->execute([$locationId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}