<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Meteorológico</title>
    <meta http-equiv="Content-Security-Policy" content="script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://unpkg.com;">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page page-shell">
    <?php
        if (!isset($is_logged_in)) {
            session_start();
            $is_logged_in = isset($_SESSION['user_id']);
            $username = $_SESSION['username'] ?? '';
        }
    ?>
    <div class="botonera">
        <?php if ($is_logged_in): ?>
            <span>Bienvenido, <?= htmlspecialchars($username) ?></span>
            <a href="/logout" class="btn btn-logout">Cerrar sesión</a>
        <?php else: ?>
            <a href="/login" class="btn btn-login">Iniciar sesión</a>
        <?php endif; ?>
        <a href="/umbrales" class="btn btn-umbrales">Gestionar umbrales</a>
    </div>

    <h1>Panel Meteorológico en Tiempo Real</h1>

    <?php if ($current && is_array($current)): ?>
        <?php
        $temperature = $current['temp'] ?? $current['temperature'] ?? '?';
        $humidity = $current['humidity'] ?? '?';
        $wind_speed = $current['wind_speed'] ?? '?';
        $pressure = $current['pressure'] ?? '?';
        $fetched_at = $current['fetched_at'] ?? date('Y-m-d H:i:s');
        ?>
        <div class="dashboard-grid">
            <div class="card">
                <h3>Temperatura</h3>
                <p class="stat-value"><?= htmlspecialchars($temperature) ?> °C</p>
            </div>
            <div class="card">
                <h3>Humedad</h3>
                <p class="stat-value"><?= htmlspecialchars($humidity) ?> %</p>
            </div>
            <div class="card">
                <h3>Viento</h3>
                <p class="stat-value"><?= htmlspecialchars($wind_speed) ?> km/h</p>
            </div>
            <div class="card">
                <h3>Presión</h3>
                <p class="stat-value"><?= htmlspecialchars($pressure) ?> hPa</p>
            </div>
            <div class="card">
                <h3>Temp. media (últ. 3 horas)</h3>
                <p class="stat-value" id="avgTemp">Cargando...</p>
            </div>
            <script>
            function fetchAvgTemp() {
                fetch('/avg_temp.php')
                    .then(r => r.json())
                    .then(data => {
                        if (data.avg !== null) {
                            document.getElementById('avgTemp').innerText = data.avg.toFixed(2) + ' °C';
                        } else {
                            document.getElementById('avgTemp').innerText = 'No disponible';
                        }
                    })
                    .catch(err => console.error('Error:', err));
            }
            fetchAvgTemp();
            setInterval(fetchAvgTemp, 60000);
            </script>
        </div>

        <h2 class="section-title">Evolución de temperatura (últimas 24 horas)</h2>
        <div class="chart-wrapper">
            <canvas id="tempChart" class="chart-box"></canvas>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
        async function loadHistoricalChart() {
            const endpoint = '/api/historical';
            let response;
            try {
                response = await fetch(endpoint);
            } catch (error) {
                console.warn('Fallo en /api/historical, intentando /historical.php:', error);
                try {
                    response = await fetch('/historical.php');
                } catch (fallbackError) {
                    console.error('Fallo en el fallback de histórico:', fallbackError);
                    return;
                }
            }
            if (!response.ok) {
                console.error('HTTP error al cargar histórico:', response.status, response.statusText);
                return;
            }
            const data = await response.json();
            if (data.error) {
                console.error('Error de datos históricos:', data.error);
                return;
            }
            if (!Array.isArray(data) || data.length === 0) {
                console.warn('No hay datos históricos');
                document.getElementById('tempChart').insertAdjacentHTML('afterend', '<p style="text-align:center; color:#555;">No hay suficientes datos para mostrar la gráfica.</p>');
                return;
            }
            const labels = data.map(item => item.fetched_at);
            const temps = data.map(item => item.temperature);
            const ctx = document.getElementById('tempChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Temperatura (°C)',
                        data: temps,
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        tension: 0.1,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        x: {
                            ticks: { display: false },
                            title: { display: true, text: 'Tiempo (horas)' }
                        },
                        y: { title: { display: true, text: '°C' } }
                    }
                }
            });
        }
        loadHistoricalChart();
        </script>

        <h2 class="section-title">Ubicación: Pamplona</h2>
        <div id="map" class="map-box"></div>

        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            var lat = 42.8125;
            var lon = -1.6458;
            var map = L.map('map').setView([lat, lon], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            <?php $temp_actual = $current['temp'] ?? $current['temperature'] ?? '?'; ?>
            var temp = <?= json_encode($temp_actual) ?>;
            L.marker([lat, lon]).addTo(map)
                .bindPopup('Temperatura actual: ' + temp + ' °C')
                .openPopup();
        </script>

        <div class="actions-row">
            <a href="/reporte_csv.php" class="btn btn-success">Descargar CSV</a>
            <a href="/reporte_pdf.php" class="btn btn-danger">Descargar PDF</a>
        </div>

        <p class="footer-note">Última actualización: <?= htmlspecialchars($fetched_at) ?></p>
        <?php if ($from_cache ?? false): ?>
            <p class="cache-info">(Datos desde caché Redis)</p>
        <?php endif; ?>

    <?php else: ?>
        <p class="error">No hay datos disponibles. Verifica la conexión a la API o ejecuta el script manualmente.</p>
    <?php endif; ?>
</body>
</html>