<?php
class WeatherModel {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    public function fetchFromApi($city, $apiKey) {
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

    public function fetchFromWeatherApi($city, $apiKey) {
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

    public function fetchWeatherWithFallback($city, $apiKeyOpenWeather, $apiKeyWeatherApi) {
        echo "Intentando con OpenWeatherMap...\n";
        $weather = $this->fetchFromApi($city, $apiKeyOpenWeather);
        if ($weather !== false) {
            echo "Datos obtenidos de OpenWeatherMap.\n";
            return $weather;
        }
        echo "OpenWeatherMap falló. Intentando con WeatherAPI...\n";
        $weather = $this->fetchFromWeatherApi($city, $apiKeyWeatherApi);
        if ($weather !== false) {
            echo "Datos obtenidos de WeatherAPI.\n";
            return $weather;
        }
        echo "Todas las fuentes fallaron.\n";
        return false;
    }

    public function saveWeather($locationId, $data) {
        $stmt = $this->db->prepare("INSERT INTO weather_data (location_id, temperature, humidity, pressure, wind_speed, wind_deg) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$locationId, $data['temp'], $data['humidity'], $data['pressure'], $data['wind_speed'], $data['wind_deg']]);
    }

    public function getLastWeather($locationId) {
        $stmt = $this->db->prepare("SELECT * FROM weather_data WHERE location_id = ? ORDER BY fetched_at DESC LIMIT 1");
        $stmt->execute([$locationId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getLocation($id) {
        $stmt = $this->db->prepare("SELECT * FROM locations WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}