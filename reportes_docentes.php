<?php
// ===================================================================
// ARCHIVO: reportes_docentes.php (Módulo de Reportes de Profesores)
// ===================================================================

if (!isset($is_admin) || !$is_admin) {
    echo "<div class='alert alert-danger'>Acceso denegado a esta sección.</div>";
    exit();
}

$docente_seleccionado = null;
$metricas = [
    'total_aip' => 0,
    'fecha_ultima_actividad' => 'N/A',
    'total_alumnos' => 0,
    'promedio_alumnos' => 0
];

// 1. Procesar Búsqueda de Docente
if (isset($_POST['search_docente']) && !empty($_POST['search_docente'])) {
    $search_term = $conexion->real_escape_string($_POST['search_docente']);
    
    // Buscar profesor por nombre, DNI o ID
    $sql_search = "SELECT id, nombre_completo, dni, area_academica 
                   FROM profesores 
                   WHERE nombre_completo LIKE '%$search_term%' 
                   OR dni = '$search_term' 
                   ORDER BY nombre_completo ASC LIMIT 1";
    
    $resultado_search = $conexion->query($sql_search);
    
    if ($resultado_search && $resultado_search->num_rows > 0) {
        $docente_seleccionado = $resultado_search->fetch_assoc();
        $docente_id = $docente_seleccionado['id'];

        // 2. Obtener Métricas Específicas del Docente
        
        // Métrica A: Total de actividades AIP
        $sql_total_aip = "SELECT COUNT(*) AS total FROM registro_aip WHERE docente_id = $docente_id";
        $res_total_aip = $conexion->query($sql_total_aip)->fetch_assoc();
        $metricas['total_aip'] = $res_total_aip['total'];

        // Métrica B: Fecha de la última actividad
        $sql_ultima_act = "SELECT MAX(fecha) AS ultima_fecha FROM registro_aip WHERE docente_id = $docente_id";
        $res_ultima_act = $conexion->query($sql_ultima_act)->fetch_assoc();
        if ($res_ultima_act['ultima_fecha']) {
            $metricas['fecha_ultima_actividad'] = date('d/m/Y', strtotime($res_ultima_act['ultima_fecha']));
        }

        // Métrica C: Total y Promedio de alumnos ingresados
        $sql_alumnos = "SELECT SUM(alumnos_ingresados) AS total_alumnos, AVG(alumnos_ingresados) AS promedio_alumnos 
                        FROM registro_aip 
                        WHERE docente_id = $docente_id";
        $res_alumnos = $conexion->query($sql_alumnos)->fetch_assoc();
        $metricas['total_alumnos'] = $res_alumnos['total_alumnos'] ?? 0;
        $metricas['promedio_alumnos'] = round($res_alumnos['promedio_alumnos'] ?? 0, 1);
        
        // Métrica D: Últimas 10 actividades registradas (para la tabla)
        $sql_ultimas_aip = "SELECT fecha, hora_ingreso, hora_salida, alumnos_ingresados, actividad 
                            FROM registro_aip 
                            WHERE docente_id = $docente_id 
                            ORDER BY fecha DESC, hora_ingreso DESC 
                            LIMIT 10";
        $resultado_ultimas_aip = $conexion->query($sql_ultimas_aip);

    } else {
        $docente_seleccionado = null;
        $search_error = "No se encontró un docente con ese nombre o DNI.";
    }
}
?>

<div class="card shadow border-dark mb-4 fade-in-up card-hover">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0"><i class="bi bi-person-circle"></i> Módulo de Reporte Individual de Docentes</h5>
    </div>
    <div class="card-body">
        
        <form method="POST" action="dashboard.php?view=reportes_docentes" class="row g-3 align-items-center">
            <div class="col-md-9">
                <label for="search_docente" class="form-label">Buscar Docente por Nombre o DNI:</label>
                <input type="text" class="form-control rounded-3" name="search_docente" id="search_docente" placeholder="Escriba Nombre, Apellido o DNI del docente..." required 
                       value="<?php echo htmlspecialchars($_POST['search_docente'] ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100 mt-4"><i class="bi bi-search"></i> Buscar Docente</button>
            </div>
        </form>
        
        <?php if (isset($search_error)): ?>
            <div class="alert alert-warning mt-3"><?php echo $search_error; ?></div>
        <?php endif; ?>

        <?php if ($docente_seleccionado): ?>
        
            <hr class="my-4">
            
            <h4 class="mb-3 text-info">Docente Encontrado: <?php echo htmlspecialchars($docente_seleccionado['nombre_completo']); ?></h4>

            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card bg-light p-3 border-info h-100 card-hover">
                        <small class="text-muted">Área Académica:</small>
                        <p class="fs-5 fw-bold mb-0 text-dark"><?php echo htmlspecialchars($docente_seleccionado['area_academica']); ?></p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-light p-3 border-info h-100 card-hover">
                        <small class="text-muted">Total de Usos AIP:</small>
                        <p class="fs-5 fw-bold mb-0 text-success"><?php echo $metricas['total_aip']; ?></p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-light p-3 border-info h-100 card-hover">
                        <small class="text-muted">Último Uso AIP Registrado:</small>
                        <p class="fs-5 fw-bold mb-0 text-primary"><?php echo $metricas['fecha_ultima_actividad']; ?></p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-light p-3 border-info h-100 card-hover">
                        <small class="text-muted">Promedio de Alumnos por Uso:</small>
                        <p class="fs-5 fw-bold mb-0 text-warning"><?php echo $metricas['promedio_alumnos']; ?></p>
                    </div>
                </div>
            </div>
            
            <h5 class="mt-4 mb-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-1"></i> Historial Reciente de Uso (Máx. 10)</span>
                <div>
                    <a href="acciones/exportar_reporte_individual.php?docente_id=<?php echo $docente_seleccionado['id']; ?>" 
                       class="btn btn-success btn-sm me-2">
                        <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
                    </a>
                    <a href="acciones/pdf_reporte_individual.php?docente_id=<?php echo $docente_seleccionado['id']; ?>" 
                       class="btn btn-danger btn-sm">
                        <i class="bi bi-file-earmark-pdf"></i> Exportar a PDF
                    </a>
                </div>
            </h5>
            <div class="table-responsive">
                <table class="table table-sm table-striped small table-modern">
                    <thead class="table-primary">
                        <tr>
                            <th>Fecha</th>
                            <th>Ingreso</th>
                            <th>Salida</th>
                            <th>Alumnos</th>
                            <th>Actividad Realizada</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($metricas['total_aip'] > 0): ?>
                            <?php while($fila_aip = $resultado_ultimas_aip->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($fila_aip['fecha']); ?></td>
                                <td><?php echo htmlspecialchars($fila_aip['hora_ingreso']); ?></td>
                                <td><?php echo htmlspecialchars($fila_aip['hora_salida']); ?></td>
                                <td><?php echo htmlspecialchars($fila_aip['alumnos_ingresados']); ?></td>
                                <td title="<?php echo htmlspecialchars($fila_aip['actividad']); ?>"><?php echo htmlspecialchars(substr($fila_aip['actividad'], 0, 70)); ?>...</td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center py-3">Este docente no tiene actividades AIP registradas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </div>
</div>
