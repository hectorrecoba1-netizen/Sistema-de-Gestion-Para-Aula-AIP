<?php
// ===================================================================
// ARCHIVO: reportes_aip.php (Módulo de Reportes y Filtros AIP)
// ===================================================================

if (!isset($is_admin) || !$is_admin) {
    echo "<div class='alert alert-danger'>Acceso denegado a esta sección.</div>";
    exit();
}

// Variables de filtro
$docente_id = $_GET['docente_id'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';

// Construcción de la consulta base
$sql_reporte = "SELECT 
                    a.fecha, 
                    p.nombre_completo, 
                    p.area_academica, 
                    a.grado,
                    a.seccion,
                    a.area,
                    a.recurso_tic,
                    a.hora_ingreso, 
                    a.hora_salida, 
                    a.alumnos_ingresados, 
                    a.actividad 
                FROM registro_aip a
                JOIN profesores p ON a.docente_id = p.id
                WHERE 1=1";

// Aplicar filtros
if (!empty($docente_id)) {
    $docente_id_clean = $conexion->real_escape_string($docente_id); 
    $sql_reporte .= " AND a.docente_id = '$docente_id_clean'";
}
if (!empty($fecha_inicio)) {
    $fecha_inicio_clean = $conexion->real_escape_string($fecha_inicio);
    $sql_reporte .= " AND a.fecha >= '$fecha_inicio_clean'";
}
if (!empty($fecha_fin)) {
    $fecha_fin_clean = $conexion->real_escape_string($fecha_fin);
    $sql_reporte .= " AND a.fecha <= '$fecha_fin_clean'";
}

$sql_reporte .= " ORDER BY a.fecha DESC, a.hora_ingreso DESC";

$resultado_reporte = $conexion->query($sql_reporte);
$total_resultados = $resultado_reporte->num_rows ?? 0;

?>

<div class="card shadow border-dark mb-4 fade-in-up card-hover">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0"><i class="bi bi-file-earmark-bar-graph"></i> Reportes y Filtro de Actividad AIP</h5>
    </div>
    <div class="card-body">
        
        <form method="GET" action="index.php" class="row g-3">
            <input type="hidden" name="view" value="reportes">
            
            <div class="col-md-4">
                <label for="docente_id" class="form-label">Filtrar por Docente:</label>
                <select class="form-select rounded-3" name="docente_id" id="docente_id">
                    <option value="">-- Todos los Docentes --</option>
                    <?php 
                    if ($resultado_profesores_list->num_rows > 0) {
                        while($profesor = $resultado_profesores_list->fetch_assoc()) {
                            $selected = ($profesor['id'] == $docente_id) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($profesor['id']) . "' $selected>" . htmlspecialchars($profesor['nombre_completo']) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="fecha_inicio" class="form-label">Desde la Fecha:</label>
                <input type="date" class="form-control rounded-3" name="fecha_inicio" id="fecha_inicio" value="<?php echo htmlspecialchars($fecha_inicio); ?>">
            </div>

            <div class="col-md-3">
                <label for="fecha_fin" class="form-label">Hasta la Fecha:</label>
                <input type="date" class="form-control rounded-3" name="fecha_fin" id="fecha_fin" value="<?php echo htmlspecialchars($fecha_fin); ?>">
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100 me-2"><i class="bi bi-search"></i> Buscar</button>
                <a href="?view=reportes" class="btn btn-secondary w-100"><i class="bi bi-x-circle"></i> Limpiar</a>
            </div>

        </form>
    </div>
</div>

<div class="card shadow border-info fade-in-up card-hover" style="animation-delay: 0.1s;">
    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Resultados del Reporte (<?php echo $total_resultados; ?> Actividades)</h5>
        
        <?php if ($total_resultados > 0): ?>
            <a href="acciones/exportar_aip.php?docente_id=<?php echo htmlspecialchars($docente_id); ?>&fecha_inicio=<?php echo htmlspecialchars($fecha_inicio); ?>&fecha_fin=<?php echo htmlspecialchars($fecha_fin); ?>" class="btn btn-success btn-sm fw-bold">
                <i class="bi bi-file-earmark-excel"></i> Exportar a CSV
            </a>
        <?php endif; ?>
    </div>
    
    <div class="card-body p-0">
        <div class="table-responsive p-3">
            <table class="table table-striped table-hover mb-0 small listado-aip-table table-modern" id="tabla-reportes">
                <thead class="table-dark">
                    <tr>
                        <th>Fecha</th>
                        <th>Docente</th>
                        <th>Área Docente</th>
                        <th>Grado/Sección</th>
                        <th>Área Curricular</th>
                        <th>Recurso TIC</th>
                        <th>Ingreso</th>
                        <th>Salida</th>
                        <th>Alumnos</th>
                        <th>Actividad Realizada</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($total_resultados > 0) {
                        $resultado_reporte->data_seek(0); 
                        while($fila_aip = $resultado_reporte->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($fila_aip['fecha']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['nombre_completo']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['area_academica']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['grado']) . " \"" . htmlspecialchars($fila_aip['seccion']) . "\"</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['area']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['recurso_tic']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['hora_ingreso']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['hora_salida']) . "</td>";
                            echo "<td>" . htmlspecialchars($fila_aip['alumnos_ingresados']) . "</td>";
                            echo "<td title='" . htmlspecialchars($fila_aip['actividad']) . "'>" . htmlspecialchars(substr($fila_aip['actividad'], 0, 80)) . "...</td>"; 
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='10' class='text-center py-4'>No se encontraron actividades con los filtros seleccionados.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>