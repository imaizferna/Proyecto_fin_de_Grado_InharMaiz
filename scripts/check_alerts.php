<?php
$root = __DIR__ . '/..'
require_once $root . '/app/vendor/autoload.php';
require_once $root . '/app/core/functions.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$db = get_db_connection();
$db->exec("CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alert_config_id INT NOT NULL,
    valor_detectado DECIMAL(10,2) NOT NULL,
    mensaje TEXT,
    enviado_email TINYINT(1) DEFAULT 0,
    enviado_telegram TINYINT(1) DEFAULT 0,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$current = get_last_weather($db, 1);
if (!$current) {
    echo "No hay datos meteorol�gicos recientes.\n";
    exit;
}

$alertConfigs = get_alert_configs($db, 1, true);

foreach ($alertConfigs as $config) {
    $tipo = $config['tipo'];
    $operador = $config['operador'];
    $umbral = $config['valor'];
    $valor = null;

    switch ($tipo) {
        case 'temp_max':
            $valor = $current['temperature'];
            break;
        case 'wind_max':
            $valor = $current['wind_speed'];
            break;
        case 'humidity':
            $valor = $current['humidity'];
            break;
        case 'pressure':
            $valor = $current['pressure'];
            break;
        default:
            continue 2;
    }

    if ($valor === null) {
        continue;
    }

    $match = false;
    switch ($operador) {
        case '>':
            $match = $valor > $umbral;
            break;
        case '<':
            $match = $valor < $umbral;
            break;
        case '>=':
            $match = $valor >= $umbral;
            break;
        case '<=':
            $match = $valor <= $umbral;
            break;
        case '=':
        case '==':
            $match = $valor == $umbral;
            break;
    }

    if (!$match) {
        continue;
    }

    $stmtCheck = $db->prepare("SELECT COUNT(*) FROM alerts WHERE alert_config_id = ? AND fecha > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmtCheck->execute([$config['id']]);
    $recent = (int)$stmtCheck->fetchColumn();

    if ($recent > 0) {
        echo "Alerta suprimida (ya enviada recientemente): $tipo = $valor\n";
        continue;
    }

    $mensaje = "Alerta meteorológica: $tipo ha superado el umbral $operador $umbral. Valor actual: $valor.";

    $stmtInsert = $db->prepare("INSERT INTO alerts (alert_config_id, valor_detectado, mensaje) VALUES (?, ?, ?)");
    $stmtInsert->execute([$config['id'], $valor, $mensaje]);
    $alertId = $db->lastInsertId();

    $emailSent = enviarCorreo($mensaje, $config);
    $telegramSent = enviarTelegram($mensaje);

    if ($emailSent) {
        $db->prepare("UPDATE alerts SET enviado_email = 1 WHERE id = ?")->execute([$alertId]);
    }
    if ($telegramSent) {
        $db->prepare("UPDATE alerts SET enviado_telegram = 1 WHERE id = ?")->execute([$alertId]);
    }

    echo "Alerta enviada: $mensaje\n";
}

function enviarCorreo($mensaje, $config) {
    $smtpHost = getenv('SMTP_HOST');
    $smtpPort = getenv('SMTP_PORT') ?: 587;
    $smtpUser = getenv('SMTP_USER');
    $smtpPass = getenv('SMTP_PASS');
    $destEmail = $config['email'] ?: getenv('ALERT_EMAIL');

    if (!$smtpHost || !$smtpUser || !$smtpPass || !$destEmail) {
        echo "Faltan credenciales de correo o destinatario.\n";
        return false;
    }

    try {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtpPort;
        $mail->setFrom($smtpUser, 'Alerta Meteorológica');
        $mail->addAddress($destEmail);
        $mail->Subject = 'Alerta meteorológica';
        $mail->Body = $mensaje;
        $mail->send();
        echo "Email enviado a $destEmail\n";
        return true;
    } catch (Exception $e) {
        echo "Error enviando email: {$mail->ErrorInfo}\n";
        return false;
    }
}

function enviarTelegram($mensaje) {
    $telegramToken = getenv('TELEGRAM_BOT_TOKEN');
    $chatId = getenv('TELEGRAM_CHAT_ID');

    if (!$telegramToken || !$chatId) {
        echo "Faltan credenciales de Telegram.\n";
        return false;
    }

    $url = "https://api.telegram.org/bot{$telegramToken}/sendMessage";
    $data = ['chat_id' => $chatId, 'text' => $mensaje];
    $options = [
        'http' => [
            'header' => "Content-Type: application/json\r\n",
            'method' => 'POST',
            'content' => json_encode($data),
            'timeout' => 10
        ]
    ];

    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    if ($result === false) {
        echo "No se pudo conectar con Telegram.\n";
        return false;
    }

    $response = json_decode($result, true);
    if (isset($response['ok']) && $response['ok'] === true) {
        echo "Telegram enviado.\n";
        return true;
    }

    $error = $response['description'] ?? 'Respuesta inesperada';
    echo "Error en Telegram: $error\n";
    return false;
}
