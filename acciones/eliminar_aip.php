<?php
// ===================================================================
// ARCHIVO: eliminar_aip.php
// OBJETIVO: Ejecutar la sentencia DELETE para eliminar un registro AIP.
// ===================================================================

include("../config/conexion.php");
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../login.php");
    exit();
}

// 1. Verificar permisos - Solo admin puede eliminar
$rol = $_SESSION['rol'] ?? '';
if ($rol !== 'admin') {
    header("Location: ../dashboard.php?view=listado_aip&status=error_db&msg=NoPermission");
    exit();
}

// 2. Verificar si se recibió un ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../dashboard.php?view=listado_aip&status=error_db");
    exit();
}

$id = intval($_GET['id']);

// 3. Sentencia DELETE
$sql_delete = "DELETE FROM registro_aip WHERE id = $id";

if ($conexion->query($sql_delete) === TRUE) {
    // Éxito en la eliminación
    header("Location: ../dashboard.php?view=listado_aip&status=success_delete_aip");
} else {
    // Error en la consulta SQL
    header("Location: ../dashboard.php?view=listado_aip&status=error_db");
}

$conexion->close();
exit();
?>
