<?php
// ===================================================================
// ARCHIVO: actualizar.php
// OBJETIVO: Actualizar datos de profesor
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
    $id                 = intval($_POST['id'] ?? 0);
    $nombres            = trim($_POST['nombres'] ?? '');
    $apellido_paterno   = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno   = trim($_POST['apellido_materno'] ?? '');
    $dni                = trim($_POST['dni'] ?? '');
    $area_academica     = trim($_POST['area_academica'] ?? '');
    $correo_electronico = trim($_POST['correo_electronico'] ?? '');
    $telefono           = trim($_POST['telefono'] ?? '');
    
    // Validar campos obligatorios
    if ($id <= 0 || empty($nombres) || empty($apellido_paterno) || empty($dni) || empty($area_academica)) {
        header("Location: ../dashboard.php?view=listado&status=error_campos");
        exit();
    }
    
    // Convertir campos vacíos a NULL
    $correo_electronico = empty($correo_electronico) ? NULL : $correo_electronico;
    $telefono = empty($telefono) ? NULL : $telefono;
    $apellido_materno = empty($apellido_materno) ? '' : $apellido_materno;
    
    // Preparar sentencia SQL con prepared statement
    $sql_update = "UPDATE profesores SET 
                    nombres = ?, 
                    apellido_paterno = ?, 
                    apellido_materno = ?, 
                    dni = ?, 
                    area_academica = ?, 
                    telefono = ?, 
                    correo_electronico = ? 
                   WHERE id = ?";
    
    $stmt = $conexion->prepare($sql_update);
    
    if ($stmt) {
        $stmt->bind_param("sssssssi", $nombres, $apellido_paterno, $apellido_materno, $dni, $area_academica, $telefono, $correo_electronico, $id);
        
        if ($stmt->execute()) {
            header("Location: ../dashboard.php?view=listado&status=success_update");
        } else {
            $error_code = $conexion->errno;
            if ($error_code == 1062) {
                header("Location: ../dashboard.php?view=listado&status=error_dup");
            } else {
                header("Location: ../dashboard.php?view=listado&status=error_db");
            }
        }
        $stmt->close();
    } else {
        header("Location: ../dashboard.php?view=listado&status=error_db");
    }
    
    $conexion->close();
    exit();
} else {
    header("Location: ../dashboard.php?view=listado");
    exit();
}
?>
