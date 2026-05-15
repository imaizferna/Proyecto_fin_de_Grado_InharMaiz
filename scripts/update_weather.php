<?php
$root = __DIR__ . '/..';
require_once $root . '/core/functions.php';
require_once $root . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$apiKeyOpenWeather = getenv('OPENWEATHER_API_KEY');
$apiKeyWeatherApi = getenv('WEATHERAPI_KEY');
if (!$apiKeyOpenWeather) die("Error: API key de OpenWeatherMap no definida\n");
if (!$apiKeyWeatherApi) die("Error: API key de WeatherAPI no definida\n");

$city = 'Pamplona';
$locationId = 1;
// Intentar conectar a la base de datos, pero no fallar si no está disponible
$db = null;
$db_available = false;
try {
    $db = get_db_connection();
    $db_available = true;
} catch (Exception $e) {
    echo "Warning: Error de conexión a MySQL: " . $e->getMessage() . "\n";
    $db = null;
    $db_available = false;
}

$weather = fetch_weather_with_fallback($city, $apiKeyOpenWeather, $apiKeyWeatherApi);
if (!$weather) die("No se obtuvieron datos de ninguna API.\n");
echo "Datos obtenidos.\n";

if ($db_available) {
    save_weather_data($db, $weather, $locationId);
    echo "Guardado en MySQL.\n";
} else {
    echo "No se guardó en MySQL (DB no disponible).\n";
}

$redis = new Redis();
$redis->connect('redis', 6379);
$redis->setex('current_weather', 600, json_encode($weather));
echo "Guardado en Redis.\n";

$redis->xAdd('weather_stream', '*', [
    'temp' => $weather['temp'],
    'humidity' => $weather['humidity'],
    'wind_speed' => $weather['wind_speed'],
    'timestamp' => date('Y-m-d H:i:s')
]);

$umbrales = get_alert_configs($db, $locationId);
echo "Umbrales encontrados: " . count($umbrales) . "\n";

foreach ($umbrales as $umbral) {
    $tipo = $umbral['tipo'];
    $operador = $umbral['operador'];
    $valor_umbral = $umbral['valor'];
    $valor_real = $weather[$tipo] ?? null;
    echo "Comprobando $tipo: real=$valor_real, umbral=$valor_umbral, operador=$operador\n";
    if ($valor_real === null) continue;

    $disparar = false;
    if ($operador == '>' && $valor_real > $valor_umbral) $disparar = true;
    if ($operador == '<' && $valor_real < $valor_umbral) $disparar = true;
    if ($operador == '>=' && $valor_real >= $valor_umbral) $disparar = true;
    if ($operador == '<=' && $valor_real <= $valor_umbral) $disparar = true;
    if ($operador == '=' && $valor_real == $valor_umbral) $disparar = true;

    if ($disparar) {
        echo "Alerta disparada!\n";
        $mensaje = "ALERTA en $city: $tipo = $valor_real supera el umbral $operador $valor_umbral";

        $stmt = $db->prepare("INSERT INTO alerts (location_id, tipo, valor_detectado, umbral, mensaje) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$locationId, $tipo, $valor_real, $valor_umbral, $mensaje]);
        $alertId = $db->lastInsertId();

        $telegramToken = getenv('TELEGRAM_BOT_TOKEN');
        $chatId = getenv('TELEGRAM_CHAT_ID');
        if ($telegramToken && $chatId) {
            $url = "https://api.telegram.org/bot{$telegramToken}/sendMessage";
            $data = ['chat_id' => $chatId, 'text' => $mensaje];
            $options = ['http' => ['header' => "Content-Type: application/json\r\n", 'method' => 'POST', 'content' => json_encode($data)]];
            $context = stream_context_create($options);
            $result = file_get_contents($url, false, $context);
            if ($result !== false) {
                $db->prepare("UPDATE alerts SET enviado_telegram = 1 WHERE id = ?")->execute([$alertId]);
                echo "Alerta enviada por Telegram.\n";
            } else {
                echo "Fallo al enviar Telegram.\n";
            }
        } else {
            echo "Faltan credenciales de Telegram.\n";
        }

        $smtpHost = getenv('SMTP_HOST');
        $smtpUser = getenv('SMTP_USER');
        $smtpPass = getenv('SMTP_PASS');
        $destEmail = getenv('ALERT_EMAIL');
        if ($smtpHost && $smtpUser && $smtpPass && $destEmail) {
            $mail = new PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            try {
                $mail->isSMTP();
                $mail->Host = $smtpHost;
                $mail->SMTPAuth = true;
                $mail->Username = $smtpUser;
                $mail->Password = $smtpPass;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = getenv('SMTP_PORT') ?: 587;
                $mail->setFrom($smtpUser, 'Panel Meteorológico');
                $mail->addAddress($destEmail);
                $mail->Subject = 'Alerta meteorológica';
                $mail->Body = $mensaje;
                if ($mail->send()) {
                    $db->prepare("UPDATE alerts SET enviado_email = 1 WHERE id = ?")->execute([$alertId]);
                    echo "Alerta enviada por email.\n";
                } else {
                    echo "Error email: {$mail->ErrorInfo}\n";
                }
            } catch (Exception $e) {
                echo "Excepción email: {$e->getMessage()}\n";
            }
        } else {
            echo "Faltan credenciales de SMTP.\n";
        }
    } else {
        echo "No se cumple la condición.\n";
    }
}
echo "Proceso completado.\n";