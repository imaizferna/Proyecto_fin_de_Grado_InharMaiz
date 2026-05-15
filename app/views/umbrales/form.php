<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= isset($umbral) ? 'Editar umbral' : 'Nuevo umbral' ?></title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="form-page">
    <form class="form-card" method="post">
    <h1><?= isset($umbral) ? 'Editar umbral' : 'Nuevo umbral' ?></h1>
    <form method="post">
        <label>Ciudad</label>
        <select name="location_id" required>
            <?php foreach ($locations as $loc): ?>
                <option value="<?= $loc['id'] ?>" <?= (isset($umbral) && $umbral['location_id'] == $loc['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($loc['city']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Tipo de alerta</label>
        <select name="tipo" required>
            <option value="temp" <?= (isset($umbral) && $umbral['tipo'] == 'temp') ? 'selected' : '' ?>>Temperatura</option>
            <option value="humidity" <?= (isset($umbral) && $umbral['tipo'] == 'humidity') ? 'selected' : '' ?>>Humedad</option>
            <option value="wind_speed" <?= (isset($umbral) && $umbral['tipo'] == 'wind_speed') ? 'selected' : '' ?>>Velocidad del viento</option>
        </select>

        <label>Operador</label>
        <select name="operador" required>
            <?php foreach (['>', '<', '>=', '<=', '='] as $op): ?>
                <option value="<?= $op ?>" <?= (isset($umbral) && $umbral['operador'] == $op) ? 'selected' : '' ?>><?= $op ?></option>
            <?php endforeach; ?>
        </select>

        <label>Valor umbral</label>
        <input type="number" step="any" name="valor" value="<?= isset($umbral) ? htmlspecialchars($umbral['valor']) : '' ?>" required>

        <label>
            <input type="checkbox" name="activo" value="1" class="checkbox" <?= (isset($umbral) && $umbral['activo']) ? 'checked' : '' ?>>
            Activo
        </label>

        <div class="button-row">
            <button type="submit">Guardar</button>
            <a href="/umbrales" class="btn btn-secondary cancelar">Cancelar</a>
        </div>
    </form>
</body>
</html>