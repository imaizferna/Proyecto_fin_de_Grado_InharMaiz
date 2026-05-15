<?php
class Database {
    private $host = 'db';
    private $dbname = 'weather_db';
    private $user = 'weather_user';
    private $pass = 'weather_pass';

    public function getConnection() {
        try {
            $pdo = new PDO("mysql:host={$this->host};dbname={$this->dbname}", $this->user, $this->pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $pdo;
        } catch (PDOException $e) {
            throw new Exception("Error de conexión a MySQL: " . $e->getMessage());
        }
    }
}