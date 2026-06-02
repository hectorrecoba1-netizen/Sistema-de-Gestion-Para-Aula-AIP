<?php
// ===================================================================
// ARCHIVO: modal_editar_aip.php
// OBJETIVO: Cargar el formulario para editar un registro de actividad AIP.
// ===================================================================

include("../config/conexion.php");
session_start();

if (!isset($_SESSION['usuario'])) {
    echo "<p class='text-danger'>Sesión no válida.</p>";
    exit();
}

// Verificar permisos - Solo admin puede editar
$rol = $_SESSION['rol'] ?? '';
if ($rol !== 'admin') {
    echo "<p class='text-danger'>No tienes permisos para editar registros AIP.</p>";
    exit();
}

// 1. Verificar ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<p class='text-danger'>ID de registro AIP no válido.</p>";
    exit();
}

$id_registro = intval($_GET['id']);

// 2. Obtener el registro AIP específico
$sql_aip = "SELECT * FROM registro_aip WHERE id = $id_registro";
$resultado_aip = $conexion->query($sql_aip);

if (!$resultado_aip || $resultado_aip->num_rows === 0) {
    echo "<p class='text-danger'>Registro de actividad AIP no encontrado.</p>";
    exit();
}
$registro = $resultado_aip->fetch_assoc();

// 3. Obtener la lista de todos los profesores (para el select)
$sql_profesores = "SELECT id, nombre_completo FROM profesores ORDER BY nombre_completo ASC";
$resultado_profesores = $conexion->query($sql_profesores);
?>

<form action="acciones/actualizar_aip.php" method="POST">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($registro['id']); ?>">
    
    <div class="row g-3">
        
        <div class="col-md-6">
            <label for="docente_id" class="form-label">Docente Responsable:</label>
            <select class="form-select" name="docente_id" required>
                <option value="">-- Seleccione un Docente --</option>
                <?php 
                if ($resultado_profesores->num_rows > 0) {
                    while($profesor = $resultado_profesores->fetch_assoc()) {
                        $selected = ($profesor['id'] == $registro['docente_id']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($profesor['id']) . "' $selected>" . htmlspecialchars($profesor['nombre_completo']) . "</option>";
                    }
                }
                ?>
            </select>
        </div>
        
        <div class="col-md-3">
            <label for="grado" class="form-label">Grado:</label>
            <select class="form-select" name="grado" id="grado_edit_select" required>
                <option value="">-- Seleccione --</option>
                <option value="1°" <?php echo ($registro['grado'] == '1°') ? 'selected' : ''; ?>>1° Grado</option>
                <option value="2°" <?php echo ($registro['grado'] == '2°') ? 'selected' : ''; ?>>2° Grado</option>
                <option value="3°" <?php echo ($registro['grado'] == '3°') ? 'selected' : ''; ?>>3° Grado</option>
                <option value="4°" <?php echo ($registro['grado'] == '4°') ? 'selected' : ''; ?>>4° Grado</option>
                <option value="5°" <?php echo ($registro['grado'] == '5°') ? 'selected' : ''; ?>>5° Grado</option>
                <option value="6°" <?php echo ($registro['grado'] == '6°') ? 'selected' : ''; ?>>6° Grado</option>
            </select>
            <small class="text-muted" id="grado_edit_help_text">Seleccione el grado</small>
        </div>
        
        <div class="col-md-3">
            <label for="seccion" class="form-label">Sección:</label>
            <select class="form-select" name="seccion" id="seccion_edit_select" required>
                <option value="">-- Seleccione --</option>
                <option value="A" <?php echo ($registro['seccion'] == 'A') ? 'selected' : ''; ?>>A</option>
                <option value="B" <?php echo ($registro['seccion'] == 'B') ? 'selected' : ''; ?>>B</option>
                <option value="C" <?php echo ($registro['seccion'] == 'C') ? 'selected' : ''; ?>>C</option>
                <option value="D" <?php echo ($registro['seccion'] == 'D') ? 'selected' : ''; ?>>D</option>
                <option value="E" <?php echo ($registro['seccion'] == 'E') ? 'selected' : ''; ?>>E</option>
            </select>
            <small class="text-muted" id="seccion_edit_help_text">Seleccione la sección</small>
        </div>
        
        <div class="col-md-4">
            <label for="fecha" class="form-label">Fecha:</label>
            <input type="date" class="form-control" name="fecha" value="<?php echo htmlspecialchars($registro['fecha']); ?>" required>
        </div>

        <div class="col-md-4">
            <label for="hora_ingreso" class="form-label">Hora de Ingreso:</label>
            <input type="time" class="form-control" name="hora_ingreso" value="<?php echo htmlspecialchars($registro['hora_ingreso']); ?>" required>
        </div>

        <div class="col-md-4">
            <label for="hora_salida" class="form-label">Hora de Salida:</label>
            <input type="time" class="form-control" name="hora_salida" value="<?php echo htmlspecialchars($registro['hora_salida']); ?>" required>
        </div>
        
        <div class="col-md-6">
            <label for="area" class="form-label">Área Curricular:</label>
            <input type="text" class="form-control" name="area" required readonly 
                   value="<?php echo htmlspecialchars($registro['area']); ?>" 
                   style="background-color: #f8f9fa;">
            <small class="text-muted">Área asignada según el profesor responsable</small>
        </div>
        
        <div class="col-md-6">
            <label for="recurso_tic" class="form-label">Recursos TIC Utilizados:</label>
            <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                <?php
                // Convertir los recursos guardados en array
                $recursos_guardados = explode(', ', $registro['recurso_tic']);
                $recursos_disponibles = [
                    'Computadoras', 'Proyector', 'Tablets', 'Pizarra Digital', 
                    'Internet', 'Software Educativo', 'Plataformas Virtuales', 
                    'Multimedia', 'Otros'
                ];
                
                foreach ($recursos_disponibles as $recurso) {
                    $checked = in_array($recurso, $recursos_guardados) ? 'checked' : '';
                    $id = 'recurso_' . strtolower(str_replace(' ', '_', $recurso));
                    echo '<div class="form-check">';
                    echo '<input class="form-check-input" type="checkbox" name="recurso_tic[]" value="' . htmlspecialchars($recurso) . '" id="' . $id . '" ' . $checked . '>';
                    echo '<label class="form-check-label" for="' . $id . '">' . htmlspecialchars($recurso) . '</label>';
                    echo '</div>';
                }
                ?>
            </div>
            <small class="text-muted">Seleccione todos los recursos TIC que se utilizaron</small>
        </div>
        
        <div class="col-md-12">
            <label for="actividad" class="form-label">Actividad Realizada:</label>
            <textarea class="form-control" name="actividad" rows="3" required><?php echo htmlspecialchars($registro['actividad']); ?></textarea>
        </div>

        <div class="col-md-6">
            <label for="alumnos_ingresados" class="form-label">Cantidad de Alumnos:</label>
            <input type="number" class="form-control" name="alumnos_ingresados" value="<?php echo htmlspecialchars($registro['alumnos_ingresados']); ?>" required min="0">
        </div>

    </div>
    
    <div class="mt-4 text-end">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="submit" class="btn btn-warning"> Guardar Cambios AIP</button>
    </div>
</form>

<!-- Script para validar recursos TIC en edición -->
<script>
// Datos de profesores con sus áreas y tipo
const profesoresDataEdit = {
    <?php 
    $resultado_profesores->data_seek(0);
    $sql_profesores_full = "SELECT id, nombre_completo, area_academica FROM profesores ORDER BY nombre_completo ASC";
    $resultado_profesores_full = $conexion->query($sql_profesores_full);
    $profesores_edit_js = [];
    while($profesor = $resultado_profesores_full->fetch_assoc()) {
        $area_prof = $profesor['area_academica'];
        
        // Detectar si es docente de aula
        $grado_edit_js = '';
        $seccion_edit_js = '';
        $es_docente_aula_edit_js = 'false';
        
        if (preg_match('/^Docente\s+(\d+)°\s+([A-E])$/i', $area_prof, $matches_edit)) {
            $es_docente_aula_edit_js = 'true';
            $grado_edit_js = $matches_edit[1] . '°';
            $seccion_edit_js = $matches_edit[2];
        }
        
        // Detectar si es especializado (Ed. Física o AIP)
        $es_especializado = (
            stripos($area_prof, 'educacion fisica') !== false ||
            stripos($area_prof, 'educación física') !== false ||
            stripos($area_prof, 'aip') !== false ||
            stripos($area_prof, 'computacion') !== false ||
            stripos($area_prof, 'computación') !== false
        );
        
        $profesores_edit_js[] = $profesor['id'] . ": {
            area: '" . addslashes($area_prof) . "', 
            especializado: " . ($es_especializado ? 'true' : 'false') . ",
            esDocenteAula: " . $es_docente_aula_edit_js . ",
            grado: '" . $grado_edit_js . "',
            seccion: '" . $seccion_edit_js . "'
        }";
    }
    echo implode(', ', $profesores_edit_js);
    ?>
};

// Lista de cursos disponibles
const cursosDisponiblesEdit = [
    <?php 
    $sql_cursos_edit = "SELECT nombre_curso FROM cursos WHERE activo = 1 ORDER BY nombre_curso ASC";
    $resultado_cursos_edit = $conexion->query($sql_cursos_edit);
    $cursos_edit_js = [];
    if ($resultado_cursos_edit && $resultado_cursos_edit->num_rows > 0) {
        while($curso = $resultado_cursos_edit->fetch_assoc()) {
            $cursos_edit_js[] = "'" . addslashes($curso['nombre_curso']) . "'";
        }
    }
    echo implode(', ', $cursos_edit_js);
    ?>
];

// Área, grado y sección actuales del registro
const areaActual = "<?php echo addslashes($registro['area']); ?>";
const gradoActual = "<?php echo addslashes($registro['grado']); ?>";
const seccionActual = "<?php echo addslashes($registro['seccion']); ?>";

// Función para actualizar el selector de área
function actualizarAreaEdit(docenteId) {
    const areaSelect = document.getElementById('area_edit_select');
    const areaHelpText = document.getElementById('area_edit_help_text');
    
    if (docenteId && profesoresDataEdit[docenteId]) {
        const profesor = profesoresDataEdit[docenteId];
        
        if (profesor.especializado) {
            // Profesor especializado: área fija
            areaSelect.innerHTML = '<option value="' + profesor.area + '" selected>' + profesor.area + '</option>';
            areaSelect.style.backgroundColor = '#f8f9fa';
            areaSelect.disabled = true;
            areaHelpText.textContent = 'Área asignada según la especialidad del profesor';
        } else {
            // Profesor regular: puede elegir curso
            let options = '<option value="">-- Seleccione el curso --</option>';
            cursosDisponiblesEdit.forEach(curso => {
                const selected = (curso === areaActual) ? ' selected' : '';
                options += '<option value="' + curso + '"' + selected + '>' + curso + '</option>';
            });
            areaSelect.innerHTML = options;
            areaSelect.style.backgroundColor = '';
            areaSelect.disabled = false;
            areaHelpText.textContent = 'Este profesor puede enseñar cualquier curso';
        }
    } else {
        areaSelect.innerHTML = '<option value="">-- Seleccione un profesor primero --</option>';
        areaSelect.style.backgroundColor = '';
        areaSelect.disabled = false;
        areaHelpText.textContent = 'Seleccione primero un profesor';
    }
}

// Función para actualizar grado y sección
function actualizarGradoSeccionEdit(docenteId) {
    const gradoSelect = document.getElementById('grado_edit_select');
    const seccionSelect = document.getElementById('seccion_edit_select');
    const gradoHelpText = document.getElementById('grado_edit_help_text');
    const seccionHelpText = document.getElementById('seccion_edit_help_text');
    
    if (docenteId && profesoresDataEdit[docenteId]) {
        const profesor = profesoresDataEdit[docenteId];
        
        if (profesor.esDocenteAula) {
            // Es docente de aula: auto-llenar y bloquear
            gradoSelect.value = profesor.grado;
            gradoSelect.disabled = true;
            gradoSelect.style.backgroundColor = '#e8f5e8';
            gradoSelect.style.borderColor = '#28a745';
            gradoHelpText.innerHTML = '<i class="bi bi-check-circle text-success"></i> Grado asignado automáticamente';
            
            seccionSelect.value = profesor.seccion;
            seccionSelect.disabled = true;
            seccionSelect.style.backgroundColor = '#e8f5e8';
            seccionSelect.style.borderColor = '#28a745';
            seccionHelpText.innerHTML = '<i class="bi bi-check-circle text-success"></i> Sección asignada automáticamente';
        } else {
            // No es docente de aula: habilitar selección manual
            gradoSelect.disabled = false;
            gradoSelect.style.backgroundColor = '';
            gradoSelect.style.borderColor = '';
            gradoHelpText.textContent = 'Seleccione el grado del aula';
            
            seccionSelect.disabled = false;
            seccionSelect.style.backgroundColor = '';
            seccionSelect.style.borderColor = '';
            seccionHelpText.textContent = 'Seleccione la sección del aula';
        }
    }
}

// Inicializar con el profesor actual
document.addEventListener('DOMContentLoaded', function() {
    const docenteIdActual = <?php echo $registro['docente_id']; ?>;
    actualizarAreaEdit(docenteIdActual);
    actualizarGradoSeccionEdit(docenteIdActual);
});

// Actualizar cuando cambia el profesor
document.querySelector('select[name="docente_id"]').addEventListener('change', function() {
    actualizarAreaEdit(this.value);
    actualizarGradoSeccionEdit(this.value);
});

// Validar recursos TIC y habilitar campos antes de enviar
document.querySelector('form[action="acciones/actualizar_aip.php"]').addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('input[name="recurso_tic[]"]:checked');
    if (checkboxes.length === 0) {
        e.preventDefault();
        Swal.fire({
            icon: 'warning',
            title: 'Recursos TIC Requeridos',
            text: 'Debe seleccionar al menos un recurso TIC utilizado.',
            confirmButtonColor: '#1e3a8a'
        });
        return false;
    }
    
    // Habilitar campos deshabilitados antes de enviar
    const areaSelect = document.getElementById('area_edit_select');
    const gradoSelect = document.getElementById('grado_edit_select');
    const seccionSelect = document.getElementById('seccion_edit_select');
    
    if (areaSelect) areaSelect.disabled = false;
    if (gradoSelect) gradoSelect.disabled = false;
    if (seccionSelect) seccionSelect.disabled = false;
});
</script>
