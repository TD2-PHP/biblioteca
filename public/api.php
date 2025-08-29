<?php

// Configurar headers para JSON y CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir el controlador
require_once __DIR__ . '/../app/Controllers/LibrosController.php';

try {
    $controller = new LibrosController();
    $response = ['success' => false, 'message' => ''];

    // Obtener la acción de la petición
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'obtener_libros':
            $response = $controller->obtenerTodos();
            break;

        case 'obtener_libro':
            $id = $_GET['id'] ?? null;
            if (!$id) {
                $response['message'] = 'ID de libro requerido';
                break;
            }
            $response = $controller->obtenerPorId($id);
            break;

        case 'guardar_libro':
            $datos = [
                'id' => $_POST['id'] ?? null,
                'titulo' => trim($_POST['titulo'] ?? ''),
                'autor' => trim($_POST['autor'] ?? ''),
                'anio' => $_POST['anio'] ?? null
            ];

            // Convertir ID vacío a null para nuevos libros
            if (empty($datos['id'])) {
                $datos['id'] = null;
            } else {
                $datos['id'] = (int)$datos['id'];
            }

            // Convertir año a entero
            if (!empty($datos['anio'])) {
                $datos['anio'] = (int)$datos['anio'];
            }

            $response = $controller->guardar($datos);
            break;

        case 'eliminar_libro':
            $id = $_POST['id'] ?? null;
            if (!$id) {
                $response['message'] = 'ID de libro requerido';
                break;
            }
            $response = $controller->eliminar($id);
            break;

        case 'buscar_libros':
            $termino = $_GET['termino'] ?? $_POST['termino'] ?? '';
            $response = $controller->buscar($termino);
            break;

        case 'estadisticas':
            $response = $controller->obtenerEstadisticas();
            break;

        default:
            $response['message'] = 'Acción no válida';
            break;
    }

} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ];
    
    // Log del error
    error_log('Error en API: ' . $e->getMessage());
}

// Enviar respuesta JSON
echo json_encode($response);
?>
