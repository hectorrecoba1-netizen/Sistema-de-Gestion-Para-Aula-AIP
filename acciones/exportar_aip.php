<?php
// ===================================================================
// ARCHIVO: exportar_aip.php (Manejador de Exportación a CSV)
// ===================================================================

session_start();
// Solo el administrador debe tener acceso a este script
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    die("Acceso no autorizado.");
}

include("../config/conexion.php");

// 1. Obtener filtros de la URL
$docente_id = $_GET['docente_id'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';

// 2. Construcción de la consulta (similar a reportes_aip.php)
$sql_reporte = "SELECT 
                    a.fecha AS Fecha, 
                    p.nombre_completo AS Docente, 
                    p.area_academica AS Area_Docente, 
                    a.grado AS Grado,
                    a.seccion AS Seccion,
                    a.area AS Area_Curricular,
                    a.recurso_tic AS Recurso_TIC,
                    a.hora_ingreso AS Hora_Ingreso, 
                    a.hora_salida AS Hora_Salida, 
                    a.alumnos_ingresados AS Alumnos, 
                    a.actividad AS Actividad 
                FROM registro_aip a
                JOIN profesores p ON a.docente_id = p.id
                WHERE 1=1";

// 3. Aplicar filtros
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

if (!$resultado_reporte) {
    die("Error en la consulta: " . $conexion->error);
}

// 4. Generación del CSV

// Encabezados para forzar la descarga
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Reporte_AIP_' . date('Ymd_His') . '.csv"');

// Abrir el puntero de salida (archivo)
$output = fopen('php://output', 'w');

// Configurar para caracteres latinos (UTF-8)
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM para Excel

// Obtener los nombres de las columnas (encabezados del CSV)
$campos = array();
while ($fieldinfo = $resultado_reporte->fetch_field()) {
    $campos[] = $fieldinfo->name;
}

// Escribir los encabezados
fputcsv($output, $campos, ';');

// Escribir las filas de datos
while ($fila = $resultado_reporte->fetch_assoc()) {
    fputcsv($output, $fila, ';');
}

fclose($output);
exit;
?>
