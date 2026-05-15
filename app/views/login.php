<!DOCTYPE html>
<html>
<head>
    <title>Login - Panel Meteorológico</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="auth-page">
    <form class="auth-card" method="post">
    <h2>Acceso al panel de umbrales</h2>
        <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
        <input type="text" name="username" placeholder="Usuario o email" required>
        <input type="password" name="password" placeholder="Contraseña" required>
        <button type="submit">Entrar</button>
    </form>
</body>
</html>