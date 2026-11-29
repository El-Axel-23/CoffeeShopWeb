<?php

session_start();

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

// Generar token de seguridad
if (!isset($_SESSION['csrf_restablecer'])) {
    $_SESSION['csrf_restablecer'] = bin2hex(random_bytes(32));
}

$error = '';
$exito = '';
$mostrarFormulario = false;
$mostrarSolicitar = false;
$transaccionActiva = false;

$metodo = $_SERVER['REQUEST_METHOD'];

// Obtener token de recuperación
if ($metodo === 'GET') {
    $token = $_GET['token'] ?? '';

} elseif ($metodo === 'POST') {
    $token = $_POST['token'] ?? '';

} else {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Validar formato del token
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {

    $token = '';
    $error = 'El enlace de recuperación no es válido.';
    $mostrarSolicitar = true;

} else {

    require_once __DIR__ . '/../config/conexion.php';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $tokenHash = hash('sha256', $token);

    try {

        // Buscar token vigente
        $sql = "SELECT r.id, r.id_usuario
                FROM recuperacion_contrasena r
                INNER JOIN usuarios u ON r.id_usuario = u.id_usuario
                WHERE r.token = ?
                AND r.usado = 0
                AND r.expira > NOW()
                AND u.activo = 1
                AND u.proveedor = 'local'
                LIMIT 1";

        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "s", $tokenHash);
        mysqli_stmt_execute($stmt);

        $recuperacion = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        mysqli_stmt_close($stmt);

        if (!$recuperacion) {

            $error = 'El enlace ha expirado, ya fue utilizado o no es válido.';
            $mostrarSolicitar = true;

        } else {

            $mostrarFormulario = true;
            $idRecuperacion = (int) $recuperacion['id'];
            $idUsuario = (int) $recuperacion['id_usuario'];

            // Procesar formulario
            if ($metodo === 'POST') {

                $contrasena = (string) filter_input(INPUT_POST, 'contrasena');
                $confirmar = (string) filter_input(INPUT_POST, 'confirmar_contrasena');
                $csrf = $_POST['csrf_token'] ?? '';

                // Validar los datos
                if (!is_string($csrf) ||
                    !hash_equals($_SESSION['csrf_restablecer'], $csrf)) {

                    $error = 'Solicitud no válida. Intenta nuevamente.';

                } elseif ($contrasena === '' || $confirmar === '') {
                    $error = 'Todos los campos son obligatorios.';

                } elseif (!mb_check_encoding($contrasena, 'UTF-8') ||
                          strlen($contrasena) > 72 ||
                          strpos($contrasena, "\0") !== false) {

                    $error = 'La contraseña es demasiado larga o contiene caracteres no válidos.';

                } elseif (mb_strlen($contrasena, 'UTF-8') < 8) {
                    $error = 'La contraseña debe tener al menos 8 caracteres.';

                } elseif (!preg_match('/[A-Z]/', $contrasena) ||
                          !preg_match('/[a-z]/', $contrasena) ||
                          !preg_match('/[0-9]/', $contrasena) ||
                          !preg_match('/[^\p{L}\p{N}\s]/u', $contrasena)) {

                    $error = 'La contraseña debe contener una mayúscula, una minúscula, un número y un símbolo.';

                } elseif ($contrasena !== $confirmar) {
                    $error = 'Las contraseñas no coinciden.';

                } else {

                    $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);

                    // Iniciar transacción
                    mysqli_begin_transaction($conexion);
                    $transaccionActiva = true;

                    // Bloquear y validar al usuario
                    $sql = "SELECT id_usuario FROM usuarios
                            WHERE id_usuario = ?
                            AND activo = 1
                            AND proveedor = 'local'
                            FOR UPDATE";

                    $stmt = mysqli_prepare($conexion, $sql);
                    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);

                    $usuarioValido = mysqli_stmt_num_rows($stmt) > 0;

                    mysqli_stmt_close($stmt);

                    // Comprobar y consumir el token
                    $sql = "UPDATE recuperacion_contrasena
                            SET usado = 1
                            WHERE id = ?
                            AND id_usuario = ?
                            AND token = ?
                            AND usado = 0
                            AND expira > NOW()";

                    $stmt = mysqli_prepare($conexion, $sql);

                    mysqli_stmt_bind_param($stmt, "iis",
                        $idRecuperacion, $idUsuario, $tokenHash);

                    mysqli_stmt_execute($stmt);

                    $tokenValido = mysqli_stmt_affected_rows($stmt) === 1;

                    mysqli_stmt_close($stmt);

                    if (!$usuarioValido || !$tokenValido) {

                        mysqli_rollback($conexion);
                        $transaccionActiva = false;

                        $error = 'El enlace de recuperación ya no es válido.';
                        $mostrarFormulario = false;
                        $mostrarSolicitar = true;

                    } else {

                        // Actualizar contraseña
                        $stmt = mysqli_prepare($conexion,
                            "UPDATE usuarios SET contrasena_hash = ?
                             WHERE id_usuario = ?");

                        mysqli_stmt_bind_param($stmt, "si",
                            $contrasenaHash, $idUsuario);

                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        // Invalidar los demás enlaces
                        $stmt = mysqli_prepare($conexion,
                            "UPDATE recuperacion_contrasena SET usado = 1
                             WHERE id_usuario = ? AND usado = 0");

                        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        // Confirmar cambios
                        mysqli_commit($conexion);
                        $transaccionActiva = false;

                        $_SESSION['csrf_restablecer'] = bin2hex(random_bytes(32));

                        $token = '';
                        $mostrarFormulario = false;

                        $exito = 'Tu contraseña se actualizó correctamente. Ya puedes iniciar sesión.';
                    }
                }
            }
        }

    } catch (RuntimeException $e) {

        if ($transaccionActiva) {
            mysqli_rollback($conexion);
        }

        error_log('Error al restablecer contraseña: ' . $e->getMessage());

        $error = 'No fue posible actualizar la contraseña. Intenta nuevamente.';
    }
}

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/restablecer.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_restablecer']),
    '{{token}}' => htmlspecialchars($token),
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{clase_exito}}' => $exito === '' ? 'd-none' : '',
    '{{mensaje_exito}}' => htmlspecialchars($exito),
    '{{clase_formulario}}' => $mostrarFormulario ? '' : 'd-none',
    '{{clase_solicitar}}' => $mostrarSolicitar ? '' : 'd-none'
]);