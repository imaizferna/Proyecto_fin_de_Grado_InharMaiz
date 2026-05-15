<?php
class WeatherController {
    public function index() {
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
        }

        if (!$current) {
            try {
                require_once __DIR__ . '/../core/Database.php';
                require_once __DIR__ . '/../models/WeatherModel.php';
                $db = (new Database())->getConnection();
                $model = new WeatherModel($db);
                $current = $model->getLastWeather(1);
            } catch (Exception $e) {
                $current = null;
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $is_logged_in = isset($_SESSION['user_id']) ? true : false;
        $username = isset($_SESSION['username']) ? $_SESSION['username'] : '';

        require_once __DIR__ . '/../views/dashboard.php';
    }

    public function historical() {
        try {
            require_once __DIR__ . '/../core/Database.php';
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("SELECT fetched_at, temperature FROM weather_data WHERE location_id = 1 ORDER BY fetched_at DESC LIMIT 7");
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            header('Content-Type: application/json');
            echo json_encode(array_reverse($data));
        } catch (Exception $e) {
            echo json_encode([]);
        }
    }
}