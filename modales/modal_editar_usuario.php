<?php
// ===================================================================
// ARCHIVO: modal_editar_usuario.php
// OBJETIVO: Cargar el formulario para editar un usuario.
// ===================================================================

include("../config/conexion.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='text-danger'>ID de usuario no válido.</p>";
    exit();
}

$id_usuario = intval($_GET['id']);

$sql_user = "SELECT id, usuario, rol FROM usuarios WHERE id = $id_usuario";
$resultado_user = $conexion->query($sql_user);

if (!$resultado_user || $resultado_user->num_rows === 0) {
    echo "<p class='text-danger'>Usuario no encontrado.</p>";
    exit();
}
$user = $resultado_user->fetch_assoc();

$roles_disponibles = ['admin', 'profesor'];
?>

<form action="acciones/actualizar_usuario.php" method="POST">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($user['id']); ?>">
    
    <div class="row g-3">
        <div class="col-md-12">
            <label for="usuario" class="form-label">Nombre de Usuario:</label>
            <input type="text" class="form-control" name="usuario" value="<?php echo htmlspecialchars($user['usuario']); ?>" required readonly>
            <small class="text-muted">El nombre de usuario no se puede cambiar aquí.</small>
        </div>
        
        <div class="col-md-12">
            <label for="rol" class="form-label">Rol (Permisos):</label>
            <select class="form-select" name="rol" required>
                <?php 
                foreach ($roles_disponibles as $rol) {
                    $selected = ($rol == $user['rol']) ? 'selected' : '';
                    echo "<option value='" . htmlspecialchars($rol) . "' $selected>" . ucfirst($rol) . "</option>";
                }
                ?>
            </select>
            <small class="text-muted">Cambiar el rol modifica los permisos de acceso al sistema (Admin: Todo, Profesor: Solo AIP).</small>
        </div>

        <div class="col-md-12">
            <label for="new_password" class="form-label">Nueva Contraseña (Opcional):</label>
            <input type="password" class="form-control" name="new_password" placeholder="Dejar vacío para no cambiar">
        </div>
    </div>
    
    <div class="mt-4 text-end">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="submit" class="btn btn-warning"> Guardar Cambios</button>
    </div>
</form>
