<?php

require_once __DIR__ . '/sesion.php';

header('Cache-Control: no-store');

// Validar método
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo !== 'GET' && $metodo !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Comprobar si existe una sesión
if (isset($_SESSION['id_usuario'])) {

    verificarSesion('login.php');

    $ruta = $_SESSION['rol'] === 'admin'
        ? '../perfil.php'
        : '../index.php';

    header('Location: ' . $ruta, true, 303);
    exit;
}

// Obtener datos verificados por Google
$datos = $_SESSION['google_registro'] ?? null;

// Validar solicitud de registro
if (!is_array($datos) ||
    time() - ($datos['inicio'] ?? 0) >= 600) {

    unset($_SESSION['google_registro']);
    unset($_SESSION['csrf_google_registro']);

    header('Location: login.php', true, 303);
    exit;
}

$idExterno = $datos['id_externo'] ?? '';
$nombre = trim($datos['nombre_completo'] ?? '');
$correo = $datos['correo'] ?? '';

// Validar datos de Google
if ($idExterno === '' ||
    strlen($idExterno) > 100 ||
    !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
    strlen($correo) > 120) {

    http_response_code(400);
    exit('Los datos de Google no son válidos.');
}

if ($nombre === '') {
    $nombre = 'Cliente Coffee Shop';
}

// Generar token de seguridad
if (empty($_SESSION['csrf_google_registro'])) {

    $_SESSION['csrf_google_registro'] =
        bin2hex(random_bytes(32));
}

$error = '';

// Procesar registro
if ($metodo === 'POST') {

    $token = $_POST['csrf_token'] ?? '';
    $terminos = $_POST['acepto_terminos'] ?? '';

    // Validar token
    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_google_registro'], $token)) {

        $error = 'Solicitud no válida. Intenta nuevamente.';

    } elseif ($terminos !== '1') {

        $error = 'Debes aceptar los términos y condiciones.';

    } else {

        try {

            require_once __DIR__ . '/../config/conexion.php';

            mysqli_report(
                MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
            );

            // Regenerar sesión
            if (!session_regenerate_id(true)) {
                throw new RuntimeException(
                    'No fue posible regenerar la sesión.'
                );
            }

            // Registrar usuario con Google
            $sql = "INSERT INTO usuarios
                    (nombre_completo, correo, contrasena_hash,
                     proveedor, id_externo, acepto_terminos,
                     rol, activo)
                    VALUES (?, ?, NULL, 'google', ?, 1, 'cliente', 1)";

            $stmt = mysqli_prepare($conexion, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $nombre,
                $correo,
                $idExterno
            );

            mysqli_stmt_execute($stmt);

            $idUsuario = (int) mysqli_insert_id($conexion);

            mysqli_stmt_close($stmt);

            // Crear sesión del usuario
            $_SESSION = [
                'id_usuario' => $idUsuario,
                'nombre_completo' => $nombre,
                'correo' => $correo,
                'rol' => 'cliente',
                'ultima_actividad' => time(),
                'firma_contrasena' => hash('sha256', '')
            ];

            // Redirigir al inicio
            header('Location: ../index.php', true, 303);
            exit;

        } catch (mysqli_sql_exception $e) {

            if ((int) $e->getCode() === 1062) {

                $error = 'Esta cuenta ya está registrada. Intenta iniciar sesión.';

            } else {

                error_log(
                    'Error de registro con Google: ' . $e->getMessage()
                );

                $error = 'No fue posible crear la cuenta.';
            }

        } catch (Throwable $e) {

            error_log(
                'Error de registro con Google: ' . $e->getMessage()
            );

            $error = 'No fue posible completar el registro.';
        }
    }
}

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/google_registro.html');

if ($html === false || trim($html) === '') {

    http_response_code(500);
    exit('No fue posible cargar el formulario.');
}

// Enviar datos a la vista
echo strtr($html, [
    '{{nombre_completo}}' => htmlspecialchars($nombre),
    '{{correo}}' => htmlspecialchars($correo),
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_google_registro']),
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{clase_error}}' => $error === '' ? 'd-none' : ''
]);