<?php
class AlertConfigController {
    private $db;

    public function __construct() {
        session_start();
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
        require_once __DIR__ . '/../core/Database.php';
        $this->db = (new Database())->getConnection();
    }

    public function index() {
        $stmt = $this->db->prepare("
            SELECT ac.*, l.city 
            FROM alert_config ac 
            JOIN locations l ON ac.location_id = l.id 
            ORDER BY ac.id DESC
        ");
        $stmt->execute();
        $umbrales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once __DIR__ . '/../views/umbrales/index.php';
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $location_id = $_POST['location_id'];
            $tipo = $_POST['tipo'];
            $operador = $_POST['operador'];
            $valor = $_POST['valor'];
            $activo = isset($_POST['activo']) ? 1 : 0;

            $stmt = $this->db->prepare("
                INSERT INTO alert_config (location_id, tipo, operador, valor, activo) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$location_id, $tipo, $operador, $valor, $activo]);
            header('Location: /umbrales');
            exit;
        }

        $stmt = $this->db->query("SELECT id, city FROM locations ORDER BY city");
        $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        require_once __DIR__ . '/../views/umbrales/form.php';
    }

    public function edit() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: /umbrales');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tipo = $_POST['tipo'];
            $operador = $_POST['operador'];
            $valor = $_POST['valor'];
            $activo = isset($_POST['activo']) ? 1 : 0;

            $stmt = $this->db->prepare("
                UPDATE alert_config 
                SET tipo = ?, operador = ?, valor = ?, activo = ? 
                WHERE id = ?
            ");
            $stmt->execute([$tipo, $operador, $valor, $activo, $id]);
            header('Location: /umbrales');
            exit;
        }

        $stmt = $this->db->prepare("SELECT * FROM alert_config WHERE id = ?");
        $stmt->execute([$id]);
        $umbral = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$umbral) {
            header('Location: /umbrales');
            exit;
        }

        $stmtLoc = $this->db->query("SELECT id, city FROM locations ORDER BY city");
        $locations = $stmtLoc->fetchAll(PDO::FETCH_ASSOC);
        require_once __DIR__ . '/../views/umbrales/form.php';
    }

    public function delete() {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $this->db->prepare("DELETE FROM alert_config WHERE id = ?");
            $stmt->execute([$id]);
        }
        header('Location: /umbrales');
        exit;
    }
}