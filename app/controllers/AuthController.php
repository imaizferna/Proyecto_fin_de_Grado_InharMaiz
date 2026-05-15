<?php
class AuthController {
    public function login() {
        session_start();
        if (isset($_SESSION['user_id'])) {
            header('Location: /umbrales');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            require_once __DIR__ . '/../core/Database.php';
            $db = (new Database())->getConnection();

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

    public function logout() {
        session_start();
        session_destroy();
        header('Location: /login');
        exit;
    }
}