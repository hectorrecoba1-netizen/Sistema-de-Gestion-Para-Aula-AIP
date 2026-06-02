<?php
// ===================================================================
// ARCHIVO: guardar_aip.php (SIN EVIDENCIA)
// ===================================================================

include('../config/conexion.php');
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Recoger y validar datos
    $rol = $_SESSION['rol'] ?? '';

    // Security (Authorization):
    // If admin, take POST ID. If not, find professor ID by username.
    if ($rol === 'admin') {
        $docente_id = isset($_POST['docente_id']) ? (int)$_POST['docente_id'] : 0;
    } else {
        // Para profesores: buscar su ID por usuario
        $docente_id = 0;
        if (isset($_SESSION['docente_id']) && $_SESSION['docente_id'] > 0) {
            $docente_id = (int)$_SESSION['docente_id'];
        } else {
            // Buscar profesor por usuario (con y sin tildes)
            $usuario_login = $_SESSION['usuario'];
            $sql_buscar = "SELECT id FROM profesores 
                          WHERE dni = '$usuario_login' 
                          OR LOWER(nombre_completo) LIKE LOWER('%$usuario_login%')
                          OR LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nombre_completo, 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u')) LIKE LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE('%$usuario_login%', 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u'))
                          LIMIT 1";
            $res_buscar = $conexion->query($sql_buscar);
            if ($res_buscar && $res_buscar->num_rows > 0) {
                $docente_id = $res_buscar->fetch_assoc()['id'];
                $_SESSION['docente_id'] = $docente_id; // Guardar para próximas veces
            }
        }
        
        // Si aún no se encuentra, usar el ID del POST (fallback)
        if ($docente_id <= 0 && isset($_POST['docente_id'])) {
            $docente_id = (int)$_POST['docente_id'];
        }
    }

    if ($docente_id <= 0) {
        // Error: Docente no identificado
        header("Location: ../dashboard.php?view=registrar_aip&status=error_db&msg=NoDocenteID");
        exit();
    }

    $fecha = $_POST['fecha'];
    $grado = $_POST['grado'];
    $seccion = $_POST['seccion'];
    $area = $_POST['area'];
    
    // Procesar recursos TIC múltiples
    $recursos_tic_array = [];
    if (isset($_POST['recurso_tic'])) {
        if (is_array($_POST['recurso_tic'])) {
            $recursos_tic_array = $_POST['recurso_tic'];
        } else {
            $recursos_tic_array = [$_POST['recurso_tic']];
        }
    }
    
    if (empty($recursos_tic_array)) {
        header("Location: ../dashboard.php?view=registrar_aip&status=error_recursos&msg=DebeSeleccionarRecursos");
        exit();
    }
    $recurso_tic = implode(', ', $recursos_tic_array); // Convertir array a string separado por comas
    
    $hora_ingreso = $_POST['hora_ingreso'];
    $hora_salida = $_POST['hora_salida'];
    $alumnos_ingresados = (int)$_POST['alumnos_ingresados'];
    $actividad = $_POST['actividad'];
    
    // 2. Insertar en la Base de Datos (Prepared Statement) - SIN EVIDENCIA
    $sql = "INSERT INTO registro_aip (docente_id, grado, seccion, area, recurso_tic, fecha, hora_ingreso, hora_salida, alumnos_ingresados, actividad) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        // isssssssis -> integer, string, string, string, string, string, string, string, integer, string
        $stmt->bind_param("isssssssis", $docente_id, $grado, $seccion, $area, $recurso_tic, $fecha, $hora_ingreso, $hora_salida, $alumnos_ingresados, $actividad);
        
        if ($stmt->execute()) {
            header("Location: ../dashboard.php?view=listado_aip&status=success_insert_aip");
        } else {
            header("Location: ../dashboard.php?view=registrar_aip&status=error_db");
        }
        $stmt->close();
    } else {
        header("Location: ../dashboard.php?view=registrar_aip&status=error_db");
    }

} else {
    header("Location: ../dashboard.php");
}
$conexion->close();
?>

