<?php

// Configurar la sesión
ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

header('Cache-Control: no-store');

// Redirigir según el rol
function redirigirUsuario() {
    $ruta = $_SESSION['rol'] === 'admin'
        ? '../perfil.php' : '../index.php';

    header('Location: ' . $ruta, true, 303);
    exit;
}

// Comprobar si existe una sesión
if (isset($_SESSION['id_usuario'])) {
    require_once __DIR__ . '/sesion.php';
    verificarSesion('login.php');
    redirigirUsuario();
}

// Generar token de seguridad
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mensajes de sesión
$mensajes = [
    'acceso_denegado' => 'Debes iniciar sesión para continuar.',
    'sesion_expirada' => 'Tu sesión ha expirado. Inicia sesión nuevamente.',
    'usuario_inactivo' => 'Tu cuenta no se encuentra activa.',
    'carrito' => 'Inicia sesión o crea una cuenta para agregar productos a tu carrito.'
];

$estado = (string) filter_input(INPUT_GET, 'error');
$error = $mensajes[$estado] ?? '';

$exito = !empty($_SESSION['registro_exitoso'])
    ? 'Tu cuenta se ha creado correctamente. Ahora puedes iniciar sesión.'
    : '';

unset($_SESSION['registro_exitoso']);

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $correo = trim((string) filter_input(INPUT_POST, 'correo'));
    $contrasena = (string) filter_input(INPUT_POST, 'contrasena');
    $token = $_POST['csrf_token'] ?? '';

    // Validar los datos
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Solicitud no válida. Intenta nuevamente.';

    } elseif ($correo === '' || trim($contrasena) === '') {
        $error = 'Todos los campos son obligatorios.';

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        $error = 'Ingresa un correo electrónico válido.';

    } else {

        require_once __DIR__ . '/../config/conexion.php';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {

            // Buscar al usuario
            $sql = "SELECT id_usuario, nombre_completo, correo,
                           contrasena_hash, rol, activo, proveedor
                    FROM usuarios WHERE correo = ? LIMIT 1";

            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "s", $correo);
            mysqli_stmt_execute($stmt);

            $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            mysqli_stmt_close($stmt);

            // Validar las credenciales
            if ($usuario &&
                (int) $usuario['activo'] === 1 &&
                $usuario['proveedor'] === 'local' &&
                is_string($usuario['contrasena_hash']) &&
                password_verify($contrasena, $usuario['contrasena_hash'])) {

                // Regenerar la sesión
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException('No fue posible regenerar la sesión.');
                }

                // Guardar datos del usuario
                $_SESSION['id_usuario'] = (int) $usuario['id_usuario'];
                $_SESSION['nombre_completo'] = $usuario['nombre_completo'];
                $_SESSION['correo'] = $usuario['correo'];
                $_SESSION['rol'] = $usuario['rol'];
                $_SESSION['ultima_actividad'] = time();
                $_SESSION['firma_contrasena'] = hash('sha256', $usuario['contrasena_hash']);

                unset($_SESSION['csrf_token']);

                redirigirUsuario();

            } else {
                $error = 'Correo o contraseña incorrectos.';
            }

        } catch (RuntimeException $e) {
            error_log('Error en login: ' . $e->getMessage());
            $error = 'No fue posible iniciar sesión. Intenta nuevamente.';
        }
    }
}

// Cargar la vista HTML
$html = file_get_contents(__DIR__ . '/login.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista del inicio de sesión.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_token']),
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{mensaje_exito}}' => htmlspecialchars($exito),
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{clase_exito}}' => $exito !== '' && $error === '' ? '' : 'd-none'
]);