<?php
// ===================================================================
// ARCHIVO: exportar_reporte_individual.php
// OBJETIVO: Exportar reporte individual de un docente específico a Excel
// ===================================================================

include('../config/conexion.php');
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// Verificar que sea admin
$user_role = $_SESSION['rol'] ?? '';
if ($user_role !== 'admin') {
    die("Acceso denegado. Solo administradores pueden exportar reportes individuales.");
}

// Verificar que se haya proporcionado el ID del docente
if (!isset($_GET['docente_id']) || !is_numeric($_GET['docente_id'])) {
    die("ID de docente no válido.");
}

$docente_id = (int)$_GET['docente_id'];

// 1. Obtener información del docente
$sql_docente = "SELECT id, nombre_completo, dni, area_academica, correo_electronico, telefono 
                FROM profesores 
                WHERE id = $docente_id";

$resultado_docente = $conexion->query($sql_docente);

if (!$resultado_docente || $resultado_docente->num_rows === 0) {
    die("Docente no encontrado.");
}

$docente = $resultado_docente->fetch_assoc();

// 2. Obtener todas las actividades del docente
$sql_actividades = "SELECT 
                        a.id,
                        a.fecha,
                        a.grado,
                        a.seccion,
                        a.area,
                        a.recurso_tic,
                        a.hora_ingreso,
                        a.hora_salida,
                        a.alumnos_ingresados,
                        a.actividad
                    FROM registro_aip a
                    WHERE a.docente_id = $docente_id
                    ORDER BY a.fecha DESC, a.hora_ingreso DESC";

$resultado_actividades = $conexion->query($sql_actividades);

if (!$resultado_actividades) {
    die("Error en la consulta: " . $conexion->error);
}

// 3. Calcular métricas del docente
$total_actividades = $resultado_actividades->num_rows;
$total_alumnos = 0;
$fecha_primera = null;
$fecha_ultima = null;

// Calcular estadísticas
if ($total_actividades > 0) {
    $sql_stats = "SELECT 
                    SUM(alumnos_ingresados) as total_alumnos,
                    AVG(alumnos_ingresados) as promedio_alumnos,
                    MIN(fecha) as fecha_primera,
                    MAX(fecha) as fecha_ultima
                  FROM registro_aip 
                  WHERE docente_id = $docente_id";
    
    $resultado_stats = $conexion->query($sql_stats);
    $stats = $resultado_stats->fetch_assoc();
    
    $total_alumnos = $stats['total_alumnos'] ?? 0;
    $promedio_alumnos = round($stats['promedio_alumnos'] ?? 0, 1);
    $fecha_primera = $stats['fecha_primera'];
    $fecha_ultima = $stats['fecha_ultima'];
}

// 4. Configurar headers para descarga de CSV
$fecha_actual = date('Y-m-d_H-i-s');
$nombre_archivo = "Reporte_Individual_" . str_replace(' ', '_', $docente['nombre_completo']) . "_" . $fecha_actual . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');

// 5. Crear el archivo CSV
$output = fopen('php://output', 'w');

// Agregar BOM para UTF-8 (para que Excel reconozca acentos)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// 6. Escribir encabezado institucional
fputcsv($output, ['INSTITUCIÓN EDUCATIVA JOSÉ LEONARDO ORTIZ'], ';');
fputcsv($output, ['REPORTE INDIVIDUAL DE DOCENTE - AULA AIP'], ';');
fputcsv($output, [''], ';'); // Línea vacía

// 7. Información del docente
fputcsv($output, ['=== INFORMACIÓN DEL DOCENTE ==='], ';');
fputcsv($output, ['Nombre Completo:', $docente['nombre_completo']], ';');
fputcsv($output, ['DNI:', $docente['dni']], ';');
fputcsv($output, ['Área Académica:', $docente['area_academica']], ';');
fputcsv($output, ['Correo Electrónico:', $docente['correo_electronico']], ';');
if ($docente['telefono']) {
    fputcsv($output, ['Teléfono:', $docente['telefono']], ';');
}
fputcsv($output, [''], ';'); 

// 8. Estadísticas resumidas
fputcsv($output, ['=== ESTADÍSTICAS GENERALES ==='], ';');
fputcsv($output, ['Total de Actividades AIP:', $total_actividades], ';');
fputcsv($output, ['Total de Alumnos Atendidos:', $total_alumnos], ';');
if ($total_actividades > 0) {
    fputcsv($output, ['Promedio de Alumnos por Actividad:', $promedio_alumnos], ';');
    fputcsv($output, ['Primera Actividad Registrada:', date('d/m/Y', strtotime($fecha_primera))], ';');
    fputcsv($output, ['Última Actividad Registrada:', date('d/m/Y', strtotime($fecha_ultima))], ';');
}
fputcsv($output, [''], ';'); 

// 9. Encabezados de actividades
fputcsv($output, ['=== DETALLE DE ACTIVIDADES AIP ==='], ';');
fputcsv($output, [''], ';'); 

$headers = [
    'ID',
    'Fecha',
    'Grado',
    'Sección',
    'Área Curricular',
    'Recursos TIC',
    'Hora Ingreso',
    'Hora Salida',
    'Cantidad Alumnos',
    'Descripción de Actividad'
];

fputcsv($output, $headers, ';');

// 10. Escribir datos de actividades
if ($total_actividades > 0) {
    while ($fila = $resultado_actividades->fetch_assoc()) {
        $row = [
            $fila['id'],
            date('d/m/Y', strtotime($fila['fecha'])),
            $fila['grado'],
            $fila['seccion'],
            $fila['area'],
            $fila['recurso_tic'],
            $fila['hora_ingreso'],
            $fila['hora_salida'],
            $fila['alumnos_ingresados'],
            $fila['actividad']
        ];
        
        fputcsv($output, $row, ';');
    }
} else {
    $row = ['Sin datos', 'Este docente no tiene actividades registradas', '', '', '', '', '', '', '', ''];
    fputcsv($output, $row, ';');
}

// 11. Agregar pie de página
fputcsv($output, [''], ';'); // Línea vacía
fputcsv($output, ['=== INFORMACIÓN DEL REPORTE ==='], ';');
fputcsv($output, ['Sistema:', 'Gestión AIP - José Leonardo Ortiz'], ';');
fputcsv($output, ['Tipo de Reporte:', 'Individual por Docente'], ';');
fputcsv($output, ['Docente:', $docente['nombre_completo']], ';');
fputcsv($output, ['Generado por:', $_SESSION['usuario']], ';');
fputcsv($output, ['Fecha:', date('d/m/Y H:i:s')], ';');
fputcsv($output, ['Total de Registros:', $total_actividades], ';');

// 12. Cerrar el archivo
fclose($output);
$conexion->close();
exit();
?>
