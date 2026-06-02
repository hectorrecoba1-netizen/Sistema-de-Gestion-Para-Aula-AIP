<?php
// ===================================================================
// ARCHIVO: guardar.php
// OBJETIVO: Guardar nuevo profesor con datos de RENIEC
// ===================================================================

session_start();
include("../config/conexion.php");

// Verificar autenticación y permisos
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../dashboard.php?status=error_auth");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Obtener datos del formulario
    $nombres            = trim($_POST['nombres'] ?? '');
    $apellido_paterno   = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno   = trim($_POST['apellido_materno'] ?? '');
    $dni                = trim($_POST['dni'] ?? '');
    $area_academica     = trim($_POST['area_academica'] ?? '');
    $correo_electronico = trim($_POST['correo_electronico'] ?? '');
    $telefono           = trim($_POST['telefono'] ?? '');
    
    // Validar campos obligatorios
    if (empty($nombres) || empty($apellido_paterno) || empty($dni) || empty($area_academica)) {
        header("Location: ../dashboard.php?view=registrar&status=error_campos");
        exit();
    }
    
    // Validar formato DNI
    if (!preg_match('/^\d{8}$/', $dni)) {
        header("Location: ../dashboard.php?view=registrar&status=error_dni_formato");
        exit();
    }
    
    // Convertir campos vacíos a NULL
    $correo_electronico = empty($correo_electronico) ? NULL : $correo_electronico;
    $telefono = empty($telefono) ? NULL : $telefono;
    $apellido_materno = empty($apellido_materno) ? '' : $apellido_materno;
    
    // Preparar sentencia SQL con prepared statement
    $sql_insert = "INSERT INTO profesores (nombres, apellido_paterno, apellido_materno, dni, area_academica, telefono, correo_electronico) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conexion->prepare($sql_insert);
    
    if ($stmt) {
        $stmt->bind_param("sssssss", $nombres, $apellido_paterno, $apellido_materno, $dni, $area_academica, $telefono, $correo_electronico);
        
        if ($stmt->execute()) {
            // Éxito
            header("Location: ../dashboard.php?view=listado&status=success_insert");
        } else {
            // Error de BD
            $error_code = $conexion->errno;
            if ($error_code == 1062) {
                header("Location: ../dashboard.php?view=registrar&status=error_dup");
            } else {
                header("Location: ../dashboard.php?view=registrar&status=error_db");
            }
        }
        $stmt->close();
    } else {
        header("Location: ../dashboard.php?view=registrar&status=error_db");
    }
    
    $conexion->close();
    exit();
}

// Acceso directo sin POST
header("Location: ../dashboard.php?view=registrar");
exit();
?>
