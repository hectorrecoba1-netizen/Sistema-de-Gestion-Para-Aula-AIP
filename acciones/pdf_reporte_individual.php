<?php
// ===================================================================
// ARCHIVO: pdf_reporte_individual.php
// OBJETIVO: Generar PDF del reporte individual de un docente con formato institucional
// ===================================================================

include("../config/conexion.php");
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

// Verificar ID válido
if (!isset($_GET['docente_id']) || !is_numeric($_GET['docente_id'])) {
    die("ID de docente no válido.");
}

$docente_id = (int)$_GET['docente_id'];

// Obtener información completa del docente
$sql_docente = "SELECT id, nombre_completo, dni, area_academica, correo_electronico, telefono 
                FROM profesores 
                WHERE id = $docente_id";

$resultado_docente = $conexion->query($sql_docente);

if (!$resultado_docente || $resultado_docente->num_rows === 0) {
    die("Docente no encontrado.");
}

$docente = $resultado_docente->fetch_assoc();

// Obtener estadísticas del docente
$sql_stats = "SELECT 
                COUNT(*) as total_actividades,
                SUM(alumnos_ingresados) as total_alumnos,
                AVG(alumnos_ingresados) as promedio_alumnos,
                MIN(fecha) as fecha_primera,
                MAX(fecha) as fecha_ultima
              FROM registro_aip 
              WHERE docente_id = $docente_id";

$resultado_stats = $conexion->query($sql_stats);
$stats = $resultado_stats->fetch_assoc();

$total_actividades = $stats['total_actividades'] ?? 0;
$total_alumnos = $stats['total_alumnos'] ?? 0;
$promedio_alumnos = round($stats['promedio_alumnos'] ?? 0, 1);
$fecha_primera = $stats['fecha_primera'];
$fecha_ultima = $stats['fecha_ultima'];

// Función para limpiar texto y evitar problemas con tildes en PDF
function limpiarTexto($texto) {
    $texto = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ'], 
                        ['a', 'e', 'i', 'o', 'u', 'n', 'A', 'E', 'I', 'O', 'U', 'N'], $texto);
    return addslashes($texto);
}

// Verificar si existe el logo y convertirlo a base64 para PDF
$logo_data = '';
$logo_path = '';
if (file_exists('../assets/logo-colegio.png')) {
    $logo_path = '../assets/logo-colegio.png';
    $logo_content = file_get_contents($logo_path);
    $logo_data = base64_encode($logo_content);
} elseif (file_exists('../assets/logo-colegio.jpg')) {
    $logo_path = '../assets/logo-colegio.jpg';
    $logo_content = file_get_contents($logo_path);
    $logo_data = base64_encode($logo_content);
}

// Configurar headers para descarga directa de PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Reporte_Individual_' . str_replace(' ', '_', $docente['nombre_completo']) . '_' . date('Ymd_His') . '.pdf"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Generar PDF con estructura mejorada y logo
$pdf_content = "%PDF-1.4
1 0 obj
<<
/Type /Catalog
/Pages 2 0 R
>>
endobj

2 0 obj
<<
/Type /Pages
/Kids [3 0 R]
/Count 1
>>
endobj

3 0 obj
<<
/Type /Page
/Parent 2 0 R
/MediaBox [0 0 612 792]
/Contents 4 0 R
/Resources <<
/Font <<
/F1 5 0 R
/F2 6 0 R
/F3 7 0 R
>>
";

// Agregar imagen del logo si existe
if ($logo_data) {
    $pdf_content .= "/XObject <<
/Logo 8 0 R
>>
";
}

$pdf_content .= ">>
>>
endobj

4 0 obj
<<
/Length 3500
>>
stream
BT
";

// Agregar logo si existe
if ($logo_data) {
    $pdf_content .= "
q
60 0 0 60 50 710 cm
/Logo Do
Q
";
}

$pdf_content .= "
/F3 20 Tf
0.698 0.165 0.165 rg
130 750 Td
(INSTITUCION EDUCATIVA) Tj
0 -25 Td
(JOSE LEONARDO ORTIZ) Tj

0 0 0.502 rg
/F2 16 Tf
-80 -30 Td
(REPORTE INDIVIDUAL DE DOCENTE - AULA AIP) Tj

0 0 0 rg
/F1 12 Tf
0 -20 Td
(Aula de Innovacion Pedagogica) Tj

0 -50 Td
0.698 0.165 0.165 rg
/F2 14 Tf
(INFORMACION DEL DOCENTE) Tj

0 0 0 rg
/F1 11 Tf
0 -25 Td
(Nombre: " . limpiarTexto($docente['nombre_completo']) . ") Tj
0 -18 Td
(DNI: " . limpiarTexto($docente['dni']) . ") Tj
0 -18 Td
(Area Academica: " . limpiarTexto($docente['area_academica']) . ") Tj
0 -18 Td
(Correo: " . limpiarTexto($docente['correo_electronico']) . ") Tj

0 -35 Td
0 0 0.502 rg
/F2 14 Tf
(ESTADISTICAS GENERALES) Tj

0 0 0 rg
/F1 11 Tf
0 -25 Td
(Total de Actividades AIP: " . $total_actividades . ") Tj
250 0 Td
(Total de Alumnos Atendidos: " . $total_alumnos . ") Tj

-250 -18 Td
(Promedio de Alumnos por Actividad: " . $promedio_alumnos . ") Tj
";

if ($fecha_primera && $fecha_ultima) {
    $pdf_content .= "
0 -18 Td
(Primera Actividad: " . date('d/m/Y', strtotime($fecha_primera)) . ") Tj
250 0 Td
(Ultima Actividad: " . date('d/m/Y', strtotime($fecha_ultima)) . ") Tj
";
}

$pdf_content .= "
-250 -35 Td
0.698 0.165 0.165 rg
/F2 14 Tf
(RESUMEN DE ACTIVIDADES RECIENTES) Tj

0 0 0 rg
/F1 10 Tf
0 -25 Td
";

// Obtener las últimas 5 actividades para mostrar en el PDF
$sql_ultimas = "SELECT fecha, grado, seccion, area, recurso_tic, alumnos_ingresados, actividad
                FROM registro_aip 
                WHERE docente_id = $docente_id 
                ORDER BY fecha DESC, hora_ingreso DESC 
                LIMIT 5";

$resultado_ultimas = $conexion->query($sql_ultimas);

if ($resultado_ultimas && $resultado_ultimas->num_rows > 0) {
    $contador = 1;
    while ($actividad = $resultado_ultimas->fetch_assoc()) {
        $fecha_act = date('d/m/Y', strtotime($actividad['fecha']));
        $grado_seccion = $actividad['grado'] . ' \"' . $actividad['seccion'] . '\"';
        $descripcion = substr(limpiarTexto($actividad['actividad']), 0, 60);
        
        $pdf_content .= "
(" . $contador . ". " . $fecha_act . " - " . $grado_seccion . " - " . limpiarTexto($actividad['area']) . ") Tj
0 -12 Td
(   Recursos: " . limpiarTexto($actividad['recurso_tic']) . " | Alumnos: " . $actividad['alumnos_ingresados'] . ") Tj
0 -12 Td
(   Actividad: " . $descripcion . "...) Tj
0 -18 Td
";
        $contador++;
    }
} else {
    $pdf_content .= "(Este docente no tiene actividades registradas en el AIP) Tj";
}

$pdf_content .= "
0 -30 Td
0.5 0.5 0.5 rg
/F2 12 Tf
(INFORMACION DEL REPORTE) Tj

0 0 0 rg
/F1 10 Tf
0 -20 Td
(Tipo: Reporte Individual de Docente) Tj
0 -15 Td
(Generado: " . date('d/m/Y H:i') . ") Tj
200 0 Td
(Por: " . limpiarTexto($_SESSION['usuario']) . ") Tj

-200 -15 Td
(Total de Actividades: " . $total_actividades . ") Tj
200 0 Td
(Total de Alumnos: " . $total_alumnos . ") Tj

-200 -40 Td
/F1 9 Tf
0.3 0.3 0.3 rg
(Sistema de Gestion AIP - I.E. Jose Leonardo Ortiz) Tj
0 -12 Td
(Reporte oficial de uso individual del Aula de Innovacion Pedagogica) Tj

ET
endstream
endobj

5 0 obj
<<
/Type /Font
/Subtype /Type1
/BaseFont /Helvetica
>>
endobj

6 0 obj
<<
/Type /Font
/Subtype /Type1
/BaseFont /Helvetica-Bold
>>
endobj

7 0 obj
<<
/Type /Font
/Subtype /Type1
/BaseFont /Helvetica-BoldOblique
>>
endobj
";

// Agregar objeto de imagen del logo si existe
if ($logo_data) {
    $pdf_content .= "
8 0 obj
<<
/Type /XObject
/Subtype /Image
/Width 150
/Height 150
/ColorSpace /DeviceRGB
/BitsPerComponent 8
/Filter /DCTDecode
/Length " . strlen(base64_decode($logo_data)) . "
>>
stream
" . base64_decode($logo_data) . "
endstream
endobj

xref
0 9
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000300 00000 n 
0000003900 00000 n 
0000003970 00000 n 
0000004045 00000 n 
0000004125 00000 n 
trailer
<<
/Size 9
/Root 1 0 R
>>
startxref
" . (4300 + strlen(base64_decode($logo_data))) . "
%%EOF";
} else {
    $pdf_content .= "
xref
0 8
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000251 00000 n 
0000003800 00000 n 
0000003870 00000 n 
0000003945 00000 n 
trailer
<<
/Size 8
/Root 1 0 R
>>
startxref
4025
%%EOF";
}

// Enviar el PDF
echo $pdf_content;
exit();
?>
