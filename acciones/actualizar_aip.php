<?php
// ===================================================================
// ARCHIVO: actualizar_aip.php
// OBJETIVO: Ejecutar la sentencia UPDATE para modificar un registro AIP.
// ===================================================================

include("../config/conexion.php");
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Verificar permisos
    $rol = $_SESSION['rol'] ?? '';
    
    // Solo admin puede editar registros AIP
    if ($rol !== 'admin') {
        header("Location: ../dashboard.php?view=listado_aip&status=error_db&msg=NoPermission");
        exit();
    }
    
    // 2. Recoger y sanitizar datos
    $id                  = $conexion->real_escape_string($_POST['id']);
    $docente_id          = $conexion->real_escape_string($_POST['docente_id']);
    $grado               = $conexion->real_escape_string($_POST['grado']);
    $seccion             = $conexion->real_escape_string($_POST['seccion']);
    $area                = $conexion->real_escape_string($_POST['area']);
    
    // Procesar recursos TIC múltiples
    $recursos_tic_array = isset($_POST['recurso_tic']) ? $_POST['recurso_tic'] : [];
    if (empty($recursos_tic_array)) {
        header("Location: ../dashboard.php?view=listado_aip&status=error_recursos&msg=DebeSeleccionarRecursos");
        exit();
    }
    $recurso_tic = $conexion->real_escape_string(implode(', ', $recursos_tic_array));
    
    $fecha               = $conexion->real_escape_string($_POST['fecha']);
    $hora_ingreso        = $conexion->real_escape_string($_POST['hora_ingreso']);
    $hora_salida         = $conexion->real_escape_string($_POST['hora_salida']);
    $alumnos_ingresados  = $conexion->real_escape_string($_POST['alumnos_ingresados']);
    $actividad           = $conexion->real_escape_string($_POST['actividad']);

    // 3. Sentencia UPDATE
    $sql_update = "UPDATE registro_aip SET 
                    docente_id = '$docente_id',
                    grado = '$grado',
                    seccion = '$seccion',
                    area = '$area',
                    recurso_tic = '$recurso_tic',
                    fecha = '$fecha',
                    hora_ingreso = '$hora_ingreso',
                    hora_salida = '$hora_salida',
                    alumnos_ingresados = '$alumnos_ingresados',
                    actividad = '$actividad'
                    WHERE id = $id";

    if ($conexion->query($sql_update) === TRUE) {
        // Éxito en la actualización
        header("Location: ../dashboard.php?view=listado_aip&status=success_update_aip");
    } else {
        // Error en la consulta SQL
        header("Location: ../dashboard.php?view=listado_aip&status=error_db");
    }
    
    $conexion->close();
    exit();
} else {
    // Si se accede sin POST
    header("Location: ../dashboard.php?view=listado_aip");
    exit();
}
?>
