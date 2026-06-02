<?php
// ===================================================================
// ARCHIVO: pdf_directo_con_logo.php
// OBJETIVO: Generar PDF directo con logo
// ===================================================================

include("../config/conexion.php");
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// Verificar ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID de registro no válido.");
}

$id_registro = intval($_GET['id']);

// Obtener el registro AIP específico con datos del profesor
$sql_aip = "SELECT 
                a.*, 
                p.nombre_completo, 
                p.area_academica, 
                p.correo_electronico,
                p.telefono
            FROM registro_aip a
            JOIN profesores p ON a.docente_id = p.id
            WHERE a.id = $id_registro";

$resultado_aip = $conexion->query($sql_aip);

if (!$resultado_aip || $resultado_aip->num_rows === 0) {
    die("Registro no encontrado.");
}

$registro = $resultado_aip->fetch_assoc();

// Verificar permisos (profesor solo puede exportar sus propios registros)
$user_role = $_SESSION['rol'] ?? '';
if ($user_role === 'profesor') {
    $docente_id_sesion = $_SESSION['docente_id'] ?? null;
    if ($registro['docente_id'] != $docente_id_sesion) {
        die("No tienes permisos para exportar este registro.");
    }
}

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
header('Content-Disposition: attachment; filename="Registro_AIP_JLO_' . $registro['id'] . '_' . date('Ymd_His') . '.pdf"');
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
/Length 3000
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
(REGISTRO DE USO DEL AULA AIP) Tj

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
(Nombre: " . limpiarTexto($registro['nombre_completo']) . ") Tj
0 -18 Td
(Area Academica: " . limpiarTexto($registro['area_academica']) . ") Tj

0 -35 Td
0 0 0.502 rg
/F2 14 Tf
(DETALLES DE LA ACTIVIDAD) Tj

0 0 0 rg
/F1 11 Tf
0 -25 Td
(Fecha: " . date('d/m/Y', strtotime($registro['fecha'])) . ") Tj
250 0 Td
(Grado y Seccion: " . limpiarTexto($registro['grado'] . ' \"' . $registro['seccion'] . '\"') . ") Tj

-250 -18 Td
(Area Curricular: " . limpiarTexto($registro['area']) . ") Tj
250 0 Td
(Recursos TIC: " . limpiarTexto($registro['recurso_tic']) . ") Tj

-250 -18 Td
(Hora de Ingreso: " . $registro['hora_ingreso'] . ") Tj
250 0 Td
(Hora de Salida: " . $registro['hora_salida'] . ") Tj

-250 -18 Td
(Cantidad de Alumnos: " . $registro['alumnos_ingresados'] . " estudiantes) Tj

0 -35 Td
0.698 0.165 0.165 rg
/F2 14 Tf
(DESCRIPCION DE LA ACTIVIDAD) Tj

0 0 0 rg
/F1 11 Tf
0 -25 Td
";

// Agregar descripción de actividad (dividir en líneas para que quepa en una página)
$actividad_lines = explode("\n", wordwrap(limpiarTexto($registro['actividad']), 85, "\n", true));
$line_count = 0;
foreach ($actividad_lines as $line) {
    if (trim($line) && $line_count < 4) { // Limitar a 4 líneas para que quepa
        $pdf_content .= "(" . trim($line) . ") Tj 0 -15 Td ";
        $line_count++;
    }
}

$pdf_content .= "
0 -30 Td
0.5 0.5 0.5 rg
/F2 12 Tf
(INFORMACION DEL REGISTRO) Tj

0 0 0 rg
/F1 10 Tf
0 -20 Td
(ID: #" . $registro['id'] . ") Tj
150 0 Td
(Registro: " . date('d/m/Y H:i', strtotime($registro['fecha_registro'])) . ") Tj

-150 -15 Td
(Generado: " . date('d/m/Y H:i') . ") Tj
150 0 Td
(Por: " . limpiarTexto($_SESSION['usuario']) . ") Tj

-150 -40 Td
/F1 9 Tf
0.3 0.3 0.3 rg
(Sistema de Gestion AIP - I.E. Jose Leonardo Ortiz) Tj
0 -12 Td
(Documento oficial valido como registro de uso del Aula AIP) Tj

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
0000003400 00000 n 
0000003470 00000 n 
0000003545 00000 n 
0000003625 00000 n 
trailer
<<
/Size 9
/Root 1 0 R
>>
startxref
" . (3800 + strlen(base64_decode($logo_data))) . "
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
0000003300 00000 n 
0000003370 00000 n 
0000003445 00000 n 
trailer
<<
/Size 8
/Root 1 0 R
>>
startxref
3525
%%EOF";
}

// Enviar el PDF
echo $pdf_content;
exit();
?>
