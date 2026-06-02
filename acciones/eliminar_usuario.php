<?php
// ===================================================================
// ARCHIVO: eliminar_usuario.php
// OBJETIVO: Ejecutar la sentencia DELETE para eliminar un usuario.
// ===================================================================

session_start();
include("../config/conexion.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../dashboard.php?view=usuarios&status=error_db");
    exit();
}

$id_to_delete = intval($_GET['id']);

// Lógica de protección: El ID 1 (admin inicial) no se puede eliminar.
if ($id_to_delete == 1) {
    header("Location: ../dashboard.php?view=usuarios&status=error_admin_delete");
    exit();
}

// 2. Sentencia DELETE
$sql_delete = "DELETE FROM usuarios WHERE id = $id_to_delete";

if ($conexion->query($sql_delete) === TRUE) {
    header("Location: ../dashboard.php?view=usuarios&status=success_delete_user");
} else {
    header("Location: ../dashboard.php?view=usuarios&status=error_db");
}

$conexion->close();
exit();
?>
