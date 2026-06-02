<?php
// ===================================================================
// ARCHIVO: modal_ver_registro.php
// OBJETIVO: Mostrar los detalles completos de un registro AIP
// ===================================================================

include("../config/conexion.php");
session_start();

if (!isset($_SESSION['usuario'])) {
    echo "<p class='text-danger'>Sesión no válida.</p>";
    exit();
}

// 1. Verificar ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='text-danger'>ID de registro AIP no válido.</p>";
    exit();
}

$id_registro = intval($_GET['id']);

// 2. Obtener el registro AIP específico con datos del profesor
$sql_aip = "SELECT 
                a.*, 
                p.nombre_completo, 
                p.area_academica, 
                p.correo_electronico,
                p.telefono
            FROM registro_aip a
            JOIN profesores p ON a.docente_id = p.id
            WHERE a.id = $id_registro";

$resultado_aip = $conexion->query($sql_aip);

if (!$resultado_aip || $resultado_aip->num_rows === 0) {
    echo "<p class='text-danger'>Registro de actividad AIP no encontrado.</p>";
    exit();
}

$registro = $resultado_aip->fetch_assoc();

// 3. Verificar permisos (profesor solo puede ver sus propios registros)
$user_role = $_SESSION['rol'] ?? '';
if ($user_role === 'profesor') {
    $docente_id_sesion = $_SESSION['docente_id'] ?? null;
    if ($registro['docente_id'] != $docente_id_sesion) {
        echo "<p class='text-danger'>No tienes permisos para ver este registro.</p>";
        exit();
    }
}
?>

<div class="row g-4">
    <!-- Información del Docente -->
    <div class="col-md-12">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="bi bi-person-circle"></i> Información del Docente</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Nombre:</strong><br>
                        <span class="text-muted"><?php echo htmlspecialchars($registro['nombre_completo']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Área Académica:</strong><br>
                        <span class="text-muted"><?php echo htmlspecialchars($registro['area_academica']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Información de la Actividad -->
    <div class="col-md-12">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-calendar-check"></i> Detalles de la Actividad</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <strong>Fecha:</strong><br>
                        <span class="text-dark"><?php echo date('d/m/Y', strtotime($registro['fecha'])); ?></span>
                    </div>
                    <div class="col-md-4">
                        <strong>Grado y Sección:</strong><br>
                        <span class="text-dark"><?php echo htmlspecialchars($registro['grado']) . ' "' . htmlspecialchars($registro['seccion']) . '"'; ?></span>
                    </div>
                    <div class="col-md-4">
                        <strong>Área Curricular:</strong><br>
                        <span class="text-dark"><?php echo htmlspecialchars($registro['area']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Hora de Ingreso:</strong><br>
                        <span class="text-dark"><?php echo htmlspecialchars($registro['hora_ingreso']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Hora de Salida:</strong><br>
                        <span class="text-dark"><?php echo htmlspecialchars($registro['hora_salida']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Recursos TIC Utilizados:</strong><br>
                        <span class="text-dark"><?php echo htmlspecialchars($registro['recurso_tic']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <strong>Cantidad de Alumnos:</strong><br>
                        <span class="text-dark"><?php echo htmlspecialchars($registro['alumnos_ingresados']); ?> estudiantes</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Descripción de la Actividad -->
    <div class="col-md-12">
        <div class="card border-success">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0"><i class="bi bi-clipboard-check"></i> Descripción de la Actividad</h6>
            </div>
            <div class="card-body">
                <p class="mb-0" style="line-height: 1.6; text-align: justify;">
                    <?php echo nl2br(htmlspecialchars($registro['actividad'])); ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Información de Registro -->
    <div class="col-md-12">
        <div class="card border-light">
            <div class="card-header bg-light">
                <h6 class="mb-0 text-muted"><i class="bi bi-info-circle"></i> Información del Sistema</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-muted">
                            <strong>Registrado el:</strong><br>
                            <?php echo date('d/m/Y H:i:s', strtotime($registro['fecha_registro'])); ?>
                        </small>
                    </div>
                    <div class="col-md-6">
                        <small class="text-muted">
                            <strong>ID del Registro:</strong><br>
                            #<?php echo htmlspecialchars($registro['id']); ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Botón de Exportar PDF -->
    <div class="col-md-12 text-center">
        <a href="acciones/pdf_directo_con_logo.php?id=<?php echo $registro['id']; ?>" 
           class="btn btn-danger btn-lg">
            <i class="bi bi-file-earmark-pdf"></i> Descargar PDF
        </a>
    </div>
</div>
