# 🏫 Sistema de Gestión AIP - I.E. José Leonardo Ortiz

Sistema web para la gestión del **Aula de Innovación Pedagógica (AIP)** de la Institución Educativa José Leonardo Ortiz, Chiclayo - Perú.

---

## 📋 Descripción

Este sistema permite registrar, gestionar y reportar el uso del Aula de Innovación Pedagógica por parte de los docentes. Incluye una página web institucional del colegio integrada como punto de entrada público.

---

## 🚀 Tecnologías Utilizadas

| Tecnología | Versión | Uso |
|-----------|---------|-----|
| PHP | 8.0+ | Backend y lógica del servidor |
| MySQL / MariaDB | 10.4+ | Base de datos |
| Bootstrap | 5.3.3 | Diseño y componentes UI |
| Bootstrap Icons | 1.11.3 | Iconografía del sistema |
| jQuery | 3.7.1 | Manipulación del DOM y AJAX |
| DataTables | 2.0.7 | Tablas interactivas con búsqueda y paginación |
| Chart.js | 4.4.3 | Gráficos del dashboard |
| SweetAlert2 | 11 | Alertas y confirmaciones |
| Font Awesome | 6.4.0 | Iconos de la página web |
| EmailJS | 4 | Envío de formulario de contacto |
| MiAPI Cloud | v1 | Consulta de datos RENIEC por DNI |
| XAMPP | - | Servidor local de desarrollo |

---

## 📁 Estructura del Proyecto

```
registro-docentes/
│
├── index.html                  # Página web pública del colegio (punto de entrada)
├── login.php                   # Formulario de inicio de sesión
├── dashboard.php               # Panel principal del sistema (requiere login)
├── view_controller.php         # Controlador de vistas del dashboard
├── formulario_registrar_docente.php  # Formulario de registro de docentes
├── formulario_aip_corregido.php      # Formulario de registro de actividades AIP
├── reportes_docentes.php       # Módulo de reporte individual
├── reportes_aip.php            # Módulo de reportes AIP
│
├── acciones/                   # Lógica de negocio (CRUD)
│   ├── validar.php             # Autenticación de usuarios
│   ├── guardar.php             # Registrar nuevo docente
│   ├── actualizar.php          # Actualizar datos de docente
│   ├── eliminar.php            # Eliminar docente
│   ├── guardar_aip.php         # Registrar actividad AIP
│   ├── actualizar_aip.php      # Actualizar actividad AIP
│   ├── eliminar_aip.php        # Eliminar actividad AIP
│   ├── guardar_usuario.php     # Crear usuario
│   ├── actualizar_usuario.php  # Actualizar usuario
│   ├── eliminar_usuario.php    # Eliminar usuario
│   ├── consultar_reniec.php    # Consulta API MiAPI Cloud (⚠️ contiene token)
│   ├── exportar_aip.php        # Exportar registros AIP a Excel
│   ├── exportar_listado_aip.php        # Exportar listado AIP a Excel
│   ├── exportar_reporte_individual.php # Exportar reporte individual a Excel
│   ├── pdf_directo_con_logo.php        # Generar PDF de registro AIP
│   ├── pdf_reporte_individual.php      # Generar PDF de reporte individual
│   └── logout.php              # Cerrar sesión
│
├── modales/                    # Formularios de edición en modal
│   ├── modal_editar.php        # Editar datos de docente
│   ├── modal_editar_aip.php    # Editar registro AIP
│   ├── modal_editar_usuario.php # Editar usuario
│   └── modal_ver_registro.php  # Ver detalle de registro AIP
│
├── config/
│   ├── conexion.php            # Configuración de BD (⚠️ contiene credenciales)
│   └── conexion.example.php    # Plantilla de configuración de BD
│
├── css/
│   ├── style.css               # Estilos principales del sistema
│   └── index-custom.css        # Estilos adicionales del dashboard
│
├── assets/
│   ├── logo-colegio.png        # Logo oficial del colegio
│   └── banner-65.jpg           # Banner 65 años (fondo del login)
│
├── paginaweb/                  # Página web pública del colegio
│   ├── index.html              # HTML de la página web
│   ├── styles.css              # Estilos de la página web
│   ├── script.js               # JavaScript de la página web
│   └── images/                 # Imágenes de la página web
│
└── sql/
    └── aip_bd.sql              # Estructura de la base de datos
```

---

## ⚙️ Instalación y Configuración

### Requisitos previos
- XAMPP (Apache + MySQL + PHP 8.0+)
- Navegador web moderno

### Pasos de instalación

**1. Clonar el repositorio**
```bash
git clone https://github.com/TU_USUARIO/registro-docentes.git
```
Colocar la carpeta en: `C:\xampp\htdocs\registro-docentes`

**2. Configurar la base de datos**
- Abrir phpMyAdmin: `http://localhost/phpmyadmin`
- Crear una base de datos llamada `aip_bd`
- Importar el archivo `sql/aip_bd.sql`

**3. Importar la base de datos**
- Abrir phpMyAdmin: `http://localhost/phpmyadmin`
- Crear una base de datos llamada `aip_bd`
- Importar el archivo `sql/aip_bd.sql`

**4. Acceder al sistema**
```
http://localhost/registro-docentes
```

---

## 👥 Roles y Permisos

| Funcionalidad | Admin | Profesor |
|--------------|-------|---------|
| Ver Dashboard | ✅ | ❌ |
| Gestionar Docentes (CRUD) | ✅ | ❌ |
| Registrar Actividad AIP | ✅ | ✅ |
| Ver sus propias actividades | ✅ | ✅ |
| Ver todas las actividades | ✅ | ❌ |
| Editar/Eliminar actividades | ✅ | ❌ |
| Reporte Individual | ✅ | ❌ |
| Gestión de Usuarios | ✅ | ❌ |
| Exportar Excel/PDF | ✅ | ✅ |

---

## 🔐 Credenciales por defecto

### Rol Administrador
```
Usuario:    admin
Contraseña: senati2025
```

### Rol Profesor (cuenta de prueba)
```
Usuario:    Salome Terrones
Contraseña: 123
```

> ⚠️ Cambiar las contraseñas en producción.

---

## ✨ Funcionalidades Principales

### 📊 Dashboard (Admin)
- Widgets con métricas: total de docentes, actividades del día, usuarios
- Gráfico de Top 5 docentes más activos (Chart.js)
- Tabla de alertas: docentes sin registro en el AIP por más de 30 días

### 👨‍🏫 Gestión de Docentes
- Registro de docentes con autocompletado vía API RENIEC (MiAPI Cloud)
- Los datos de nombres y DNI se obtienen automáticamente ingresando el DNI
- Edición de datos institucionales (área, teléfono, correo)
- Eliminación con confirmación

### 📅 Registro de Actividades AIP
- Formulario completo: grado, sección, área, recursos TIC, horario, alumnos, actividad
- Vista diferenciada según rol (admin ve todo, profesor ve solo lo suyo)
- Exportación a Excel del listado

### 📈 Reportes
- Reporte individual por docente con métricas de uso
- Exportación a Excel (CSV) y PDF con formato institucional

### 👤 Gestión de Usuarios
- Crear, editar y eliminar cuentas de usuarios
- Roles: `admin` y `profesor`
- Login insensible a tildes y mayúsculas

### 🌐 Página Web Institucional
- Diseño moderno con secciones: Inicio, Nosotros, Servicios, Galería, Contacto
- Carrusel de imágenes automático
- Formulario de contacto con EmailJS
- Mapa de ubicación embebido
- Botón flotante de WhatsApp
- Botón "Iniciar Sesión" que conecta con el sistema

---

## 🗄️ Estructura de la Base de Datos

### Tabla `profesores`
| Campo | Tipo | Descripción |
|-------|------|-------------|
| id | INT | Clave primaria |
| nombres | VARCHAR(100) | Nombres del docente |
| apellido_paterno | VARCHAR(50) | Apellido paterno |
| apellido_materno | VARCHAR(50) | Apellido materno |
| nombre_completo | VARCHAR(200) | Campo virtual (generado automáticamente) |
| dni | VARCHAR(15) | DNI único |
| area_academica | VARCHAR(100) | Grado o área asignada |
| telefono | VARCHAR(20) | Teléfono (opcional) |
| correo_electronico | VARCHAR(100) | Correo (opcional) |
| fecha_registro | TIMESTAMP | Fecha de registro automática |

### Tabla `registro_aip`
| Campo | Tipo | Descripción |
|-------|------|-------------|
| id | INT | Clave primaria |
| docente_id | INT | FK → profesores.id |
| grado | VARCHAR(10) | Grado educativo |
| seccion | VARCHAR(5) | Sección |
| area | VARCHAR(50) | Área curricular |
| recurso_tic | VARCHAR(100) | Recursos TIC utilizados |
| fecha | DATE | Fecha de uso del AIP |
| hora_ingreso | TIME | Hora de ingreso |
| hora_salida | TIME | Hora de salida |
| alumnos_ingresados | INT | Cantidad de alumnos |
| actividad | TEXT | Descripción de la actividad |
| fecha_registro | TIMESTAMP | Registro automático |

### Tabla `usuarios`
| Campo | Tipo | Descripción |
|-------|------|-------------|
| id | INT | Clave primaria |
| usuario | VARCHAR(50) | Nombre de usuario único |
| password_hash | VARCHAR(255) | Contraseña hasheada con bcrypt |
| rol | VARCHAR(20) | `admin` o `profesor` |

---

## 🔒 Seguridad Implementada

- ✅ Contraseñas hasheadas con `password_hash()` (bcrypt)
- ✅ Prepared statements para prevenir SQL Injection
- ✅ Verificación de sesión en todas las rutas protegidas
- ✅ Control de roles en cada operación CRUD
- ✅ Validación de DNI con expresión regular
- ✅ `htmlspecialchars()` para prevenir XSS
- ✅ Token de API protegido (no se sube al repositorio)

---



---

## 👨‍💻 Desarrollado por

**[Hector Recoba]**  
Prácticas profesionales - I.E. José Leonardo Ortiz, Chiclayo, Perú  
2026

---

## 📄 Licencia

Este proyecto fue desarrollado con fines educativos para la Institución Educativa José Leonardo Ortiz.
