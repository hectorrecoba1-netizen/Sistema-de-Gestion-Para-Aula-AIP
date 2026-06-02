<?php
// ===================================================================
// ARCHIVO: exportar_listado_aip.php
// OBJETIVO: Exportar listado completo de actividades AIP a Excel (CSV mejorado y compatible)
// ===================================================================

include('../config/conexion.php');
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// 1. Verificar permisos y obtener datos según el rol
$user_role = $_SESSION['rol'] ?? '';
$is_admin = ($user_role === 'admin');

if ($is_admin) {
    // Admin ve todos los registros
    $sql_export = "SELECT 
                        a.id,
                        a.fecha,
                        p.nombre_completo as docente,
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
                    ORDER BY a.fecha DESC, a.hora_ingreso DESC";
} else {
    // Profesor solo ve sus propios registros
    $docente_id_sesion = $_SESSION['docente_id'] ?? 0;
    $sql_export = "SELECT 
                        a.id,
                        a.fecha,
                        p.nombre_completo as docente,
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
                    WHERE a.docente_id = $docente_id_sesion
                    ORDER BY a.fecha DESC, a.hora_ingreso DESC";
}

$resultado_export = $conexion->query($sql_export);

if (!$resultado_export) {
    die("Error en la consulta: " . $conexion->error);
}

// 2. Configurar headers para descarga de CSV
$fecha_actual = date('Y-m-d_H-i-s');
$nombre_archivo = "Reporte_AIP_Jose_Leonardo_Ortiz_" . $fecha_actual . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');

// 3. Crear el archivo CSV
$output = fopen('php://output', 'w');

// Agregar BOM para UTF-8 (para que Excel reconozca acentos)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// 4. Escribir encabezado institucional mejorado
fputcsv($output, ['INSTITUCIÓN EDUCATIVA JOSÉ LEONARDO ORTIZ'], ';');
fputcsv($output, ['REPORTE DE USO DEL AULA DE INNOVACIÓN PEDAGÓGICA (AIP)'], ';');
fputcsv($output, [''], ';'); // Línea vacía
fputcsv($output, ['Fecha de Generación: ' . date('d/m/Y H:i:s')], ';');
fputcsv($output, ['Total de Registros: ' . $resultado_export->num_rows], ';');
fputcsv($output, [''], ';'); // Línea vacía

// 5. Escribir encabezados de datos
$headers = [
    'ID',
    'Fecha',
    'Docente',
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

// 6. Escribir datos
if ($resultado_export->num_rows > 0) {
    while ($fila = $resultado_export->fetch_assoc()) {
        $row = [
            $fila['id'],
            date('d/m/Y', strtotime($fila['fecha'])),
            $fila['docente'],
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
    // Si no hay datos, agregar una fila indicándolo
    $row = ['Sin datos', 'No hay actividades registradas', '', '', '', '', '', '', '', '', ''];
    fputcsv($output, $row, ';');
}

// 7. Agregar pie de página
fputcsv($output, [''], ';'); // Línea vacía
fputcsv($output, ['Generado por: Sistema de Gestión AIP'], ';');
fputcsv($output, ['Institución: José Leonardo Ortiz'], ';');

// 8. Cerrar el archivo
fclose($output);
$conexion->close();
exit();
?>
