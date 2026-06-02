<?php
// ===================================================================
// ARCHIVO: eliminar.php
// OBJETIVO: Eliminar un profesor
// ===================================================================

session_start();
include("../config/conexion.php");

// Verificar autenticación y permisos
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../dashboard.php?status=error_auth");
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../dashboard.php?view=listado");
    exit();
}

$id = intval($_GET['id']);

// Preparar y ejecutar la sentencia SQL de eliminación con prepared statement
$sql_delete = "DELETE FROM profesores WHERE id = ?";
$stmt = $conexion->prepare($sql_delete);

if ($stmt) {
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: ../dashboard.php?view=listado&status=success_delete");
    } else {
        header("Location: ../dashboard.php?view=listado&status=error_db");
    }
    $stmt->close();
} else {
    header("Location: ../dashboard.php?view=listado&status=error_db");
}

$conexion->close();
exit();
?>
