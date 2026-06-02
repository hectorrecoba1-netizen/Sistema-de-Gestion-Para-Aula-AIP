<?php
// ===================================================================
// ARCHIVO: actualizar_usuario.php
// OBJETIVO: Ejecutar la sentencia UPDATE para modificar un usuario.
// ===================================================================

include("../config/conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $conexion->real_escape_string($_POST['id']);
    $rol = $conexion->real_escape_string($_POST['rol']);
    $new_password = $_POST['new_password'];
    
    $sql_update = "UPDATE usuarios SET rol = '$rol'";

    if (!empty($new_password)) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $sql_update .= ", password_hash = '$password_hash'";
    }

    $sql_update .= " WHERE id = $id";

    if ($conexion->query($sql_update) === TRUE) {
        header("Location: ../dashboard.php?view=usuarios&status=success_update_user");
    } else {
        header("Location: ../dashboard.php?view=usuarios&status=error_db");
    }
    
    $conexion->close();
    exit();
}
header("Location: ../dashboard.php?view=usuarios");
?>
