<?php
// ===================================================================
// ARCHIVO: validar.php
// OBJETIVO: Verificar credenciales y crear la sesión de usuario.
// ===================================================================

session_start();
include("../config/conexion.php"); 

// 1. Verificar que se recibieron los datos del formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $usuario = $_POST['usuario'];
    $password = $_POST['password'];

    if (empty($usuario) || empty($password)) {
        header("Location: ../login.php?error=vacio");
        exit();
    }
    
    // Normalizar el usuario ingresado (quitar tildes y convertir a minúsculas)
    $usuario_normalizado = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $usuario));
    
    // 2. Buscar el usuario en la base de datos comparando sin tildes ni mayúsculas
    // Usamos LOWER y REPLACE para normalizar en la consulta SQL
    $sql_select = "SELECT id, usuario, password_hash, rol FROM usuarios 
                   WHERE LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
                       REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
                       usuario, 
                       'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u'),
                       'Á', 'a'), 'É', 'e'), 'Í', 'i'), 'Ó', 'o'), 'Ú', 'u')
                   ) = ?";
    $stmt = $conexion->prepare($sql_select);
    
    if ($stmt) {
        $stmt->bind_param("s", $usuario_normalizado);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        // 3. Verificar si se encontró el usuario
        if ($resultado->num_rows === 1) {
            $fila = $resultado->fetch_assoc();
            $password_hash_db = $fila['password_hash'];
            
            // 4. Verificar el hash de la contraseña
            if (password_verify($password, $password_hash_db)) {
                
                // Credenciales correctas: Crear la sesión
                $_SESSION['usuario_id'] = $fila['id'];
                $_SESSION['usuario'] = $fila['usuario'];
                $_SESSION['rol'] = $fila['rol'];
                
                // Redirigir al dashboard principal
                header("Location: ../dashboard.php");
                exit();
                
            } else {
                // Contraseña incorrecta
                header("Location: ../login.php?error=invalido");
                exit();
            }
        } else {
            // Usuario no encontrado
            header("Location: ../login.php?error=invalido");
            exit();
        }
        $stmt->close();
    } else {
        // Error en la preparación de la consulta
        header("Location: ../login.php?error=error_db");
        exit();
    }

} else {
    // Acceso directo a validar.php sin POST
    header("Location: ../login.php");
    exit();
}

$conexion->close();
?>

