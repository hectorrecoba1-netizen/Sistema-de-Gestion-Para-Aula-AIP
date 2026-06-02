<?php
// ===================================================================
// ARCHIVO: login.php (INTERFAZ)
// OBJETIVO: Mostrar el formulario de login y recoger errores.
// ===================================================================
session_start();

if (isset($_SESSION['usuario'])) {
    header("Location: dashboard.php");
    exit();
}

$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | I.E. José Leonardo Ortiz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            min-height: 100vh;
            display: flex;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
        }

        /* ── LADO IZQUIERDO: imagen de fondo ── */
        .login-left {
            flex: 1;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            min-height: 100vh;
        }

        /* Imagen como elemento para mejor control */
        .login-left .bg-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center center;
        }

        .login-left::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 1;
            background: linear-gradient(
                to top,
                rgba(10, 25, 70, 0.92) 0%,
                rgba(10, 25, 70, 0.45) 50%,
                rgba(10, 25, 70, 0.15) 100%
            );
        }

        .left-content {
            position: relative;
            z-index: 2;
            color: white;
            padding: 50px;
        }

        .left-content h1 {
            font-size: 2.6rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 14px;
        }

        .left-content h1 span {
            color: #fbbf24;
        }

        .left-content p {
            font-size: 0.95rem;
            color: rgba(255,255,255,0.8);
            max-width: 380px;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .left-social {
            display: flex;
            gap: 14px;
        }

        .left-social a {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
            text-decoration: none;
            transition: all 0.3s;
        }

        .left-social a:hover {
            background: #fbbf24;
            border-color: #fbbf24;
            color: #1a1a2e;
            transform: translateY(-3px);
        }

        /* ── LADO DERECHO: formulario ── */
        .login-right {
            width: 420px;
            min-width: 420px;
            background: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 50px;
            position: relative;
        }

        .login-right .back-link {
            position: absolute;
            top: 25px;
            left: 25px;
            font-size: 0.85rem;
            color: #6c757d;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color 0.2s;
        }

        .login-right .back-link:hover { color: #1e3a8a; }

        .login-right h2 {
            font-size: 1.9rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .login-right .subtitle {
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 35px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.88rem;
            color: #444;
            margin-bottom: 6px;
        }

        .form-control {
            border: 1.5px solid #e1e5eb;
            border-radius: 10px;
            padding: 13px 16px;
            font-size: 0.95rem;
            background: #f8f9fa;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #1e3a8a;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.1);
            background: #fff;
        }

        .form-control::placeholder { color: #adb5bd; }

        .btn-login {
            background: #1e3a8a;
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            padding: 13px;
            width: 100%;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .btn-login:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.3);
            color: white;
        }

        .alert-danger {
            border-radius: 10px;
            border: none;
            background: #fff5f5;
            color: #dc2626;
            border-left: 4px solid #dc2626;
            font-size: 0.9rem;
            padding: 12px 16px;
        }

        .footer-login {
            margin-top: 35px;
            text-align: center;
            font-size: 0.8rem;
            color: #adb5bd;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .login-left { display: none; }
            .login-right {
                width: 100%;
                min-width: unset;
                padding: 50px 30px;
            }
        }
    </style>
</head>
<body>

    <!-- IZQUIERDA -->
    <div class="login-left">
        <img src="assets/banner-65.jpg" alt="Banner JLO" class="bg-image">
        <div class="left-content">
            <h1>Bienvenido al <span>Portal Docente</span></h1>
            <p>Sistema de Gestión del Aula de Innovación Pedagógica — I.E. José Leonardo Ortiz, Chiclayo.</p>
            <div class="left-social">
                <a href="https://www.facebook.com/IE.JoseLeonardoOrtiz.10823" target="_blank" title="Facebook">
                    <i class="bi bi-facebook"></i>
                </a>
                <a href="index.html" title="Ir a la página web">
                    <i class="bi bi-globe"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- DERECHA -->
    <div class="login-right">
        <a href="index.html" class="back-link">
            <i class="bi bi-arrow-left"></i> Volver al inicio
        </a>

        <h2>Iniciar Sesión</h2>
        <p class="subtitle">Ingresa tus credenciales para acceder al sistema</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-4" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                <?php
                if ($error == 'invalido') echo "Usuario o contraseña incorrectos.";
                elseif ($error == 'vacio') echo "Debe ingresar usuario y contraseña.";
                else echo "Ocurrió un error. Intenta nuevamente.";
                ?>
            </div>
        <?php endif; ?>

        <form action="acciones/validar.php" method="POST">
            <div class="mb-3">
                <label for="usuario" class="form-label">
                    <i class="bi bi-person-fill me-1"></i> Usuario
                </label>
                <input type="text" class="form-control" id="usuario" name="usuario"
                       placeholder="Ej: Maria Cieza" required autocomplete="username">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="bi bi-key-fill me-1"></i> Contraseña
                </label>
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="Ingresa tu contraseña" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i> Ingresar al Sistema
            </button>
        </form>

        <div class="footer-login">
            <i class="bi bi-mortarboard-fill me-1"></i>
            I.E. José Leonardo Ortiz &mdash; Sistema de Gestión AIP
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
