<?php

// Configurar e iniciar sesión
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Destruir la sesión
function destruirSesion() {

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        unset($params['lifetime']);
        $params['expires'] = time() - 3600;

        setcookie(session_name(), '', $params);
    }

    session_destroy();
}

// Finalizar sesión y redirigir
function finalizarSesion($rutaLogin, $motivo) {

    destruirSesion();

    header('Location: ' . $rutaLogin . '?error=' . urlencode($motivo), true, 303);
    exit;
}

// Validar sesión del usuario
function verificarSesion($rutaLogin, $rolRequerido = null) {

    header('Cache-Control: no-store');

    // Comprobar si existe una sesión
    if (empty($_SESSION['id_usuario'])) {
        finalizarSesion($rutaLogin, 'acceso_denegado');
    }

    // Tiempo máximo de inactividad: 30 minutos
    if (time() - ($_SESSION['ultima_actividad'] ?? 0) >= 1800) {
        finalizarSesion($rutaLogin, 'sesion_expirada');
    }

    global $conexion;

    require_once __DIR__ . '/../config/conexion.php';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $idUsuario = (int) $_SESSION['id_usuario'];

    try {

        // Consultar datos del usuario
        $sql = "SELECT nombre_completo, correo, rol, activo, contrasena_hash
                FROM usuarios WHERE id_usuario = ? LIMIT 1";

        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);

        $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        mysqli_stmt_close($stmt);

        // Comprobar que el usuario siga activo
        if (!$usuario || (int) $usuario['activo'] !== 1) {
            finalizarSesion($rutaLogin, 'usuario_inactivo');
        }

        // Comprobar si cambió la contraseña
        $firmaActual = hash('sha256', $usuario['contrasena_hash'] ?? '');
        $firmaSesion = $_SESSION['firma_contrasena'] ?? '';

        if (!is_string($firmaSesion) || !hash_equals($firmaSesion, $firmaActual)) {
            finalizarSesion($rutaLogin, 'sesion_expirada');
        }

        // Actualizar datos de sesión
        $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
        $_SESSION['correo'] = $usuario['correo'];
        $_SESSION['rol'] = $usuario['rol'];

        // Validar permisos
        if ($rolRequerido !== null && $_SESSION['rol'] !== $rolRequerido) {
            http_response_code(403);
            exit('No tienes permiso para acceder a esta página.');
        }

        // Actualizar última actividad
        $_SESSION['ultima_actividad'] = time();

    } catch (RuntimeException $e) {

        error_log('Error de sesión: ' . $e->getMessage());

        http_response_code(500);
        exit('No fue posible validar la sesión.');
    }
}