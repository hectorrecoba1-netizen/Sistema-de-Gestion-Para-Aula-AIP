<?php
// ===================================================================
// ARCHIVO: index.php 
// ===================================================================

session_start();

// 1. REDIRECCIONAR SI NO ESTÁ AUTENTICADO
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include("config/conexion.php");


// 2. LÓGICA DE ROLES Y PERMISOS
$user_role = $_SESSION['rol'] ?? 'guest';
$is_admin = ($user_role === 'admin');

$default_view = $is_admin ? 'dashboard' : 'listado_aip';
$current_tab = isset($_GET['view']) ? $_GET['view'] : $default_view;

$admin_views = ['dashboard', 'listado', 'registrar', 'usuarios', 'reportes', 'reportes_docentes'];
if (!$is_admin && in_array($current_tab, $admin_views)) {
    if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
        echo "<div class='alert alert-danger'>Acceso Denegado</div>";
        exit();
    }
    header("Location: dashboard.php?view=listado_aip");
    exit();
}

// 3. ASOCIACIÓN DEL ID DEL DOCENTE A LA SESIÓN
$docente_id_sesion = null;
if (!isset($_SESSION['docente_id']) || $_SESSION['docente_id'] === null) {
    $user_val = $conexion->real_escape_string($_SESSION['usuario']);
    
    $sql_docente_id = "SELECT id FROM profesores 
                       WHERE (correo_electronico = '$user_val' AND correo_electronico IS NOT NULL AND correo_electronico != '') 
                          OR dni = '$user_val' 
                          OR nombre_completo LIKE '%$user_val%' 
                       LIMIT 1";
                       
    $res_docente_id = $conexion->query($sql_docente_id);
    
    if ($res_docente_id && $res_docente_id->num_rows > 0) {
        $_SESSION['docente_id'] = $res_docente_id->fetch_assoc()['id'];
    } else {
        $_SESSION['docente_id'] = null; 
    }
}
$docente_id_sesion = $_SESSION['docente_id']; 


// ======================================================
// 4. OBTENER DATOS PRINCIPALES Y LISTADOS
// ======================================================

// Docentes
$sql_total = "SELECT COUNT(*) AS total FROM profesores";
$resultado_total = $conexion->query($sql_total);
$total_global_profesores = $resultado_total->fetch_assoc()['total'] ?? 0;

$sql_read = "SELECT * FROM profesores ORDER BY id DESC";
$resultado = $conexion->query($sql_read);
$total_mostrados = $resultado->num_rows ?? 0;

$sql_profesores_list = "SELECT id, nombre_completo, area_academica FROM profesores ORDER BY nombre_completo ASC";
$resultado_profesores_list = $conexion->query($sql_profesores_list);

// Listado AIP - Filtrar por profesor si no es admin
if ($is_admin) {
    // Admin ve todos los registros
    $sql_aip_list = "SELECT 
                        a.id, p.nombre_completo, a.grado, a.seccion, a.area, a.recurso_tic,
                        a.fecha, a.hora_ingreso, a.hora_salida, 
                        a.alumnos_ingresados, a.actividad 
                    FROM registro_aip a
                    JOIN profesores p ON a.docente_id = p.id
                    ORDER BY a.fecha DESC, a.id DESC, a.hora_ingreso DESC";
} else {
    // Profesor solo ve sus propios registros
    $docente_id_filtro = $docente_id_sesion ? (int)$docente_id_sesion : 0;
    
    $sql_aip_list = "SELECT 
                        a.id, p.nombre_completo, a.grado, a.seccion, a.area, a.recurso_tic,
                        a.fecha, a.hora_ingreso, a.hora_salida, 
                        a.alumnos_ingresados, a.actividad 
                    FROM registro_aip a
                    JOIN profesores p ON a.docente_id = p.id
                    WHERE a.docente_id = $docente_id_filtro
                    ORDER BY a.fecha DESC, a.id DESC, a.hora_ingreso DESC";
}
$resultado_aip = $conexion->query($sql_aip_list);


// ======================================================
// 5. LÓGICA PARA DASHBOARD (ADMIN) Y ALERTAS
// ======================================================
$datos_top_docentes = [];
$docentes_inactivos = []; 

if ($is_admin) {
    // A. Listado de Usuarios
    $sql_usuarios = "SELECT id, usuario, rol FROM usuarios ORDER BY id ASC";
    $resultado_usuarios = $conexion->query($sql_usuarios);
    
    // B. Métricas
    $sql_total_usuarios = "SELECT COUNT(*) AS total FROM usuarios";
    $resultado_total_usuarios = $conexion->query($sql_total_usuarios);
    $total_usuarios = $resultado_total_usuarios->fetch_assoc()['total'] ?? 0;

    $sql_aip_hoy = "SELECT COUNT(*) AS total FROM registro_aip WHERE fecha = CURDATE()";
    $resultado_aip_hoy = $conexion->query($sql_aip_hoy);
    $aip_hoy = $resultado_aip_hoy->fetch_assoc()['total'] ?? 0;

    // E. DATOS DE GRÁFICO: TOP 5 DOCENTES
    $sql_top_docentes = "
        SELECT 
            p.nombre_completo, 
            COUNT(a.id) AS total_actividades 
        FROM registro_aip a
        JOIN profesores p ON a.docente_id = p.id
        GROUP BY a.docente_id, p.nombre_completo
        ORDER BY total_actividades DESC
        LIMIT 5";
    $resultado_top_docentes = $conexion->query($sql_top_docentes);
    
    if ($resultado_top_docentes->num_rows > 0) {
        while ($fila = $resultado_top_docentes->fetch_assoc()) {
            $datos_top_docentes[] = ['docente' => $fila['nombre_completo'], 'conteo' => (int)$fila['total_actividades']];
        }
    }

    // F. Métrica: Docentes con Alerta de Inactividad
    $dias_alerta = 30; 
    $sql_inactivos = "
        SELECT 
            p.id, p.nombre_completo, p.area_academica,
            MAX(a.fecha) AS ultima_fecha_aip,
            DATEDIFF(CURDATE(), MAX(a.fecha)) AS dias_inactivo
        FROM profesores p
        LEFT JOIN registro_aip a ON p.id = a.docente_id
        GROUP BY p.id, p.nombre_completo, p.area_academica
        HAVING dias_inactivo IS NULL OR dias_inactivo >= $dias_alerta
        ORDER BY dias_inactivo DESC, p.nombre_completo ASC
    ";
    $resultado_inactivos = $conexion->query($sql_inactivos);
    if ($resultado_inactivos && $resultado_inactivos->num_rows > 0) {
        while ($fila = $resultado_inactivos->fetch_assoc()) {
            $docentes_inactivos[] = $fila;
        }
    }
}

// ======================================================
// 6. RESPUESTA AJAX
// ======================================================
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    require('view_controller.php');
    exit();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>I.E. José Leonardo Ortiz | Sistema de Gestión AIP</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/index-custom.css?v=<?php echo time(); ?>">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    
   
</head>
<body>



<div class="container-fluid main-container">
    
    <!-- Header Bar -->
    <div class="header-bar fade-in-up">
        <div class="row align-items-center">
            <div class="col-12 col-md-5 text-center text-md-start">
                <div class="greeting" id="greeting-text">¡Bienvenido!</div>
                <div class="date-info" id="current-date"></div>
            </div>
            <div class="col-12 col-md-3 text-center">
                <div class="live-clock" id="live-clock">00:00:00</div>
            </div>
            <div class="col-12 col-md-4 text-center text-md-end d-flex align-items-center justify-content-center justify-content-md-end gap-3">
                <div class="user-badge">
                    <i class="bi bi-person-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['usuario']); ?>
                    <span class="badge bg-light text-dark ms-1"><?php echo htmlspecialchars(ucfirst($user_role)); ?></span>
                </div>
                <a href="acciones/logout.php" class="btn btn-light btn-sm" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Cerrar sesión">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Sidebar -->
        <div class="col-12 col-md-3 fade-in-up delay-1 order-1">
            <div class="sidebar shadow-sm mb-4">
                <nav class="nav flex-column" id="sidebar-nav">
                    
                    <?php if ($is_admin): ?>
                        <div class="section-title">Panel Administrativo</div>
                        <a class="nav-link <?php echo ($current_tab == 'dashboard') ? 'active' : ''; ?>" 
                           href="?view=dashboard" data-view="dashboard">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                        <!-- Contenedor móvil para dashboard -->
                        <div class="mobile-content-container" id="mobile-content-dashboard" style="display: none;"></div>
                        
                        <div class="section-title">Módulo Docentes</div>
                        <a class="nav-link <?php echo ($current_tab == 'listado') ? 'active' : ''; ?>" 
                           href="?view=listado" data-view="listado">
                            <i class="bi bi-person-lines-fill"></i> Listado de Docentes
                        </a>
                        <!-- Contenedor móvil para listado -->
                        <div class="mobile-content-container" id="mobile-content-listado" style="display: none;"></div>
                        
                        <a class="nav-link <?php echo ($current_tab == 'registrar') ? 'active' : ''; ?>" 
                           href="?view=registrar" data-view="registrar">
                            <i class="bi bi-person-plus"></i> Registrar Docente
                        </a>
                        <!-- Contenedor móvil para registrar -->
                        <div class="mobile-content-container" id="mobile-content-registrar" style="display: none;"></div>
                        
                        <a class="nav-link <?php echo ($current_tab == 'reportes_docentes') ? 'active' : ''; ?>" 
                           href="?view=reportes_docentes" data-view="reportes_docentes">
                            <i class="bi bi-bar-chart-fill"></i> Reporte Individual
                        </a>
                        <!-- Contenedor móvil para reportes_docentes -->
                        <div class="mobile-content-container" id="mobile-content-reportes_docentes" style="display: none;"></div>
                    <?php endif; ?>
                    
                    <div class="section-title">Módulo AIP</div>
                    <a class="nav-link <?php echo ($current_tab == 'listado_aip') ? 'active' : ''; ?>" 
                       href="?view=listado_aip" data-view="listado_aip">
                        <i class="bi bi-table"></i> Listado de Actividades
                    </a>
                    <!-- Contenedor móvil para listado_aip -->
                    <div class="mobile-content-container" id="mobile-content-listado_aip" style="display: none;"></div>
                    
                    <a class="nav-link <?php echo ($current_tab == 'registrar_aip') ? 'active' : ''; ?>" 
                       href="?view=registrar_aip" data-view="registrar_aip">
                        <i class="bi bi-calendar-check"></i> Registrar Actividad
                    </a>
                    <!-- Contenedor móvil para registrar_aip -->
                    <div class="mobile-content-container" id="mobile-content-registrar_aip" style="display: none;"></div>
                    
                    <?php if ($is_admin): ?>
                        <div class="section-title">Administración</div>
                        <a class="nav-link <?php echo ($current_tab == 'usuarios') ? 'active' : ''; ?>" 
                           href="?view=usuarios" data-view="usuarios">
                            <i class="bi bi-people-fill"></i> Gestión de Usuarios
                        </a>
                        <!-- Contenedor móvil para usuarios -->
                        <div class="mobile-content-container" id="mobile-content-usuarios" style="display: none;"></div>
                    <?php endif; ?>
                </nav>
            </div>
        </div>
        
        <!-- Main Content - Solo visible en desktop -->
        <div class="col-12 col-md-9 fade-in-up delay-2 order-2 d-none d-md-block" id="main-content">
            <?php require('view_controller.php'); ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer fade-in-up delay-3">
        <div class="text-center">
            <strong><i class="bi bi-mortarboard-fill me-2"></i>I.E. José Leonardo Ortiz - Sistema de Gestión AIP</strong>
        </div>
    </footer>

</div>

<!-- Modal de Edición -->
<div class="modal fade" id="modalEdicion" tabindex="-1" aria-labelledby="modalEdicionLabel" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content"><div class="modal-header bg-gradient-warning text-dark">
        <h5 class="modal-title" id="modalEdicionLabel"><i class="bi bi-pencil-square"></i> Editar Registro</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div><div class="modal-body" id="contenidoModalEdicion"><div class="text-center">Cargando formulario...</div></div>
    </div></div>
</div>

<!-- Modal Ver Registro Completo -->
<div class="modal fade" id="modalVerRegistro" tabindex="-1" aria-labelledby="modalVerRegistroLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-gradient-info text-white">
        <h5 class="modal-title" id="modalVerRegistroLabel"><i class="bi bi-eye"></i> Detalles del Registro AIP</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="contenidoModalVerRegistro">
        <div class="text-center">
          <div class="spinner-border text-info" role="status">
            <span class="visually-hidden">Cargando...</span>
          </div>
          <p class="mt-2">Cargando detalles del registro...</p>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Crear Usuario -->
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-labelledby="modalCrearUsuarioLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-gradient-success text-white">
        <h5 class="modal-title" id="modalCrearUsuarioLabel">
          <i class="bi bi-person-plus-fill me-2"></i> Crear Nuevo Usuario
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <div class="alert alert-info mb-4">
          <i class="bi bi-info-circle-fill me-2"></i>
          <strong>Importante:</strong> Crea una cuenta para que el profesor pueda acceder al sistema y registrar sus actividades AIP.
        </div>
        
        <form action="acciones/guardar_usuario.php" method="POST" id="formCrearUsuario">
          <div class="row g-4">
            
            <!-- Nombre de Usuario -->
            <div class="col-md-12">
              <label for="usuario_nuevo" class="form-label fw-bold">
                <i class="bi bi-person-circle me-1"></i> Nombre de Usuario:
              </label>
              <input type="text" class="form-control form-control-lg rounded-3" 
                     name="usuario" id="usuario_nuevo" required
                     placeholder="Ej: Jenny Barrantes, Irma Roque">
              <small class="text-muted">Este será el nombre que usará para iniciar sesión</small>
            </div>
            
            <!-- Contraseña -->
            <div class="col-md-12">
              <label for="password_nuevo" class="form-label fw-bold">
                <i class="bi bi-key-fill me-1"></i> Contraseña:
              </label>
              <input type="password" class="form-control form-control-lg rounded-3" 
                     name="password" id="password_nuevo" required
                     placeholder="Ingrese la contraseña">
              <small class="text-muted">Contraseña para acceder al sistema</small>
            </div>
            
            <!-- Rol -->
            <div class="col-md-12">
              <label for="rol_nuevo" class="form-label fw-bold">
                <i class="bi bi-shield-check me-1"></i> Rol (Permisos):
              </label>
              <select class="form-select form-select-lg rounded-3" name="rol" id="rol_nuevo" required>
                <option value="profesor" selected>Profesor (Solo puede registrar actividades AIP)</option>
                <option value="admin">Admin (Acceso total al sistema)</option>
              </select>
              <small class="text-muted">
                <strong>Profesor:</strong> Solo puede ver y registrar sus actividades AIP<br>
                <strong>Admin:</strong> Puede gestionar profesores, usuarios y ver todos los reportes
              </small>
            </div>
            
          </div>
        </form>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary btn-lg" data-bs-dismiss="modal">
          <i class="bi bi-x-circle"></i> Cancelar
        </button>
        <button type="submit" form="formCrearUsuario" class="btn btn-success btn-lg">
          <i class="bi bi-check-circle-fill"></i> Crear Cuenta
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/2.0.7/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.0.7/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {
    
    const is_admin_js = <?php echo json_encode($is_admin); ?>;

    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // ==========================================
    // GREETING BASED ON TIME
    // ==========================================
    function getGreeting() {
        const hour = new Date().getHours();
        const user = '<?php echo htmlspecialchars($_SESSION['usuario']); ?>';
        if (hour < 12) return '¡Buenos días, ' + user + '!';
        if (hour < 18) return '¡Buenas tardes, ' + user + '!';
        return '¡Buenas noches, ' + user + '!';
    }
    $('#greeting-text').text(getGreeting());

    // ==========================================
    // CURRENT DATE FORMATTED
    // ==========================================
    function updateDate() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        let dateStr = now.toLocaleDateString('es-PE', options);
        dateStr = dateStr.charAt(0).toUpperCase() + dateStr.slice(1);
        $('#current-date').text(dateStr);
    }
    updateDate();

    // ==========================================
    // REAL-TIME CLOCK
    // ==========================================
    function updateClock() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        $('#live-clock').text(timeStr);
    }
    setInterval(updateClock, 1000);
    updateClock();

    // ==========================================
    // ACTUALIZAR ÁREA AUTOMÁTICAMENTE CUANDO ADMIN SELECCIONA PROFESOR
    // ==========================================
    $(document).on('change', '#docente_select', function() {
        const selectedOption = $(this).find('option:selected');
        const areaDocente = selectedOption.data('area');
        
        if (areaDocente) {
            // Actualizar el área curricular automáticamente
            $('#area_select').html(`
                <option value="${areaDocente}" selected>${areaDocente}</option>
            `);
        } else {
            $('#area_select').html(`
                <option value="">-- Se asignará automáticamente --</option>
            `);
        }
    });

    // ==========================================
    // CONFIRMACIÓN CON SWEETALERT PARA FORMULARIO AIP
    // ==========================================
    $(document).on('submit', '#formRegistroAIP', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: '¿Estás seguro?',
            text: '¿Deseas registrar esta actividad en el AIP?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#17a2b8',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, registrar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Si confirma, enviar el formulario
                this.submit();
            }
        });
    });

    // ==========================================
    // ANIMATED COUNTERS FOR WIDGETS
    // ==========================================
    function animateCounter(element, target) {
        let current = 0;
        const increment = target / 50;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            $(element).text(Math.floor(current));
        }, 20);
    }

    // Animate widgets on page load
    $('.widget-value[data-count]').each(function() {
        const target = parseInt($(this).data('count')) || 0;
        animateCounter(this, target);
    });

    // ==========================================
    // DATATABLES & CHARTS INSTANCES
    // ==========================================
    let chartInstances = [];

    function initDashboard() {
        // 1. Limpiar DataTables previos
        if ($.fn.DataTable.isDataTable('#tabla-profesores')) $('#tabla-profesores').DataTable().destroy();
        if ($.fn.DataTable.isDataTable('#tabla-aip')) $('#tabla-aip').DataTable().destroy();
        if ($.fn.DataTable.isDataTable('#tabla-reportes')) $('#tabla-reportes').DataTable().destroy();
        if ($.fn.DataTable.isDataTable('#tabla-incidencias')) $('#tabla-incidencias').DataTable().destroy();

        // 2. Limpiar Charts previos
        chartInstances.forEach(ch => ch.destroy());
        chartInstances = [];

        const espanol_i18n = { "url": "https://cdn.datatables.net/plug-ins/2.0.7/i18n/es-ES.json" };

        // 3. Inicializar DataTables si existen y tienen datos
        if ($('#tabla-profesores').length) {
            const filas = $('#tabla-profesores tbody tr').length;
            if (filas > 0 && !$('#tabla-profesores tbody').html().includes('No hay profesores')) {
                $('#tabla-profesores').DataTable({
                    "language": espanol_i18n, "pageLength": 10, "order": [[0, "desc"]]
                });
            }
        }

        // NO INICIALIZAR DataTable para tabla-aip si está vacía
        setTimeout(function() {
            if ($('#tabla-aip').length) {
                // Verificar múltiples condiciones para asegurar que hay datos reales
                const tbody = $('#tabla-aip tbody');
                const filas = tbody.find('tr').length;
                const tieneNoDataRow = tbody.find('tr.no-data-row').length > 0;
                const contieneTextoVacio = tbody.html().includes('Comienza registrando') || 
                                          tbody.html().includes('No hay registros') ||
                                          tbody.html().includes('primera actividad');
                
                // Solo inicializar si hay filas Y no es mensaje de vacío
                if (filas > 0 && !tieneNoDataRow && !contieneTextoVacio) {
                    try {
                        $('#tabla-aip').DataTable({
                            "language": espanol_i18n, 
                            "pageLength": 15, 
                            "ordering": false,
                            "info": true,
                            "paging": true,
                            "searching": true
                        });
                    } catch (e) {
                        console.log('DataTable no se pudo inicializar para tabla-aip:', e);
                    }
                } else {
                    // Asegurar que no se inicialice DataTable
                    if ($.fn.DataTable.isDataTable('#tabla-aip')) {
                        $('#tabla-aip').DataTable().destroy();
                    }
                }
            }
        }, 100);

        if ($('#tabla-reportes').length) {
            $('#tabla-reportes').DataTable({
                "language": espanol_i18n, "searching": true, "pageLength": 25, "order": [[0, "desc"]] 
            });
        }
        
        if ($('#tabla-incidencias').length) {
            $('#tabla-incidencias').DataTable({
                "language": espanol_i18n, "searching": true, "pageLength": 10, 
                "order": [[5, "asc"], [1, "desc"]]
            });
        }

        // 4. Inicializar Gráficos (Chart.js)
        if (is_admin_js) {
            let dataTopDocentes = [];
            
            if (window.dashboardData) {
                dataTopDocentes = window.dashboardData.topDocentes || [];
            }

            if (dataTopDocentes.length > 0 && document.getElementById('chartTopDocentes')) {
                const ctx2 = document.getElementById('chartTopDocentes');
                const colors = ['#667eea', '#764ba2', '#11998e', '#38ef7d', '#f093fb'];
                chartInstances.push(new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: dataTopDocentes.map(row => row.docente),
                        datasets: [{
                            label: 'Total Actividades',
                            data: dataTopDocentes.map(row => row.conteo),
                            backgroundColor: colors.slice(0, dataTopDocentes.length),
                            hoverOffset: 4
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { position: 'right' }, title: { display: false } } }
                }));
            }
        }

        // 5. Animate counters for dynamically loaded widgets
        $('.widget-value[data-count]').each(function() {
            const target = parseInt($(this).data('count')) || 0;
            animateCounter(this, target);
        });

        // 6. Re-vincular eventos dinámicos
        bindDynamicEvents();

        // 7. Re-initialize tooltips for dynamic content
        var newTooltips = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        newTooltips.map(function (el) {
            return new bootstrap.Tooltip(el);
        });
    }

    function bindDynamicEvents() {
        $('.btn-cargar-modal, .btn-cargar-modal-aip, .btn-cargar-modal-user').off('click');

        $('.btn-cargar-modal').on('click', function(e) { 
            e.preventDefault(); 
            if (is_admin_js) { loadModal($(this).data('id'), 'docente'); } 
            else { Swal.fire('Acceso Denegado', 'Solo el administrador puede editar datos de profesores.', 'error'); } 
        });
        $('.btn-cargar-modal-aip').on('click', function(e) { 
            e.preventDefault(); 
            if (is_admin_js) { loadModal($(this).data('id'), 'aip'); } 
            else { Swal.fire('Acceso Denegado', 'Solo el administrador puede editar registros AIP.', 'error'); } 
        });
        $('.btn-cargar-modal-user').on('click', function(e) { 
            e.preventDefault(); 
            if (is_admin_js) { loadModal($(this).data('id'), 'user'); } 
            else { Swal.fire('Acceso Denegado', 'Solo el administrador puede gestionar usuarios.', 'error'); } 
        });

        // Botón Ver Registro - Para todos los usuarios
        $('.btn-ver-registro').on('click', function(e) { 
            e.preventDefault(); 
            loadModalVer($(this).data('id')); 
        });
    }

    function loadModal(id, type) {
        let url; let title;
        if (type === 'docente') { url = 'modales/modal_editar.php'; title = 'Editar Datos del Profesor'; } 
        else if (type === 'aip') { url = 'modales/modal_editar_aip.php'; title = 'Editar Registro de Actividad AIP'; } 
        else if (type === 'user') { url = 'modales/modal_editar_usuario.php'; title = 'Editar Permisos y Contraseña de Usuario'; } 
        else { return; }

        $('#modalEdicionLabel').text(title); 
        $.ajax({
            url: url, type: 'GET', data: { id: id },
            success: function(data) {
                $('#contenidoModalEdicion').html(data);
                $('#modalEdicion').modal('show');
            },
            error: function() {
                Swal.fire('Error', 'No se pudo cargar el formulario de edición.', 'error');
            }
        });
    }

    function loadModalVer(id) {
        $('#modalVerRegistroLabel').html('<i class="bi bi-eye"></i> Detalles del Registro AIP');
        $('#contenidoModalVerRegistro').html(`
            <div class="text-center">
                <div class="spinner-border text-info" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p class="mt-2">Cargando detalles del registro...</p>
            </div>
        `);
        
        $.ajax({
            url: 'modales/modal_ver_registro.php', 
            type: 'GET', 
            data: { id: id },
            success: function(data) {
                $('#contenidoModalVerRegistro').html(data);
                $('#modalVerRegistro').modal('show');
            },
            error: function() {
                Swal.fire('Error', 'No se pudieron cargar los detalles del registro.', 'error');
            }
        });
    }

    // SweetAlert para eliminar (Delegación de eventos)
    function configurarSweetAlert(selector, texto, url) {
        $(document).off('click', selector).on('click', selector, function(e) {
            e.preventDefault(); 
            if (!is_admin_js) {
                Swal.fire('Acceso Denegado', 'Solo el administrador puede eliminar registros.', 'error');
                return;
            }
            const urlEliminar = $(this).attr('href');
            Swal.fire({
                title: '¿Estás seguro?', text: texto, icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = urlEliminar; 
                }
            })
        });
    }

    configurarSweetAlert('.btn-eliminar', "¡No podrás revertir la eliminación del Docente!", 'acciones/eliminar.php');
    configurarSweetAlert('.btn-eliminar-aip', "¡No podrás revertir la eliminación del Registro AIP!", 'acciones/eliminar_aip.php');
    configurarSweetAlert('.btn-eliminar-user', "¡No podrás revertir la eliminación de este Usuario!", 'acciones/eliminar_usuario.php'); 

    // ==========================================
    // FUNCIÓN PARA CARGAR CONTENIDO DE VISTA
    // ==========================================
    function loadViewContent(viewName) {
        const isMobile = window.innerWidth <= 768;
        
        if (isMobile) {
            // COMPORTAMIENTO MÓVIL
            $('.mobile-content-container').hide();
            const mobileContainer = $(`#mobile-content-${viewName}`);
            mobileContainer.html('<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary" role="status"></div><p class="text-muted mt-2 mb-0 small">Cargando...</p></div>').show();
            
            $.ajax({
                url: 'index.php',
                type: 'GET',
                data: { view: viewName, ajax: '1' },
                success: function(response) {
                    mobileContainer.hide().html(response).slideDown(300);
                    initDashboard();
                    setTimeout(optimizeMobileTables, 400);
                },
                error: function() {
                    mobileContainer.html('<div class="alert alert-danger alert-sm">Error al cargar. Intente nuevamente.</div>');
                }
            });
        } else {
            // COMPORTAMIENTO DESKTOP
            $('#main-content').html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div><p class="text-center text-muted mt-2">Cargando contenido...</p></div>');

            $.ajax({
                url: 'index.php',
                type: 'GET',
                data: { view: viewName, ajax: '1' },
                success: function(response) {
                    $('#main-content').hide().html(response).fadeIn(300);
                    initDashboard();
                },
                error: function() {
                    $('#main-content').html('<div class="alert alert-danger">Error al cargar. Intente nuevamente.</div>');
                }
            });
        }
    }

    $('#sidebar-nav .nav-link').on('click', function(e) {
        e.preventDefault();
        const viewName = $(this).data('view');
        if (!viewName) return;

        // Actualizar URL sin recargar la página
        window.history.pushState({ view: viewName }, '', '?view=' + viewName);

        // Cargar contenido con AJAX
        loadViewContent(viewName);

        // Actualizar link activo en el sidebar
        $('#sidebar-nav .nav-link').removeClass('active');
        $(this).addClass('active');
    });

    // Manejar el botón atrás/adelante del navegador
    window.onpopstate = function(event) {
        if (event.state && event.state.view) {
            loadViewContent(event.state.view);
            $('#sidebar-nav .nav-link').removeClass('active');
            $(`#sidebar-nav .nav-link[data-view="${event.state.view}"]`).addClass('active');
        }
    };
    
    // ==========================================
    // MANEJO DE REDIMENSIONAMIENTO DE VENTANA
    // ==========================================
    $(window).on('resize', function() {
        const isMobile = window.innerWidth <= 768;
        const currentView = '<?php echo $current_tab; ?>';
        
        if (isMobile) {
            // Cambió a móvil: mover contenido al contenedor móvil
            if ($('#main-content').is(':visible')) {
                const content = $('#main-content').html();
                $('#main-content').addClass('d-none d-md-block');
                $('.mobile-content-container').hide();
                $(`#mobile-content-${currentView}`).html(content).show();
            }
        } else {
            // Cambió a desktop: mover contenido al contenedor principal
            const activeContainer = $('.mobile-content-container:visible');
            if (activeContainer.length > 0) {
                const content = activeContainer.html();
                activeContainer.hide();
                $('#main-content').removeClass('d-none d-md-block').html(content);
            }
        }
    });

    // ==========================================
    // STATUS MESSAGES (TOASTS / ALERTS)
    // ==========================================
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    
    if (status) {
        let title = ''; let icon = 'success'; let message = '';
        switch (status) {
            case 'success_insert': title = '¡Guardado!'; message = 'Profesor registrado con éxito.'; break;
            case 'success_update': title = '¡Actualizado!'; message = 'Profesor actualizado con éxito.'; break;
            case 'success_delete': title = '¡Eliminado!'; message = 'Profesor eliminado con éxito.'; break;
            case 'success_insert_aip': title = '¡Registro Guardado!'; message = 'Actividad AIP registrada con éxito.'; break;
            case 'success_update_aip': title = '¡Actualizado!'; message = 'Registro AIP actualizado con éxito.'; break;
            case 'success_delete_aip': title = '¡Eliminado!'; message = 'Registro AIP eliminado con éxito.'; break;
            case 'success_insert_user': title = '¡Cuenta Creada!'; message = 'Nuevo usuario registrado con éxito.'; break;
            case 'success_update_user': title = '¡Actualizado!'; message = 'Datos del usuario actualizados.'; break;
            case 'success_delete_user': title = '¡Eliminado!'; message = 'Usuario eliminado con éxito.'; break;
            case 'error_db': title = '¡Error!'; message = 'Error en base de datos.'; icon = 'error'; break;
            case 'relogin_required': title = '¡Sesión Terminada!'; message = 'Inicia sesión de nuevo.'; icon = 'info'; break;
        }

        if (title) {
            Swal.fire({ title: title, text: message, icon: icon, confirmButtonText: 'Aceptar' })
            .then(() => {
                 const currentView = urlParams.get('view') || 'dashboard';
                 window.history.replaceState({ view: currentView }, '', '?view=' + currentView);
            });
        }
    }

    // INICIALIZACIÓN INICIAL
    initDashboard();
    
    // ==========================================
    // INICIALIZACIÓN MÓVIL
    // ==========================================
    // Asegurar que la opción correcta esté seleccionada al cargar
    const currentView = '<?php echo $current_tab; ?>';
    $('#sidebar-nav .nav-link').removeClass('active');
    $(`#sidebar-nav .nav-link[data-view="${currentView}"]`).addClass('active');
    
    // En móviles, mostrar el contenido inicial en el contenedor correspondiente
    if (window.innerWidth <= 768) {
        // Mostrar el contenido inicial en el contenedor móvil correspondiente
        const initialContent = $('#main-content').html();
        $(`#mobile-content-${currentView}`).html(initialContent).show();
        
        // Mejorar tablas móviles después de cargar
        setTimeout(function() {
            optimizeMobileTables();
        }, 500);
    }
    
    // Establecer el estado inicial en el historial
    if (!window.history.state) {
        window.history.replaceState({ view: currentView }, '', `?view=${currentView}`);
    }
    
    // ==========================================
    // OPTIMIZACIÓN DE TABLAS MÓVILES
    // ==========================================
    function optimizeMobileTables() {
        if (window.innerWidth <= 768) {
            $('.mobile-content-container').each(function() {
                const $container = $(this);
                
                // Aplicar estilos modernos
                $container.css({
                    'overflow-x': 'auto',
                    '-webkit-overflow-scrolling': 'touch',
                    'max-width': 'calc(100vw - 25px)',
                    'background': 'white',
                    'border-radius': '0 16px 16px 0',
                    'box-shadow': '0 4px 20px rgba(0,0,0,0.08)'
                });
                
                // Mejorar table-responsive
                $container.find('.table-responsive').css({
                    'overflow-x': 'auto',
                    '-webkit-overflow-scrolling': 'touch',
                    'border-radius': '12px',
                    'box-shadow': '0 2px 12px rgba(0,0,0,0.08)'
                });
                
                // Optimizar tabla
                $container.find('.table').css({
                    'min-width': '900px',
                    'font-size': '0.75rem'
                });
                
                // Agregar indicador de scroll sutil
                if (!$container.find('.scroll-indicator').length) {
                    $container.append(`
                        <div class="scroll-indicator text-center" style="
                            background-color: #f8f9fa;
                            color: #6c757d;
                            padding: 8px 12px;
                            border-radius: 6px;
                            margin-top: 10px;
                            font-weight: 500;
                            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                            border: 1px solid #e9ecef;
                        ">
                            <small style="font-size: 0.7rem; color: #6c757d;">
                                <i class="bi bi-arrow-left-right"></i> 
                                Desliza horizontalmente para ver todas las columnas 
                                <i class="bi bi-arrow-left-right"></i>
                            </small>
                        </div>
                    `);
                }
            });
        }
    }

    // ==========================================
    // OPTIMIZAR TÍTULOS SOLO PARA MÓVIL - NO TOCAR PC
    // ==========================================
    function optimizeMobileTitles() {
        // SOLO ejecutar en móvil y SOLO en contenedores móviles
        if (window.innerWidth <= 768) {
            $('.mobile-content-container:visible').each(function() {
                const $container = $(this);
                const $header = $container.find('.card-header h5');
                
                if ($header.length > 0) {
                    const originalText = $header.text();
                    let shortText = originalText;
                    
                    // Reemplazar títulos largos con versiones cortas SOLO EN MÓVIL
                    if (originalText.includes('Resumen Rápido y Estadísticas')) {
                        shortText = 'Dashboard';
                    } else if (originalText.includes('Formulario de Registro de Nuevo Profesor')) {
                        shortText = 'Registrar Docente';
                    } else if (originalText.includes('Módulo de Reporte Individual de Docentes')) {
                        shortText = 'Reporte Individual';
                    } else if (originalText.includes('Gestión de Cuentas de Usuarios')) {
                        shortText = 'Gestión de Usuarios';
                    } else if (originalText.includes('Historial de Uso del Aula AIP')) {
                        shortText = 'Listado de Actividades';
                    } else if (originalText.includes('Registrar Uso del Aula de Innovación Pedagógica')) {
                        shortText = 'Registrar Actividad';
                    }
                    
                    // Solo cambiar si es diferente y estamos en móvil
                    if (shortText !== originalText && window.innerWidth <= 768) {
                        $header.text(shortText);
                        $header.attr('title', originalText); // Mantener título completo en tooltip
                    }
                }
            });
        }
    }

    // SOLO ejecutar en contenedores móviles cuando se carga contenido AJAX
    $(document).ajaxComplete(function() {
        if (window.innerWidth <= 768) {
            setTimeout(optimizeMobileTitles, 100);
        }
    });
    
    // SOLO ejecutar al redimensionar ventana si es móvil
    $(window).on('resize', function() {
        if (window.innerWidth <= 768) {
            setTimeout(optimizeMobileTitles, 100);
        }
    });
    
    // SOLO ejecutar al cargar página si es móvil
    if (window.innerWidth <= 768) {
        setTimeout(optimizeMobileTitles, 500);
    }

});
</script>

</body>
</html>
