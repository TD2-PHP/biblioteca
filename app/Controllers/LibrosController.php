<?php

require_once __DIR__ . '/../Repositories/LibroRepository.php';

class LibrosController {
    private $libroRepository;

    public function __construct() {
        $this->libroRepository = new LibroRepository();
    }

    /**
     * Obtener todos los libros
     */
    public function obtenerTodos() {
        try {
            $libros = $this->libroRepository->obtenerTodos();
            return [
                'success' => true,
                'libros' => array_map(function($libro) {
                    return $libro->toArray();
                }, $libros)
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtener un libro por ID
     */
    public function obtenerPorId($id) {
        try {
            $libro = $this->libroRepository->obtenerPorId($id);
            
            if ($libro) {
                return [
                    'success' => true,
                    'libro' => $libro->toArray()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Libro no encontrado'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Guardar libro (crear o actualizar)
     */
    public function guardar($datos) {
        try {
            // Crear objeto Libro desde los datos
            $libro = Libro::fromArray($datos);
            
            // Validar datos
            $errores = $libro->validar();
            if (!empty($errores)) {
                return [
                    'success' => false,
                    'message' => implode(', ', $errores)
                ];
            }

            // Guardar en la base de datos
            $resultado = $this->libroRepository->guardar($libro);
            
            if ($resultado) {
                $accion = empty($datos['id']) ? 'creado' : 'actualizado';
                return [
                    'success' => true,
                    'message' => "Libro $accion exitosamente",
                    'libro' => $libro->toArray()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al guardar el libro en la base de datos'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Eliminar libro
     */
    public function eliminar($id) {
        try {
            if (empty($id)) {
                return [
                    'success' => false,
                    'message' => 'ID de libro requerido'
                ];
            }

            // Verificar que el libro existe
            $libro = $this->libroRepository->obtenerPorId($id);
            if (!$libro) {
                return [
                    'success' => false,
                    'message' => 'Libro no encontrado'
                ];
            }

            // Eliminar libro
            $resultado = $this->libroRepository->eliminar($id);
            
            if ($resultado) {
                return [
                    'success' => true,
                    'message' => 'Libro eliminado exitosamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al eliminar el libro'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Buscar libros
     */
    public function buscar($termino) {
        try {
            if (empty($termino)) {
                return $this->obtenerTodos();
            }

            $libros = $this->libroRepository->buscar($termino);
            return [
                'success' => true,
                'libros' => array_map(function($libro) {
                    return $libro->toArray();
                }, $libros)
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Obtener estadísticas
     */
    public function obtenerEstadisticas() {
        try {
            $total = $this->libroRepository->contar();
            return [
                'success' => true,
                'estadisticas' => [
                    'total_libros' => $total
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
?>
