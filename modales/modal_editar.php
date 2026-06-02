<?php
// ===================================================================
// ARCHIVO: modal_editar.php
// OBJETIVO: Formulario de edición para cargarse vía AJAX
// ===================================================================

session_start();
include("../config/conexion.php");

// Verificar autenticación
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] !== 'admin') {
    echo "<p class='text-danger'>No autorizado</p>";
    exit();
}

// Verificar si se ha recibido el ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "Error: ID de profesor no proporcionado.";
    exit();
}

$id = intval($_GET['id']);

// Consultar los datos del profesor a editar
$sql_select = "SELECT * FROM profesores WHERE id = ?";
$stmt = $conexion->prepare($sql_select);

if (!$stmt) {
    echo "Error: No se pudo preparar la consulta.";
    exit();
}

$stmt->bind_param("i", $id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 0) {
    echo "Error: Profesor no encontrado.";
    $stmt->close();
    $conexion->close();
    exit();
}

$profesor = $resultado->fetch_assoc();
$stmt->close();
$conexion->close();
?>

<form action="acciones/actualizar.php" method="POST" id="formActualizar"> 
    
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($profesor['id']); ?>">
    
    <div class="row g-3">
        <div class="col-md-12">
            <label for="nombres" class="form-label">Nombres:</label>
            <input type="text" class="form-control" name="nombres" 
                   value="<?php echo htmlspecialchars($profesor['nombres']); ?>" required readonly
                   style="background-color: #f8f9fa; cursor: not-allowed;">
            <small class="text-muted"><i class="bi bi-lock-fill"></i> Dato validado con RENIEC (no editable)</small>
        </div>
        <div class="col-md-6">
            <label for="apellido_paterno" class="form-label">Apellido Paterno:</label>
            <input type="text" class="form-control" name="apellido_paterno" 
                   value="<?php echo htmlspecialchars($profesor['apellido_paterno']); ?>" required readonly
                   style="background-color: #f8f9fa; cursor: not-allowed;">
            <small class="text-muted"><i class="bi bi-lock-fill"></i> Dato validado con RENIEC</small>
        </div>
        <div class="col-md-6">
            <label for="apellido_materno" class="form-label">Apellido Materno:</label>
            <input type="text" class="form-control" name="apellido_materno" 
                   value="<?php echo htmlspecialchars($profesor['apellido_materno']); ?>" readonly
                   style="background-color: #f8f9fa; cursor: not-allowed;">
            <small class="text-muted"><i class="bi bi-lock-fill"></i> Dato validado con RENIEC</small>
        </div>
        <div class="col-md-6">
            <label for="dni" class="form-label">DNI:</label>
            <input type="text" class="form-control" name="dni" 
                   value="<?php echo htmlspecialchars($profesor['dni']); ?>" required maxlength="8" readonly
                   style="background-color: #f8f9fa; cursor: not-allowed;">
            <small class="text-muted"><i class="bi bi-lock-fill"></i> Dato validado con RENIEC</small>
        </div>
        <div class="col-md-6">
            <label for="area_academica" class="form-label">Grado/Área Asignada:</label>
            <input type="text" class="form-control" name="area_academica" 
                   value="<?php echo htmlspecialchars($profesor['area_academica']); ?>" 
                   placeholder="Ej: Docente 1° A, Educación Física, AIP" required>
            <small class="text-success"><i class="bi bi-pencil-fill"></i> Campo editable</small>
        </div>
        <div class="col-md-6">
            <label for="correo_electronico" class="form-label">Correo Electrónico (Opcional):</label>
            <input type="email" class="form-control" name="correo_electronico" 
                   value="<?php echo htmlspecialchars($profesor['correo_electronico']); ?>">
            <small class="text-success"><i class="bi bi-pencil-fill"></i> Campo editable</small>
        </div>
        <div class="col-md-6">
            <label for="telefono" class="form-label">Teléfono:</label>
            <input type="text" class="form-control" name="telefono"
                   value="<?php echo htmlspecialchars($profesor['telefono']); ?>">
            <small class="text-success"><i class="bi bi-pencil-fill"></i> Campo editable</small>
        </div>
    </div>
    
    <div class="mt-4 d-flex justify-content-end">
        <button type="button" class="btn btn-secondary me-3" data-bs-dismiss="modal">
             Cancelar
        </button>
        <button type="submit" class="btn btn-warning btn-lg text-dark">
            Actualizar Datos
        </button>
    </div>
</form>
