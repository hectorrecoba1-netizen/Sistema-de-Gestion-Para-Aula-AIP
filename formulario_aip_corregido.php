<?php
// ===================================================================
// FORMULARIO AIP CORREGIDO - SIN ERRORES
// ===================================================================

// Las variables deberían estar disponibles desde index.php
$user_role = $_SESSION['rol'] ?? 'guest';
$docente_id_sesion = $_SESSION['docente_id'] ?? null;

// Obtener información del profesor si es rol profesor
$nombre_profesor = '';
$area_profesor = '';

// FORZAR BÚSQUEDA DEL PROFESOR POR USUARIO - VERSIÓN MEJORADA
if ($user_role === 'profesor') {
    $usuario_actual = $_SESSION['usuario'];
    
    // MÚLTIPLES ESTRATEGIAS DE BÚSQUEDA PARA GARANTIZAR QUE ENCUENTRE AL PROFESOR
    $sql_buscar_profesor = "SELECT id, nombre_completo, area_academica FROM profesores 
                           WHERE 
                           -- Búsqueda por DNI exacto
                           dni = '$usuario_actual' 
                           
                           -- Búsqueda por nombre completo (con y sin tildes)
                           OR LOWER(nombre_completo) LIKE LOWER('%$usuario_actual%')
                           OR LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nombre_completo, 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u'), 'ñ', 'n')) LIKE LOWER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE('%$usuario_actual%', 'á', 'a'), 'é', 'e'), 'í', 'i'), 'ó', 'o'), 'ú', 'u'), 'ñ', 'n'))
                           
                           -- Búsqueda por primer nombre
                           OR LOWER(SUBSTRING_INDEX(nombre_completo, ' ', 1)) LIKE LOWER('%$usuario_actual%')
                           OR LOWER('$usuario_actual') LIKE LOWER(CONCAT('%', SUBSTRING_INDEX(nombre_completo, ' ', 1), '%'))
                           
                           -- Búsqueda por apellido
                           OR LOWER(SUBSTRING_INDEX(nombre_completo, ' ', -1)) LIKE LOWER('%$usuario_actual%')
                           OR LOWER('$usuario_actual') LIKE LOWER(CONCAT('%', SUBSTRING_INDEX(nombre_completo, ' ', -1), '%'))
                           
                           -- Búsqueda por segundo nombre si existe
                           OR LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(nombre_completo, ' ', 2), ' ', -1)) LIKE LOWER('%$usuario_actual%')
                           
                           -- Búsqueda flexible: cualquier palabra del nombre
                           OR nombre_completo REGEXP CONCAT('[[:<:]]', '$usuario_actual', '[[:>:]]')
                           
                           LIMIT 1";
    $res_buscar = $conexion->query($sql_buscar_profesor);
    
    if ($res_buscar && $res_buscar->num_rows > 0) {
        $info_profesor = $res_buscar->fetch_assoc();
        $docente_id_sesion = $info_profesor['id'];
        $nombre_profesor = $info_profesor['nombre_completo'];
        $area_profesor = $info_profesor['area_academica'];
        
        // Actualizar la sesión
        $_SESSION['docente_id'] = $docente_id_sesion;
    } else {
        // SI AÚN NO ENCUENTRA, BUSCAR POR SIMILITUD DE NOMBRES
        $sql_similitud = "SELECT id, nombre_completo, area_academica,
                         CASE 
                           WHEN dni = '$usuario_actual' THEN 100
                           WHEN LOWER(nombre_completo) LIKE LOWER('%$usuario_actual%') THEN 90
                           WHEN LOWER(SUBSTRING_INDEX(nombre_completo, ' ', 1)) = LOWER('$usuario_actual') THEN 80
                           WHEN LOWER(SUBSTRING_INDEX(nombre_completo, ' ', -1)) = LOWER('$usuario_actual') THEN 70
                           ELSE 50
                         END as similitud
                         FROM profesores 
                         ORDER BY similitud DESC 
                         LIMIT 1";
        $res_similitud = $conexion->query($sql_similitud);
        
        if ($res_similitud && $res_similitud->num_rows > 0) {
            $info_profesor = $res_similitud->fetch_assoc();
            if ($info_profesor['similitud'] >= 70) { // Solo si hay buena similitud
                $docente_id_sesion = $info_profesor['id'];
                $nombre_profesor = $info_profesor['nombre_completo'];
                $area_profesor = $info_profesor['area_academica'];
                $_SESSION['docente_id'] = $docente_id_sesion;
            }
        }
    }
}

// Obtener lista de profesores si no está disponible
if (!isset($resultado_profesores_list) || !$resultado_profesores_list) {
    $sql_profesores_list = "SELECT id, nombre_completo, area_academica FROM profesores ORDER BY nombre_completo ASC";
    $resultado_profesores_list = $conexion->query($sql_profesores_list);
}
?>

<div class="card shadow border-info card-hover fade-in-up">
    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-calendar-plus"></i> Registrar Uso del Aula de Innovación Pedagógica (AIP)</h5>
        <a href="?view=listado_aip" class="btn btn-light btn-sm">
            <i class="bi bi-list-ul"></i> Ver Listado
        </a>
    </div>
    <div class="card-body">
        <form action="acciones/guardar_aip.php" method="POST" id="formRegistroAIP"> 
            <div class="row g-4">
                
                <!-- DOCENTE RESPONSABLE -->
                <div class="col-12 col-md-6">
                    <label for="docente_id" class="form-label">Docente Responsable:</label>
                    
                    <?php 
                    // SOLUCIÓN MEJORADA: Búsqueda inteligente para TODOS los profesores
                    if ($user_role === 'profesor') {
                        // Si ya encontró al profesor en la búsqueda anterior, usar esos datos
                        if (!empty($nombre_profesor) && !empty($area_profesor)) {
                            // MOSTRAR NOMBRE DEL PROFESOR ENCONTRADO
                            echo '<div class="alert alert-info d-flex align-items-center mb-2">';
                            echo '<i class="bi bi-person-check-fill me-2"></i>';
                            echo '<strong>' . htmlspecialchars($nombre_profesor) . '</strong>';
                            echo '</div>';
                            echo '<input type="hidden" name="docente_id" value="' . $docente_id_sesion . '">';
                            echo '<small class="text-success"><i class="bi bi-check-circle"></i> Tu cuenta está asociada automáticamente</small>';
                        } else {
                            // Si no encontró automáticamente, mostrar dropdown con mensaje amigable
                            echo '<div class="alert alert-warning mb-2">';
                            echo '<i class="bi bi-info-circle me-2"></i>';
                            echo '<strong>Selecciona tu nombre de la lista:</strong>';
                            echo '</div>';
                            
                            echo '<select class="form-select rounded-3" name="docente_id" required id="docente_select">';
                            echo '<option value="">-- Busca y selecciona tu nombre --</option>';
                            
                            if ($resultado_profesores_list && $resultado_profesores_list->num_rows > 0) {
                                $resultado_profesores_list->data_seek(0); 
                                while($profesor = $resultado_profesores_list->fetch_assoc()) {
                                    echo "<option value='" . htmlspecialchars($profesor['id']) . "' data-area='" . htmlspecialchars($profesor['area_academica']) . "'>" . htmlspecialchars($profesor['nombre_completo']) . "</option>";
                                }
                            }
                            echo '</select>';
                            echo '<small class="text-info"><i class="bi bi-lightbulb"></i> Busca tu nombre en la lista y selecciónalo. Tu área se completará automáticamente.</small>';
                        }
                    } else {
                        // ADMIN: Mostrar dropdown normal
                        echo '<select class="form-select rounded-3" name="docente_id" required id="docente_select">';
                        echo '<option value="">-- Seleccione un Docente --</option>';
                        
                        if ($resultado_profesores_list && $resultado_profesores_list->num_rows > 0) {
                            $resultado_profesores_list->data_seek(0); 
                            while($profesor = $resultado_profesores_list->fetch_assoc()) {
                                echo "<option value='" . htmlspecialchars($profesor['id']) . "' data-area='" . htmlspecialchars($profesor['area_academica']) . "'>" . htmlspecialchars($profesor['nombre_completo']) . "</option>";
                            }
                        }
                        echo '</select>';
                        echo '<small class="text-muted">Seleccione el profesor responsable de la actividad</small>';
                    }
                    ?>
                </div>

                <!-- GRADO -->
                <div class="col-6 col-md-3">
                    <label for="grado" class="form-label">Grado:</label>
                    <?php 
                    // Detectar si es docente de aula y extraer grado
                    $grado_auto = '';
                    $es_docente_aula = false;
                    
                    if ($user_role === 'profesor' && !empty($area_profesor)) {
                        // Detectar patrón "Docente X° Y"
                        if (preg_match('/^Docente\s+(\d+)°\s+([A-E])$/i', $area_profesor, $matches)) {
                            $es_docente_aula = true;
                            $grado_auto = $matches[1] . '°';
                        }
                    }
                    
                    if ($user_role === 'profesor' && $es_docente_aula): ?>
                        <!-- Docente de aula: grado automático -->
                        <input type="text" class="form-control rounded-3" name="grado" required readonly 
                               value="<?php echo htmlspecialchars($grado_auto); ?>" 
                               style="background-color: #e8f5e8; border-color: #28a745;">
                        <small class="text-success"><i class="bi bi-check-circle"></i> Grado asignado automáticamente</small>
                    <?php else: ?>
                        <!-- Otros profesores: selector manual -->
                        <select class="form-select rounded-3" name="grado" required id="grado_select">
                            <option value="">-- Seleccione --</option>
                            <option value="1°">1° Grado</option>
                            <option value="2°">2° Grado</option>
                            <option value="3°">3° Grado</option>
                            <option value="4°">4° Grado</option>
                            <option value="5°">5° Grado</option>
                            <option value="6°">6° Grado</option>
                        </select>
                        <small class="text-muted" id="grado_help_text">
                            <?php if ($user_role === 'profesor'): ?>
                                Selecciona el grado del aula que llevarás
                            <?php else: ?>
                                Seleccione primero un profesor
                            <?php endif; ?>
                        </small>
                    <?php endif; ?>
                </div>

                <!-- SECCIÓN -->
                <div class="col-6 col-md-3">
                    <label for="seccion" class="form-label">Sección:</label>
                    <?php 
                    // Usar las mismas variables del grado
                    $seccion_auto = '';
                    if ($es_docente_aula && isset($matches[2])) {
                        $seccion_auto = $matches[2];
                    }
                    
                    if ($user_role === 'profesor' && $es_docente_aula): ?>
                        <!-- Docente de aula: sección automática -->
                        <input type="text" class="form-control rounded-3" name="seccion" required readonly 
                               value="<?php echo htmlspecialchars($seccion_auto); ?>" 
                               style="background-color: #e8f5e8; border-color: #28a745;">
                        <small class="text-success"><i class="bi bi-check-circle"></i> Sección asignada automáticamente</small>
                    <?php else: ?>
                        <!-- Otros profesores: selector manual -->
                        <select class="form-select rounded-3" name="seccion" required id="seccion_select">
                            <option value="">-- Seleccione --</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                        </select>
                        <small class="text-muted" id="seccion_help_text">
                            <?php if ($user_role === 'profesor'): ?>
                                Selecciona la sección del aula que llevarás
                            <?php else: ?>
                                Seleccione primero un profesor
                            <?php endif; ?>
                        </small>
                    <?php endif; ?>
                </div>

                <!-- FECHA -->
                <div class="col-12 col-md-4">
                    <label for="fecha" class="form-label">Fecha:</label>
                    <input type="date" class="form-control rounded-3" name="fecha" required value="<?php echo date('Y-m-d'); ?>" readonly>
                </div>

                <!-- HORA INGRESO -->
                <div class="col-6 col-md-4">
                    <label for="hora_ingreso" class="form-label">Hora de Ingreso:</label>
                    <input type="time" class="form-control rounded-3" name="hora_ingreso" required readonly 
                           value="<?php echo date('H:i'); ?>" style="background-color: #f8f9fa;">
                    <small class="text-muted">Hora automática del sistema</small>
                </div>

                <!-- HORA SALIDA -->
                <div class="col-6 col-md-4">
                    <label for="hora_salida" class="form-label">Hora de Salida:</label>
                    <input type="time" class="form-control rounded-3" name="hora_salida" required>
                </div>

                <!-- ÁREA CURRICULAR -->
                <div class="col-12 col-md-6">
                    <label for="area" class="form-label">Área Curricular:</label>
                    <?php 
                    // SOLUCIÓN MEJORADA: Mostrar área automática o campo que se completa
                    if ($user_role === 'profesor' && !empty($area_profesor)) {
                        // PROFESOR CON ÁREA ENCONTRADA: Mostrar automáticamente
                        echo '<div class="alert alert-success d-flex align-items-center mb-2">';
                        echo '<i class="bi bi-bookmark-check-fill me-2"></i>';
                        echo '<strong>' . htmlspecialchars($area_profesor) . '</strong>';
                        echo '</div>';
                        echo '<input type="hidden" name="area" value="' . htmlspecialchars($area_profesor) . '">';
                        echo '<small class="text-success"><i class="bi bi-check-circle"></i> Área asignada según tu registro</small>';
                    } else if ($user_role === 'profesor') {
                        // PROFESOR SIN ÁREA ENCONTRADA: Campo que se completa automáticamente
                        echo '<input type="text" class="form-control rounded-3" name="area" required id="area_automatica" readonly placeholder="Se completará automáticamente al seleccionar tu nombre">';
                        echo '<small class="text-info"><i class="bi bi-magic"></i> Se completará automáticamente cuando selecciones tu nombre arriba</small>';
                    } else {
                        // ADMIN: Campo manual
                        echo '<input type="text" class="form-control rounded-3" name="area" required placeholder="Ej: Matemática, Comunicación, Ciencias, etc.">';
                        echo '<small class="text-muted">Ingrese el área curricular de la actividad</small>';
                    }
                    ?>
                </div>

                <!-- RECURSOS TIC -->
                <div class="col-12 col-md-6">
                    <label for="recurso_tic" class="form-label">Recursos TIC Utilizados:</label>
                    <div class="border rounded-3 p-3" style="background-color: #f8f9fa;">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Computadoras" id="tic_computadoras">
                                    <label class="form-check-label" for="tic_computadoras">
                                        <i class="bi bi-laptop me-1"></i> Computadoras
                                    </label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Proyector" id="tic_proyector">
                                    <label class="form-check-label" for="tic_proyector">
                                        <i class="bi bi-projector me-1"></i> Proyector
                                    </label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Tablets" id="tic_tablets">
                                    <label class="form-check-label" for="tic_tablets">
                                        <i class="bi bi-tablet me-1"></i> Tablets
                                    </label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Pizarra Digital" id="tic_pizarra">
                                    <label class="form-check-label" for="tic_pizarra">
                                        <i class="bi bi-display me-1"></i> Pizarra Digital
                                    </label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Internet" id="tic_internet">
                                    <label class="form-check-label" for="tic_internet">
                                        <i class="bi bi-wifi me-1"></i> Internet
                                    </label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Software Educativo" id="tic_software">
                                    <label class="form-check-label" for="tic_software">
                                        <i class="bi bi-app me-1"></i> Software Educativo
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="recurso_tic[]" value="Plataformas Virtuales" id="tic_plataformas">
                                    <label class="form-check-label" for="tic_plataformas">
                                        <i class="bi bi-cloud me-1"></i> Plataformas Virtuales
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <small class="text-success"><i class="bi bi-check-square me-1"></i><strong>Marca todos los recursos que utilizaste</strong> - Puedes seleccionar varios</small>
                </div>

                <!-- CANTIDAD DE ALUMNOS -->
                <div class="col-12 col-md-6">
                    <label for="alumnos_ingresados" class="form-label">Cantidad de Alumnos:</label>
                    <input type="number" class="form-control rounded-3" name="alumnos_ingresados" required min="1" max="50">
                </div>

                <!-- DESCRIPCIÓN DE ACTIVIDAD -->
                <div class="col-12">
                    <label for="actividad" class="form-label">¿Qué se realizó en el Aula AIP?</label>
                    <textarea class="form-control rounded-3" name="actividad" rows="4" required 
                              placeholder="Ej: Clase de ofimática con 20 alumnos de 5to. Uso de proyectores y 10 computadoras."></textarea>
                </div>

                <!-- BOTÓN ENVIAR -->
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-info btn-lg">
                        <i class="bi bi-check-lg"></i> Registrar Actividad AIP
                    </button>
                </div>

            </div>
        </form>
    </div>
</div>

<script>
// JavaScript para completar automáticamente el área, grado y sección
$(document).ready(function() {
    // Datos de profesores con sus áreas para detección de docentes de aula
    const profesoresData = {
        <?php 
        if ($resultado_profesores_list) {
            $resultado_profesores_list->data_seek(0);
            $profesores_js = [];
            while($profesor = $resultado_profesores_list->fetch_assoc()) {
                $area_prof = $profesor['area_academica'];
                
                // Detectar si es docente de aula
                $grado_js = '';
                $seccion_js = '';
                $es_docente_aula_js = 'false';
                
                if (preg_match('/^Docente\s+(\d+)°\s+([A-E])$/i', $area_prof, $matches_js)) {
                    $es_docente_aula_js = 'true';
                    $grado_js = $matches_js[1] . '°';
                    $seccion_js = $matches_js[2];
                }
                
                $profesores_js[] = $profesor['id'] . ": {
                    area: '" . addslashes($area_prof) . "', 
                    esDocenteAula: " . $es_docente_aula_js . ",
                    grado: '" . $grado_js . "',
                    seccion: '" . $seccion_js . "'
                }";
            }
            echo implode(', ', $profesores_js);
        }
        ?>
    };
    
    // Cuando cambie la selección del docente
    $('#docente_select').on('change', function() {
        const selectedOption = $(this).find('option:selected');
        const docenteId = $(this).val();
        const areaDocente = selectedOption.data('area');
        const areaInput = $('#area_automatica');
        const gradoSelect = $('#grado_select');
        const seccionSelect = $('#seccion_select');
        const gradoHelpText = $('#grado_help_text');
        const seccionHelpText = $('#seccion_help_text');
        
        // Completar área automáticamente (para profesores)
        if (areaInput.length && areaDocente) {
            areaInput.val(areaDocente);
            areaInput.removeClass('is-invalid').addClass('is-valid');
            
            const smallText = areaInput.next('small');
            smallText.html('<i class="bi bi-check-circle text-success"></i> Área completada automáticamente: <strong>' + areaDocente + '</strong>');
            smallText.removeClass('text-info').addClass('text-success');
        }
        
        // Manejar grado y sección para admin
        if (docenteId && profesoresData[docenteId]) {
            const profesor = profesoresData[docenteId];
            
            if (profesor.esDocenteAula) {
                // Es docente de aula: auto-llenar y bloquear
                if (gradoSelect.length) {
                    gradoSelect.val(profesor.grado);
                    gradoSelect.prop('disabled', true);
                    gradoSelect.css({
                        'background-color': '#e8f5e8',
                        'border-color': '#28a745'
                    });
                    gradoHelpText.html('<i class="bi bi-check-circle text-success"></i> Grado asignado automáticamente');
                    gradoHelpText.removeClass('text-muted').addClass('text-success');
                }
                
                if (seccionSelect.length) {
                    seccionSelect.val(profesor.seccion);
                    seccionSelect.prop('disabled', true);
                    seccionSelect.css({
                        'background-color': '#e8f5e8',
                        'border-color': '#28a745'
                    });
                    seccionHelpText.html('<i class="bi bi-check-circle text-success"></i> Sección asignada automáticamente');
                    seccionHelpText.removeClass('text-muted').addClass('text-success');
                }
            } else {
                // No es docente de aula: habilitar selección manual
                if (gradoSelect.length) {
                    gradoSelect.val('');
                    gradoSelect.prop('disabled', false);
                    gradoSelect.css({
                        'background-color': '',
                        'border-color': ''
                    });
                    gradoHelpText.html('Seleccione el grado del aula');
                    gradoHelpText.removeClass('text-success').addClass('text-muted');
                }
                
                if (seccionSelect.length) {
                    seccionSelect.val('');
                    seccionSelect.prop('disabled', false);
                    seccionSelect.css({
                        'background-color': '',
                        'border-color': ''
                    });
                    seccionHelpText.html('Seleccione la sección del aula');
                    seccionHelpText.removeClass('text-success').addClass('text-muted');
                }
            }
        } else {
            // No hay profesor seleccionado: resetear
            if (gradoSelect.length) {
                gradoSelect.val('');
                gradoSelect.prop('disabled', false);
                gradoSelect.css({'background-color': '', 'border-color': ''});
                gradoHelpText.html('Seleccione primero un profesor');
                gradoHelpText.removeClass('text-success').addClass('text-muted');
            }
            
            if (seccionSelect.length) {
                seccionSelect.val('');
                seccionSelect.prop('disabled', false);
                seccionSelect.css({'background-color': '', 'border-color': ''});
                seccionHelpText.html('Seleccione primero un profesor');
                seccionHelpText.removeClass('text-success').addClass('text-muted');
            }
        }
    });
    
    // Validación de recursos TIC - al menos uno debe estar seleccionado
    $('#formRegistroAIP').on('submit', function(e) {
        const recursosSeleccionados = $('input[name="recurso_tic[]"]:checked').length;
        
        if (recursosSeleccionados === 0) {
            e.preventDefault();
            
            // Mostrar alerta
            Swal.fire({
                title: '¡Selecciona recursos TIC!',
                text: 'Debes marcar al menos un recurso TIC que utilizaste en la actividad.',
                icon: 'warning',
                confirmButtonColor: '#17a2b8',
                confirmButtonText: 'Entendido'
            });
            
            // Resaltar la sección de recursos TIC
            const recursosTicDiv = $('input[name="recurso_tic[]"]').closest('.col-12');
            recursosTicDiv.addClass('border-danger');
            setTimeout(() => {
                recursosTicDiv.removeClass('border-danger');
            }, 3000);
            
            return false;
        }
        
        // Antes de enviar, habilitar campos deshabilitados para que se envíen
        $('#grado_select, #seccion_select').prop('disabled', false);
    });
    
    // Quitar resaltado cuando seleccionen un recurso
    $('input[name="recurso_tic[]"]').on('change', function() {
        const recursosSeleccionados = $('input[name="recurso_tic[]"]:checked').length;
        const recursosTicDiv = $(this).closest('.col-12');
        
        if (recursosSeleccionados > 0) {
            recursosTicDiv.removeClass('border-danger');
        }
    });
});
</script>