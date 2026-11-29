<?php

require_once __DIR__ . '/../Login/sesion.php';

verificarSesion('../Login/login.php');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$idUsuario = (int) $_SESSION['id_usuario'];
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

$error = '';
$usuario = null;
$transaccionActiva = false;

// Generar token de seguridad
if (!isset($_SESSION['csrf_perfil'])) {
    $_SESSION['csrf_perfil'] = bin2hex(random_bytes(32));
}

try {

    // Iniciar transacción si se modificará el perfil
    if ($esPost) {
        mysqli_begin_transaction($conexion);
        $transaccionActiva = true;
    }

    // Consultar los datos actuales
    $sql = "SELECT nombre_completo, correo, telefono, contrasena_hash
            FROM usuarios
            WHERE id_usuario = ? AND activo = 1";

    if ($esPost) {
        $sql .= " FOR UPDATE";
    }

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    // Comprobar que el usuario siga activo
    if (!$usuario) {

        if ($transaccionActiva) {
            mysqli_rollback($conexion);
        }

        finalizarSesion('../Login/login.php', 'usuario_inactivo');
    }

    // Comprobar que la contraseña no haya cambiado
    $firmaActual = hash('sha256', $usuario['contrasena_hash'] ?? '');

    if (!hash_equals($_SESSION['firma_contrasena'], $firmaActual)) {

        if ($transaccionActiva) {
            mysqli_rollback($conexion);
        }

        finalizarSesion('../Login/login.php', 'sesion_expirada');
    }

    // Datos actuales del usuario
    $nombre = $usuario['nombre_completo'];
    $correo = $usuario['correo'];
    $telefono = $usuario['telefono'] ?? '';

    // Procesar formulario
    if ($esPost) {

        $token = $_POST['csrf_token'] ?? '';
        $nuevoNombre = $_POST['nombre_completo'] ?? '';
        $nuevoCorreo = $_POST['correo'] ?? '';
        $nuevoTelefono = $_POST['telefono'] ?? '';
        $contrasena = $_POST['contrasena_actual'] ?? '';

        // Validar token y datos recibidos
        if (!is_string($token) ||
            !hash_equals($_SESSION['csrf_perfil'], $token)) {

            $error = 'Solicitud no válida. Intenta nuevamente.';

        } elseif (!is_string($nuevoNombre) ||
                  !is_string($nuevoCorreo) ||
                  !is_string($nuevoTelefono) ||
                  !is_string($contrasena)) {

            $error = 'Los datos enviados no son válidos.';

        } else {

            $nombre = trim($nuevoNombre);
            $correo = trim($nuevoCorreo);
            $telefono = trim($nuevoTelefono);

            // Comprobar si cambió el correo
            $cambioCorreo = strcasecmp($correo, $usuario['correo']) !== 0;

            // Validar información
            if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 120) {
                $error = 'Ingresa un nombre completo válido.';

            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) ||
                      strlen($correo) > 120) {

                $error = 'Ingresa un correo electrónico válido.';

            } elseif ($telefono !== '' &&
                      !preg_match('/^\+?[0-9]{10,14}$/D', $telefono)) {

                $error = 'Ingresa un número de teléfono válido, sin espacios.';

            } elseif ($cambioCorreo &&
                      (!is_string($usuario['contrasena_hash']) ||
                       !password_verify($contrasena, $usuario['contrasena_hash']))) {

                $error = 'La contraseña actual es incorrecta o no fue ingresada.';

            } else {

                // Conservar correo si únicamente cambian las mayúsculas
                if (!$cambioCorreo) {
                    $correo = $usuario['correo'];
                }

                $telefonoBD = $telefono === '' ? null : $telefono;

                // Actualizar información del usuario
                $sql = "UPDATE usuarios
                        SET nombre_completo = ?, correo = ?, telefono = ?
                        WHERE id_usuario = ? AND activo = 1";

                $stmt = mysqli_prepare($conexion, $sql);

                mysqli_stmt_bind_param($stmt, "sssi",
                    $nombre, $correo, $telefonoBD, $idUsuario);

                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Invalidar enlaces anteriores si cambia el correo
                if ($cambioCorreo) {

                    $sql = "UPDATE recuperacion_contrasena
                            SET usado = 1
                            WHERE id_usuario = ? AND usado = 0";

                    $stmt = mysqli_prepare($conexion, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                // Confirmar cambios
                mysqli_commit($conexion);
                $transaccionActiva = false;

                // Actualizar sesión
                $_SESSION['nombre_completo'] = $nombre;
                $_SESSION['correo'] = $correo;

                unset($_SESSION['csrf_perfil']);

                header('Location: index.php', true, 303);
                exit;
            }
        }

        // Cancelar transacción si existen errores
        if ($transaccionActiva) {
            mysqli_rollback($conexion);
            $transaccionActiva = false;
        }
    }

} catch (RuntimeException $e) {

    if ($transaccionActiva) {
        mysqli_rollback($conexion);
    }

    if (!$usuario) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('No fue posible consultar el perfil.');
    }

    if ($e->getCode() === 1062) {
        $error = 'Este correo ya está registrado por otro usuario.';
    } else {
        error_log('Error al editar perfil: ' . $e->getMessage());
        $error = 'No fue posible actualizar el perfil.';
    }
}

// Conservar correo original si ocurre un error
if ($error !== '') {
    $correo = $usuario['correo'];
}

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/editar_perfil.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista de editar perfil.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{nombre_completo}}' => htmlspecialchars($nombre),
    '{{correo}}' => htmlspecialchars($correo),
    '{{telefono}}' => htmlspecialchars($telefono),
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_perfil']),
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{mensaje_error}}' => htmlspecialchars($error)
]);