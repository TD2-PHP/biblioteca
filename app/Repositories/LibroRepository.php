<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../Models/Libro.php';

class LibroRepository {
    private $db;
    private $connection;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->connection = $this->db->getConnection();
    }

    /**
     * Obtener todos los libros
     */
    public function obtenerTodos() {
        try {
            $query = "SELECT * FROM libros ORDER BY id DESC";
            $result = $this->connection->query($query);
            
            $libros = [];
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $libros[] = new Libro(
                        $row['id'],
                        $row['titulo'],
                        $row['autor'],
                        $row['anio']
                    );
                }
            }
            
            return $libros;
        } catch (Exception $e) {
            throw new Exception("Error al obtener libros: " . $e->getMessage());
        }
    }

    /**
     * Obtener un libro por ID
     */
    public function obtenerPorId($id) {
        try {
            $query = "SELECT * FROM libros WHERE id = ?";
            $stmt = $this->connection->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Error en la preparación de la consulta");
            }
            
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                return new Libro(
                    $row['id'],
                    $row['titulo'],
                    $row['autor'],
                    $row['anio']
                );
            }
            
            return null;
        } catch (Exception $e) {
            throw new Exception("Error al obtener libro: " . $e->getMessage());
        }
    }

    /**
     * Guardar libro (crear o actualizar)
     */
    public function guardar(Libro $libro) {
        try {
            if ($libro->getId()) {
                return $this->actualizar($libro);
            } else {
                return $this->crear($libro);
            }
        } catch (Exception $e) {
            throw new Exception("Error al guardar libro: " . $e->getMessage());
        }
    }

    /**
     * Crear nuevo libro
     */
    private function crear(Libro $libro) {
        $query = "INSERT INTO libros (titulo, autor, anio) VALUES (?, ?, ?)";
        $stmt = $this->connection->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Error en la preparación de la consulta");
        }
        
        $titulo = $libro->getTitulo();
        $autor = $libro->getAutor();
        $anio = $libro->getAnio();
        
        $stmt->bind_param("ssi", $titulo, $autor, $anio);
        
        if ($stmt->execute()) {
            $libro->setId($this->connection->insert_id);
            return true;
        }
        
        return false;
    }

    /**
     * Actualizar libro existente
     */
    private function actualizar(Libro $libro) {
        $query = "UPDATE libros SET titulo = ?, autor = ?, anio = ? WHERE id = ?";
        $stmt = $this->connection->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Error en la preparación de la consulta");
        }
        
        $titulo = $libro->getTitulo();
        $autor = $libro->getAutor();
        $anio = $libro->getAnio();
        $id = $libro->getId();
        
        $stmt->bind_param("ssii", $titulo, $autor, $anio, $id);
        
        return $stmt->execute();
    }

    /**
     * Eliminar libro
     */
    public function eliminar($id) {
        try {
            $query = "DELETE FROM libros WHERE id = ?";
            $stmt = $this->connection->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Error en la preparación de la consulta");
            }
            
            $stmt->bind_param("i", $id);
            return $stmt->execute();
        } catch (Exception $e) {
            throw new Exception("Error al eliminar libro: " . $e->getMessage());
        }
    }

    /**
     * Contar total de libros
     */
    public function contar() {
        try {
            $query = "SELECT COUNT(*) as total FROM libros";
            $result = $this->connection->query($query);
            $row = $result->fetch_assoc();
            return $row['total'];
        } catch (Exception $e) {
            throw new Exception("Error al contar libros: " . $e->getMessage());
        }
    }

    /**
     * Buscar libros por título o autor
     */
    public function buscar($termino) {
        try {
            $query = "SELECT * FROM libros WHERE titulo LIKE ? OR autor LIKE ? ORDER BY id DESC";
            $stmt = $this->connection->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Error en la preparación de la consulta");
            }
            
            $termino = "%$termino%";
            $stmt->bind_param("ss", $termino, $termino);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $libros = [];
            while ($row = $result->fetch_assoc()) {
                $libros[] = new Libro(
                    $row['id'],
                    $row['titulo'],
                    $row['autor'],
                    $row['anio']
                );
            }
            
            return $libros;
        } catch (Exception $e) {
            throw new Exception("Error al buscar libros: " . $e->getMessage());
        }
    }
}
?>
