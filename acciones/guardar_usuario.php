<?php
// ===================================================================
// ARCHIVO: guardar_usuario.php
// OBJETIVO: Crear un nuevo registro en la tabla 'usuarios'.
// ===================================================================

include("../config/conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $conexion->real_escape_string($_POST['usuario']);
    $password = $_POST['password'];
    $rol = $conexion->real_escape_string($_POST['rol']);
    
    // 1. Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // 2. Comprobación de duplicados
    $sql_check = "SELECT id FROM usuarios WHERE usuario = '$usuario'";
    $resultado_check = $conexion->query($sql_check);

    if ($resultado_check->num_rows > 0) {
        header("Location: ../dashboard.php?view=usuarios&status=error_dup_user");
        exit();
    }

    // 3. Sentencia INSERT
    $sql_insert = "INSERT INTO usuarios (usuario, password_hash, rol) 
                   VALUES ('$usuario', '$password_hash', '$rol')";

    if ($conexion->query($sql_insert) === TRUE) {
        header("Location: ../dashboard.php?view=usuarios&status=success_insert_user");
    } else {
        header("Location: ../dashboard.php?view=usuarios&status=error_db");
    }
    
    $conexion->close();
    exit();
}
header("Location: ../dashboard.php?view=usuarios");
?>
