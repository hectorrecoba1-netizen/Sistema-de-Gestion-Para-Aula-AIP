<?php
// ARCHIVO: view_controller.php

if ($current_tab == 'dashboard' && $is_admin): ?>
    
    <div class="card shadow border-secondary card-hover fade-in-up">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0"><i class="bi bi-speedometer2 me-2"></i> Resumen Rápido y Estadísticas</h5>
        </div>
        <div class="card-body">
            
            <div class="row mb-4">
                <!-- Widget 1: Docentes -->
                <div class="col-md-3 mb-3 mb-md-0">
                    <div class="card widget-modern bg-gradient-primary text-white h-100 overflow-hidden border-0 card-hover fade-in-up delay-1">
                        <div class="card-body position-relative">
                            <div class="widget-icon">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <div class="position-relative z-2">
                                <h6 class="opacity-75 mb-2 text-uppercase small fw-bold">Docentes</h6>
                                <h2 class="fw-bold mb-0 display-6"><?php echo $total_global_profesores; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Widget 2: Actividades Hoy -->
                <div class="col-md-3 mb-3 mb-md-0">
                    <div class="card widget-modern bg-gradient-info text-white h-100 overflow-hidden border-0 card-hover fade-in-up delay-2">
                        <div class="card-body position-relative">
                            <div class="widget-icon">
                                <i class="bi bi-calendar-check-fill"></i>
                            </div>
                            <div class="position-relative z-2">
                                <h6 class="opacity-75 mb-2 text-uppercase small fw-bold">Actividades Hoy</h6>
                                <h2 class="fw-bold mb-0 display-6"><?php echo $aip_hoy; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- Widget 4: Usuarios -->
                <div class="col-md-3">
                    <div class="card widget-modern bg-gradient-dark text-white h-100 overflow-hidden border-0 card-hover fade-in-up delay-4">
                        <div class="card-body position-relative">
                            <div class="widget-icon">
                                <i class="bi bi-person-badge-fill"></i>
                            </div>
                            <div class="position-relative z-2">
                                <h6 class="opacity-75 mb-2 text-uppercase small fw-bold">Usuarios</h6>
                                <h2 class="fw-bold mb-0 display-6"><?php echo $total_usuarios; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Col-md-8: Alerta de Inactividad -->
                <div class="col-md-8 mb-4">
                    <div class="card shadow-sm border-start border-5 border-danger h-100 card-hover fade-in-up delay-2">
                        <div class="card-header bg-white text-danger fw-bold border-bottom-0 pt-3">
                            <i class="bi bi-bell-fill me-2"></i> Docentes sin Registro en el AIP (más de <?php echo $dias_alerta; ?> días)
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-modern mb-0 small align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Docente</th>
                                            <th>Área</th>
                                            <th class="text-center">Días Inactivo</th>
                                            <th class="text-center">Último Uso</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($docentes_inactivos)): ?>
                                            <?php foreach ($docentes_inactivos as $docente): ?>
                                            <tr>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($docente['nombre_completo']); ?></td>
                                                <td class="text-muted"><?php echo htmlspecialchars($docente['area_academica']); ?></td>
                                                <td class="text-center">
                                                    <?php 
                                                        if ($docente['dias_inactivo'] === null) {
                                                            echo '<span class="badge bg-danger rounded-pill">Nunca</span>';
                                                        } else {
                                                            echo '<span class="badge bg-warning text-dark rounded-pill">' . htmlspecialchars($docente['dias_inactivo']) . ' días</span>';
                                                        }
                                                    ?>
                                                </td>
                                                <td class="text-center text-muted">
                                                    <?php 
                                                        if ($docente['ultima_fecha_aip']) {
                                                            echo date('d/m/Y', strtotime($docente['ultima_fecha_aip']));
                                                        } else {
                                                            echo '-';
                                                        }
                                                    ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-success fw-bold">
                                                    <i class="bi bi-check-circle-fill me-2"></i> Todos los docentes han usado el AIP recientemente.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Col-md-4: Top Docentes -->
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm border-0 card-hover fade-in-up delay-3">
                        <div class="card-header bg-light fw-bold text-center">Top 5 Docentes Más Activos</div>
                        <div class="card-body d-flex align-items-center justify-content-center p-4">
                            <div style="width: 100%; max-width: 300px;">
                                <canvas id="chartTopDocentes"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>

        </div>
    </div>

    <script>
    window.dashboardData = {
        topDocentes: <?php echo json_encode($datos_top_docentes); ?>
    };
    </script>
    
<?php elseif ($current_tab == 'listado'): ?>

    <div class="card shadow border-primary card-hover fade-in-up">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Listado Completo de Docentes</h5>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive p-3">
                <table class="table table-striped table-hover table-modern mb-0" id="tabla-profesores"> 
                    <thead class="table-dark">
                        <tr><th>ID</th><th>Nombre Completo</th><th>DNI</th><th>Grado/Área Asignada</th><th>Correo Electrónico</th><th>Teléfono</th><th style="width: 150px;">Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($resultado->num_rows > 0) {
                            while($fila = $resultado->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($fila['id']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['nombre_completo']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['dni']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['area_academica']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['correo_electronico']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['telefono']) . "</td>";
                                echo "<td>
                                        <a href='#' class='btn btn-sm btn-warning me-2 btn-cargar-modal' data-id='" . htmlspecialchars($fila['id']) . "' title='Editar'><i class='bi bi-pencil-square'></i></a>
                                        <a href='acciones/eliminar.php?id=" . htmlspecialchars($fila['id']) . "' class='btn btn-sm btn-danger btn-eliminar' title='Eliminar'><i class='bi bi-trash'></i></a>
                                    </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4'>No hay profesores registrados aún.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
<?php elseif ($current_tab == 'registrar'): ?>

    <?php include('formulario_registrar_docente.php'); ?>

<?php elseif ($current_tab == 'usuarios' && $is_admin): ?>

    <div class="card shadow border-dark card-hover fade-in-up">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-people-fill"></i> Gestión de Cuentas de Usuarios</h5>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
                <i class="bi bi-plus-circle-fill"></i> Crear Nuevo Usuario
            </button>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover table-modern mb-0">
                    <thead class="table-primary">
                        <tr><th>ID</th><th>Usuario</th><th>Rol</th><th style="width: 120px;">Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($resultado_usuarios->num_rows > 0) {
                            while($fila_user = $resultado_usuarios->fetch_assoc()) {
                                $es_admin_original = ($fila_user['id'] == 1); 
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($fila_user['id']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila_user['usuario']) . "</td>";
                                echo "<td><span class='badge bg-" . ($fila_user['rol'] == 'admin' ? 'danger' : 'success') . "'>" . ucfirst(htmlspecialchars($fila_user['rol'])) . "</span></td>";
                                echo "<td>
                                        <a href='#' class='btn btn-sm btn-warning me-1 btn-cargar-modal-user' data-id='" . htmlspecialchars($fila_user['id']) . "' title='Editar'><i class='bi bi-pencil-square'></i></a>";
                                if (!$es_admin_original) {
                                    echo "<a href='acciones/eliminar_usuario.php?id=" . htmlspecialchars($fila_user['id']) . "' class='btn btn-sm btn-danger btn-eliminar-user' title='Eliminar'><i class='bi bi-trash'></i></a>";
                                } else {
                                    echo "<button class='btn btn-sm btn-danger' disabled title='No se puede eliminar la cuenta principal'><i class='bi bi-trash'></i></button>";
                                }
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center py-4'>No hay usuarios registrados aún.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
<?php elseif ($current_tab == 'listado_aip'): ?>

    <div class="card shadow border-info card-hover fade-in-up">
        <div class="card-header bg-info text-white d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <h5 class="mb-0">Historial de Uso del Aula AIP</h5>
            <div class="d-flex flex-column flex-md-row gap-2 w-100 w-md-auto">
                <a href="acciones/exportar_listado_aip.php" class="btn btn-success btn-sm fw-bold">
                    <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
                </a>
                <a href="?view=registrar_aip" class="btn btn-light btn-sm fw-bold">
                    <i class="bi bi-plus-circle-fill"></i> Registrar Nueva
                </a>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive p-3">
                <table class="table table-striped table-hover table-modern mb-0 small listado-aip-table <?php echo ($resultado_aip && $resultado_aip->num_rows > 0) ? '' : 'no-data-table'; ?>" id="tabla-aip">
                    <thead class="table-dark">
                        <tr>
                            <th style="min-width: 90px;">Fecha</th>
                            <th style="min-width: 120px;">Docente</th>
                            <th style="min-width: 80px;">Grado/Sec.</th>
                            <th style="min-width: 100px;">Área</th>
                            <th style="min-width: 90px;">Recurso TIC</th>
                            <th style="min-width: 110px;">Horario</th>
                            <th style="min-width: 60px; text-align: center;">Alumnos</th>
                            <th style="min-width: 150px;">Actividad</th>
                            <th style="min-width: 60px; text-align: center;">Ver</th>
                            <?php if ($is_admin): ?>
                                <th style="width: 100px; text-align: center;">Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($resultado_aip && $resultado_aip->num_rows > 0) {
                            while($fila_aip = $resultado_aip->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td style='white-space: nowrap;'>" . date('d/m/Y', strtotime($fila_aip['fecha'])) . "</td>";
                                echo "<td style='max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;' title='" . htmlspecialchars($fila_aip['nombre_completo']) . "'>" . htmlspecialchars($fila_aip['nombre_completo']) . "</td>";
                                echo "<td style='white-space: nowrap; text-align: center;'>" . htmlspecialchars($fila_aip['grado']) . " \"" . htmlspecialchars($fila_aip['seccion']) . "\"</td>";
                                echo "<td style='max-width: 100px; overflow: hidden; text-overflow: ellipsis;' title='" . htmlspecialchars($fila_aip['area']) . "'>" . htmlspecialchars(substr($fila_aip['area'], 0, 12)) . "</td>";
                                echo "<td style='max-width: 90px; overflow: hidden; text-overflow: ellipsis;' title='" . htmlspecialchars($fila_aip['recurso_tic']) . "'>" . htmlspecialchars(substr($fila_aip['recurso_tic'], 0, 10)) . "</td>";
                                echo "<td style='white-space: nowrap; font-size: 0.8em;'>" . htmlspecialchars($fila_aip['hora_ingreso']) . "<br>" . htmlspecialchars($fila_aip['hora_salida']) . "</td>";
                                echo "<td style='text-align: center; font-weight: bold; min-width: 60px;'>" . htmlspecialchars($fila_aip['alumnos_ingresados']) . "</td>";
                                echo "<td style='max-width: 150px; overflow: hidden; text-overflow: ellipsis;' title='" . htmlspecialchars($fila_aip['actividad']) . "'>" . htmlspecialchars(substr($fila_aip['actividad'], 0, 30)) . "...</td>"; 
                                
                                // COLUMNA VER - Para todos los usuarios
                                echo "<td style='text-align: center;'>";
                                echo "<button class='btn btn-sm btn-info btn-ver-registro' data-id='" . htmlspecialchars($fila_aip['id']) . "' title='Ver registro completo'>";
                                echo "<i class='bi bi-eye'></i>";
                                // Agregar indicador en móviles de que hay más info
                                echo "<span class='d-md-none ms-1' style='font-size: 0.7rem;'>+</span>";
                                echo "</button>";
                                echo "</td>";
                                
                                // COLUMNA ACCIONES - Solo para admin
                                if ($is_admin) {
                                    echo "<td style='text-align: center;'>";
                                    echo "<a href='#' class='btn btn-sm btn-warning me-1 btn-cargar-modal-aip' data-id='" . htmlspecialchars($fila_aip['id']) . "' title='Editar'><i class='bi bi-pencil-square'></i></a>";
                                    echo "<a href='acciones/eliminar_aip.php?id=" . htmlspecialchars($fila_aip['id']) . "' class='btn btn-sm btn-danger btn-eliminar-aip' title='Eliminar'><i class='bi bi-trash'></i></a>";
                                    echo "</td>";
                                }
                                
                                echo "</tr>";
                            }
                        } else {
                            // Mensaje amigable cuando no hay registros
                            $colspan = $is_admin ? 10 : 9;
                            echo "<tr class='no-data-row'>";
                            echo "<td colspan='$colspan' class='text-center py-5' style='border: none;'>";
                            echo "<div class='text-muted'>";
                            echo "<i class='bi bi-calendar-plus fs-1 d-block mb-3 text-primary'></i>";
                            echo "<h5 class='mb-2'>¡Comienza registrando tu primera actividad!</h5>";
                            echo "<p class='mb-3'>Aún no tienes actividades registradas en el Aula de Innovación Pedagógica.</p>";
                            echo "<a href='?view=registrar_aip' class='btn btn-primary btn-lg'>";
                            echo "<i class='bi bi-plus-circle'></i> Registrar Primera Actividad";
                            echo "</a>";
                            echo "</div>";
                            echo "</td>";
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($current_tab == 'registrar_aip'): ?>

    <?php include('formulario_aip_corregido.php'); ?>

<?php elseif ($current_tab == 'reportes' && $is_admin): ?>

    <?php 
    $resultado_profesores_list->data_seek(0);
    // **Asegúrate de que este archivo exista**
    include('reportes_aip.php'); 
    ?>

<?php elseif ($current_tab == 'reportes_docentes' && $is_admin): ?>

    <?php include('reportes_docentes.php'); ?>

<?php endif; ?>

