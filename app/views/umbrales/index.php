<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de umbrales</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="umbrales-page page-shell">
    <h1>Gestión de umbrales de alerta</h1>
    <div class="menu">
        <a href="/umbrales/crear" class="btn btn-success">Nuevo umbral</a>
        <a href="/dashboard" class="btn btn-secondary">Volver al panel</a>
        <a href="/logout" class="btn btn-secondary">Cerrar sesión</a>
    </div>

    <?php if (empty($umbrales)): ?>
        <p>No hay umbrales definidos. Crea uno nuevo.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>ID</th><th>Ciudad</th><th>Tipo</th><th>Operador</th><th>Valor</th><th>Activo</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php foreach ($umbrales as $u): ?>
                <tr class="<?= $u['activo'] ? '' : 'inactive' ?>">
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['city']) ?></td>
                    <td><?= $u['tipo'] ?></td>
                    <td><?= $u['operador'] ?></td>
                    <td><?= $u['valor'] ?></td>
                    <td><?= $u['activo'] ? 'Sí' : 'No' ?></td>
                    <td>
                        <a href="/umbrales/editar?id=<?= $u['id'] ?>" class="btn btn-warning">Editar</a>
                        <a href="/umbrales/eliminar?id=<?= $u['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar este umbral?')">Eliminar</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>