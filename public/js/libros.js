// ============================================
// GESTIÓN DE LIBROS CON AJAX
// ============================================

// Variables globales
let libroIdEliminar = null;
let buscarTimeout = null;

// Cuando la página se carga, ejecutamos esto
document.addEventListener('DOMContentLoaded', function() {
    console.log('Página cargada, iniciando aplicación...');
    cargarLibros();
    cargarEstadisticas();
    configurarBuscador();
});

// ============================================
// FUNCIONES PARA COMUNICARSE CON EL BACKEND
// ============================================

// Función para cargar todos los libros desde el backend
function cargarLibros() {
    console.log('Solicitando libros al backend...');
    mostrarLoading(true);
    
    // AJAX con fetch() - solicitud GET al backend
    fetch('api.php?action=obtener_libros')
        .then(response => {
            console.log('Respuesta recibida del backend');
            return response.json(); // Convertir respuesta a JSON
        })
        .then(data => {
            console.log('Datos de libros recibidos:', data);
            mostrarLibros(data); // Mostrar libros en la tabla
        })
        .catch(error => {
            console.error('Error al comunicarse con el backend:', error);
            mostrarToast('Error al cargar los libros', 'error');
        })
        .finally(() => {
            mostrarLoading(false);
        });
}

// Función para buscar libros
function buscarLibros(termino) {
    console.log('Buscando libros con término:', termino);
    
    // Construir URL con parámetros
    const url = termino ? 
        `api.php?action=buscar_libros&termino=${encodeURIComponent(termino)}` : 
        'api.php?action=obtener_libros';
    
    // AJAX para buscar
    fetch(url)
        .then(response => response.json())
        .then(data => {
            console.log('Resultados de búsqueda:', data);
            mostrarLibros(data);
        })
        .catch(error => {
            console.error('Error en búsqueda:', error);
            mostrarToast('Error al buscar libros', 'error');
        });
}

// Función para obtener un libro específico (para editar)
function obtenerLibro(id) {
    console.log('Obteniendo libro con ID:', id);
    mostrarLoading(true);
    
    // AJAX para obtener un libro por ID
    fetch(`api.php?action=obtener_libro&id=${id}`)
        .then(response => response.json())
        .then(data => {
            console.log('Libro obtenido:', data);
            if (data.success) {
                llenarFormularioEdicion(data.libro);
            } else {
                mostrarToast('Error al obtener los datos del libro', 'error');
            }
        })
        .catch(error => {
            console.error('Error al obtener libro:', error);
            mostrarToast('Error al obtener los datos del libro', 'error');
        })
        .finally(() => {
            mostrarLoading(false);
        });
}

// Función para guardar un libro (crear o actualizar)
function guardarLibro() {
    console.log('Intentando guardar libro...');
    
    // Validar formulario
    const form = document.getElementById('formLibro');
    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
    }

    // Mostrar que está guardando
    const btnGuardar = document.querySelector('#modalLibro .btn-primary');
    const spinner = document.getElementById('btnGuardarSpinner');
    const texto = document.getElementById('btnGuardarTexto');
    
    btnGuardar.disabled = true;
    spinner.style.display = 'inline-block';
    texto.innerHTML = '<i class="bi bi-arrow-repeat"></i> Guardando...';

    // Preparar datos del formulario
    const formData = new FormData(form);
    formData.append('action', 'guardar_libro');

    console.log('Enviando datos al backend...');

    // AJAX con POST para guardar
    fetch('api.php', {
        method: 'POST',
        body: formData // Enviar formulario al backend
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta del backend al guardar:', data);
        
        if (data.success) {
            // Éxito: cerrar modal y recargar datos
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalLibro'));
            modal.hide();
            cargarLibros(); // Recargar la lista
            cargarEstadisticas(); // Actualizar estadísticas
            
            const accion = formData.get('id') ? 'actualizado' : 'creado';
            mostrarToast(`Libro ${accion} exitosamente`, 'success');
        } else {
            // Error del backend
            mostrarToast(data.message || 'Error al guardar el libro', 'error');
        }
    })
    .catch(error => {
        console.error('Error al guardar:', error);
        mostrarToast('Error al guardar el libro', 'error');
    })
    .finally(() => {
        // Restaurar botón
        btnGuardar.disabled = false;
        spinner.style.display = 'none';
        texto.innerHTML = '<i class="bi bi-check-circle"></i> Guardar';
    });
}

// Función para eliminar un libro
function eliminarLibroConfirmado(id) {
    console.log('Eliminando libro con ID:', id);
    
    // Preparar datos para eliminar
    const formData = new FormData();
    formData.append('action', 'eliminar_libro');
    formData.append('id', id);

    // AJAX para eliminar
    fetch('api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta al eliminar:', data);
        
        if (data.success) {
            // Éxito: cerrar modal y recargar
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalEliminar'));
            modal.hide();
            cargarLibros(); // Recargar lista
            cargarEstadisticas(); // Actualizar estadísticas
            mostrarToast('Libro eliminado exitosamente', 'success');
        } else {
            mostrarToast(data.message || 'Error al eliminar el libro', 'error');
        }
    })
    .catch(error => {
        console.error('Error al eliminar:', error);
        mostrarToast('Error al eliminar el libro', 'error');
    })
    .finally(() => {
        libroIdEliminar = null;
    });
}

// Función para cargar estadísticas
function cargarEstadisticas() {
    console.log('Cargando estadísticas...');
    
    // AJAX para obtener estadísticas
    fetch('api.php?action=estadisticas')
        .then(response => response.json())
        .then(data => {
            console.log('Estadísticas recibidas:', data);
            if (data.success) {
                document.getElementById('totalLibros').textContent = data.estadisticas.total_libros;
            }
        })
        .catch(error => {
            console.error('Error al cargar estadísticas:', error);
        });
}

// ============================================
// FUNCIONES PARA MANEJAR LA INTERFAZ
// ============================================

// Mostrar libros en la tabla HTML
function mostrarLibros(data) {
    const tbody = document.getElementById('tablaLibros');
    const sinLibros = document.getElementById('sinLibros');
    
    if (data.success && data.libros && data.libros.length > 0) {
        // Hay libros: mostrar tabla
        tbody.innerHTML = '';
        sinLibros.style.display = 'none';
        
        data.libros.forEach(libro => {
            const fila = crearFilaLibro(libro);
            tbody.appendChild(fila);
        });
    } else {
        // No hay libros: mostrar mensaje
        tbody.innerHTML = '';
        sinLibros.style.display = 'block';
    }
}

// Crear una fila de la tabla para un libro
function crearFilaLibro(libro) {
    const fila = document.createElement('tr');
    fila.innerHTML = `
        <td class="fw-bold text-primary">${libro.id}</td>
        <td>${escapeHtml(libro.titulo)}</td>
        <td>${escapeHtml(libro.autor)}</td>
        <td><span class="badge bg-secondary">${libro.anio}</span></td>
        <td>
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="editarLibro(${libro.id})" title="Editar">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarLibro(${libro.id}, '${escapeHtml(libro.titulo)}')" title="Eliminar">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </td>
    `;
    return fila;
}

// ============================================
// FUNCIONES PARA LOS MODALES Y FORMULARIOS
// ============================================

// Abrir modal para agregar nuevo libro
function abrirModalNuevo() {
    console.log('Abriendo modal para nuevo libro');
    document.getElementById('modalLibroLabel').innerHTML = '<i class="bi bi-plus-circle"></i> Agregar Nuevo Libro';
    document.getElementById('formLibro').reset();
    document.getElementById('libroId').value = '';
    limpiarValidacion();
}

// Abrir modal para editar libro
function editarLibro(id) {
    console.log('Editando libro ID:', id);
    obtenerLibro(id); // Obtener datos del backend
}

// Llenar formulario con datos del libro a editar
function llenarFormularioEdicion(libro) {
    document.getElementById('modalLibroLabel').innerHTML = '<i class="bi bi-pencil"></i> Editar Libro';
    document.getElementById('libroId').value = libro.id;
    document.getElementById('titulo').value = libro.titulo;
    document.getElementById('autor').value = libro.autor;
    document.getElementById('anio').value = libro.anio;
    
    const modal = new bootstrap.Modal(document.getElementById('modalLibro'));
    modal.show();
    limpiarValidacion();
}

// Preparar modal para eliminar
function eliminarLibro(id, titulo) {
    console.log('Preparando eliminación de libro:', id, titulo);
    libroIdEliminar = id;
    document.getElementById('libroEliminar').textContent = titulo;
    const modal = new bootstrap.Modal(document.getElementById('modalEliminar'));
    modal.show();
}

// Confirmar eliminación
function confirmarEliminar() {
    if (!libroIdEliminar) return;
    eliminarLibroConfirmado(libroIdEliminar);
}

// ============================================
// FUNCIONES DE BÚSQUEDA
// ============================================

// Configurar buscador con retraso (debounce)
function configurarBuscador() {
    const buscarInput = document.getElementById('buscarInput');
    
    buscarInput.addEventListener('input', function() {
        clearTimeout(buscarTimeout);
        buscarTimeout = setTimeout(() => {
            buscarLibros(this.value);
        }, 300); // Esperar 300ms después de que el usuario pare de escribir
    });
}

// Limpiar búsqueda
function limpiarBusqueda() {
    document.getElementById('buscarInput').value = '';
    cargarLibros();
}

// ============================================
// FUNCIONES AUXILIARES
// ============================================

// Mostrar/ocultar indicador de carga
function mostrarLoading(mostrar) {
    const overlay = document.getElementById('loadingOverlay');
    overlay.style.display = mostrar ? 'flex' : 'none';
}

// Mostrar notificaciones
function mostrarToast(mensaje, tipo = 'info') {
    const toastElement = document.getElementById('toast');
    const toast = new bootstrap.Toast(toastElement);
    const toastIcon = document.getElementById('toastIcon');
    const toastTitle = document.getElementById('toastTitle');
    const toastMessage = document.getElementById('toastMessage');
    const toastHeader = document.querySelector('#toast .toast-header');

    // Configurar según el tipo
    switch (tipo) {
        case 'success':
            toastIcon.className = 'bi bi-check-circle-fill text-success me-2';
            toastTitle.textContent = 'Éxito';
            toastHeader.className = 'toast-header bg-success text-white';
            break;
        case 'error':
            toastIcon.className = 'bi bi-exclamation-triangle-fill text-danger me-2';
            toastTitle.textContent = 'Error';
            toastHeader.className = 'toast-header bg-danger text-white';
            break;
        default:
            toastIcon.className = 'bi bi-info-circle-fill text-info me-2';
            toastTitle.textContent = 'Información';
            toastHeader.className = 'toast-header bg-info text-white';
    }

    toastMessage.textContent = mensaje;
    toast.show();
}

// Limpiar validación del formulario
function limpiarValidacion() {
    const form = document.getElementById('formLibro');
    form.classList.remove('was-validated');
    
    const campos = form.querySelectorAll('.form-control');
    campos.forEach(campo => {
        campo.classList.remove('is-valid', 'is-invalid');
    });
}

// Escapar HTML para prevenir ataques XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ============================================
// EVENTOS ADICIONALES
// ============================================

// Limpiar validación cuando se cierra el modal
document.getElementById('modalLibro').addEventListener('hidden.bs.modal', function () {
    limpiarValidacion();
});

// Permitir guardar con Enter en el modal
document.getElementById('modalLibro').addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
        e.preventDefault();
        guardarLibro();
    }
});

console.log('Archivo libros.js cargado correctamente');
