<?php
// ===================================================================
// FORMULARIO DE REGISTRO DE DOCENTE CON API RENIEC
// ===================================================================
?>

<div class="card shadow border-success card-hover fade-in-up">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-person-plus"></i> Registrar Nuevo Docente</h5>
    </div>
    <div class="card-body">
        
        <!-- PASO 1: Consultar RENIEC -->
        <div class="card border-info mb-4" id="paso1-reniec">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-search"></i> Paso 1: Validar DNI con RENIEC</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="dni_buscar" class="form-label">DNI del Docente:</label>
                        <input type="text" class="form-control form-control-lg" id="dni_buscar" 
                               placeholder="Ingrese 8 dígitos" maxlength="8" pattern="\d{8}">
                        <small class="text-muted">Ingrese el DNI para consultar datos en RENIEC</small>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" class="btn btn-info btn-lg w-100" id="btn-consultar-reniec">
                            <i class="bi bi-search"></i> Consultar 
                        </button>
                    </div>
                </div>
                
                <!-- Mensaje de resultado -->
                <div id="resultado-reniec" class="mt-3" style="display: none;"></div>
            </div>
        </div>
        
        <!-- PASO 2: Formulario completo (oculto hasta validar DNI) -->
        <form action="acciones/guardar.php" method="POST" id="formRegistrarDocente" style="display: none;">
            
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="bi bi-person-check"></i> Paso 2: Completar Datos del Docente</h6>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        
                        <!-- DNI (readonly) -->
                        <div class="col-md-4">
                            <label for="dni" class="form-label">DNI:</label>
                            <input type="text" class="form-control" name="dni" id="dni" readonly required
                                   style="background-color: #e8f5e8; border-color: #28a745;">
                            <small class="text-success"><i class="bi bi-check-circle"></i> Validado con RENIEC</small>
                        </div>
                        
                        <!-- Nombres (readonly) -->
                        <div class="col-md-8">
                            <label for="nombres" class="form-label">Nombres:</label>
                            <input type="text" class="form-control" name="nombres" id="nombres" readonly required
                                   style="background-color: #e8f5e8; border-color: #28a745;">
                            <small class="text-success"><i class="bi bi-check-circle"></i> Desde RENIEC</small>
                        </div>
                        
                        <!-- Apellido Paterno (readonly) -->
                        <div class="col-md-6">
                            <label for="apellido_paterno" class="form-label">Apellido Paterno:</label>
                            <input type="text" class="form-control" name="apellido_paterno" id="apellido_paterno" readonly required
                                   style="background-color: #e8f5e8; border-color: #28a745;">
                            <small class="text-success"><i class="bi bi-check-circle"></i> Desde RENIEC</small>
                        </div>
                        
                        <!-- Apellido Materno (readonly) -->
                        <div class="col-md-6">
                            <label for="apellido_materno" class="form-label">Apellido Materno:</label>
                            <input type="text" class="form-control" name="apellido_materno" id="apellido_materno" readonly
                                   style="background-color: #e8f5e8; border-color: #28a745;">
                            <small class="text-success"><i class="bi bi-check-circle"></i> Desde RENIEC (opcional)</small>
                        </div>
                        
                        <div class="col-12">
                            <hr>
                            <h6 class="text-muted"><i class="bi bi-building"></i> Datos Institucionales (Completar manualmente)</h6>
                        </div>
                        
                        <!-- Grado/Área Asignada -->
                        <div class="col-md-6">
                            <label for="area_academica" class="form-label">Grado/Área Asignada: <span class="text-danger">*</span></label>
                            <input type="text" class="form-control rounded-3" name="area_academica" id="area_academica" required
                                   placeholder="Ej: Docente 1° A, Educación Física, AIP">
                            <small class="text-muted">Escribe el grado o área que el docente tendrá a cargo</small>
                        </div>
                        
                        <!-- Teléfono -->
                        <div class="col-md-6">
                            <label for="telefono" class="form-label">Teléfono (Opcional):</label>
                            <input type="text" class="form-control rounded-3" name="telefono" id="telefono" 
                                   placeholder="Ej: 942380243" maxlength="15">
                        </div>
                        
                        <!-- Correo Electrónico -->
                        <div class="col-md-6">
                            <label for="correo_electronico" class="form-label">Correo Electrónico (Opcional):</label>
                            <input type="email" class="form-control rounded-3" name="correo_electronico" id="correo_electronico" 
                                   placeholder="Ej: docente@edu.pe">
                        </div>
                        
                    </div>
                </div>
            </div>
            
            <div class="mt-4 text-end">
                <button type="button" class="btn btn-secondary btn-lg me-2" id="btn-cancelar">
                    <i class="bi bi-x-circle"></i> Cancelar
                </button>
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-lg"></i> Guardar Docente
                </button>
            </div>
            
        </form>
        
    </div>
</div>

<script>
$(document).ready(function() {
    
    // Botón Consultar RENIEC
    $('#btn-consultar-reniec').on('click', function() {
        const dni = $('#dni_buscar').val().trim();
        const $btn = $(this);
        const $resultado = $('#resultado-reniec');
        
        // Validar DNI
        if (dni.length !== 8 || !/^\d{8}$/.test(dni)) {
            Swal.fire({
                icon: 'warning',
                title: 'DNI inválido',
                text: 'El DNI debe tener exactamente 8 dígitos numéricos'
            });
            return;
        }
        
        // Deshabilitar botón y mostrar loading
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Consultando...');
        $resultado.hide();
        
        // Llamada AJAX
        $.ajax({
            url: 'acciones/consultar_reniec.php',
            type: 'POST',
            data: { dni: dni },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Éxito: Mostrar datos y habilitar formulario
                    $resultado.html(`
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <strong>¡DNI Validado!</strong><br>
                            <strong>Nombre completo:</strong> ${response.data.nombre_completo}
                        </div>
                    `).show();
                    
                    // Llenar campos del formulario
                    $('#dni').val(response.data.dni);
                    $('#nombres').val(response.data.nombres);
                    $('#apellido_paterno').val(response.data.apellido_paterno);
                    $('#apellido_materno').val(response.data.apellido_materno);
                    
                    // Mostrar formulario completo
                    $('#formRegistrarDocente').slideDown();
                    
                    // Scroll suave al formulario
                    $('html, body').animate({
                        scrollTop: $('#formRegistrarDocente').offset().top - 100
                    }, 500);
                    
                } else {
                    // Error
                    let errorHtml = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Error:</strong> ${response.message}
                    `;
                    
                    // Mostrar información de debug si existe
                    if (response.debug) {
                        errorHtml += `<hr><small><strong>Información técnica:</strong><br>`;
                        errorHtml += `<pre>${JSON.stringify(response.debug, null, 2)}</pre>`;
                        errorHtml += `</small>`;
                    }
                    
                    errorHtml += `</div>`;
                    $resultado.html(errorHtml).show();
                }
            },
            error: function() {
                $resultado.html(`
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <strong>Error de conexión:</strong> No se pudo conectar con el servidor
                    </div>
                `).show();
            },
            complete: function() {
                // Rehabilitar botón
                $btn.prop('disabled', false).html('<i class="bi bi-search"></i> Consultar RENIEC');
            }
        });
    });
    
    // Botón Cancelar
    $('#btn-cancelar').on('click', function() {
        Swal.fire({
            title: '¿Cancelar registro?',
            text: 'Se perderán los datos ingresados',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, cancelar',
            cancelButtonText: 'No, continuar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Limpiar formulario y ocultar
                $('#formRegistrarDocente')[0].reset();
                $('#formRegistrarDocente').hide();
                $('#dni_buscar').val('');
                $('#resultado-reniec').hide();
                
                // Scroll al inicio
                $('html, body').animate({
                    scrollTop: $('#paso1-reniec').offset().top - 100
                }, 500);
            }
        });
    });
    
    // Permitir Enter en el campo DNI
    $('#dni_buscar').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $('#btn-consultar-reniec').click();
        }
    });
    
});
</script>
