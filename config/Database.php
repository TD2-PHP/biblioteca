<?php

class Database {
    private static $instance = null;
    private $connection;

    private $host = 'localhost';
    private $username = 'root';
    private $password = '';
    private $database = 'biblioteca';

    private function __construct() {
        try {
            $this->connection = new mysqli(
                $this->host, 
                $this->username, 
                $this->password, 
                $this->database
            );

            if ($this->connection->connect_error) {
                throw new Exception("Conexión fallida: " . $this->connection->connect_error);
            }

            $this->connection->set_charset("utf8");
        } catch (Exception $e) {
            throw new Exception("Error de conexión: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    // Prevenir clonación
    public function __clone() {
        throw new Exception("No se puede clonar una instancia singleton");
    }

    // Prevenir deserialización
    public function __wakeup() {
        throw new Exception("No se puede deserializar una instancia singleton");
    }
}
?>
