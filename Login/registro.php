<?php

require_once __DIR__ . '/sesion.php';

header('Cache-Control: no-store');

// Comprobar si existe una sesión
if (isset($_SESSION['id_usuario'])) {
    verificarSesion('login.php');

    $ruta = $_SESSION['rol'] === 'admin'
        ? '../perfil.php' : '../index.php';

    header('Location: ' . $ruta);
    exit;
}

// Generar token de seguridad
if (!isset($_SESSION['csrf_registro'])) {
    $_SESSION['csrf_registro'] = bin2hex(random_bytes(32));
}

$error = '';
$nombre = '';
$correo = '';
$aceptoTerminos = 0;

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = trim((string) filter_input(INPUT_POST, 'nombre_completo'));
    $correo = trim((string) filter_input(INPUT_POST, 'correo'));
    $contrasena = (string) filter_input(INPUT_POST, 'contrasena');
    $confirmarContrasena = (string) filter_input(INPUT_POST, 'confirmar_contrasena');
    $token = $_POST['csrf_token'] ?? '';
    $aceptoTerminos = ($_POST['acepto_terminos'] ?? '') === '1' ? 1 : 0;

    // Validar los datos
    if (!is_string($token) || !hash_equals($_SESSION['csrf_registro'], $token)) {
        $error = 'Solicitud no válida. Intenta nuevamente.';

    } elseif ($nombre === '' || $correo === '' ||
              $contrasena === '' || $confirmarContrasena === '') {
        $error = 'Todos los campos son obligatorios.';

    } elseif (mb_strlen($nombre, 'UTF-8') > 120) {
        $error = 'El nombre supera la longitud permitida.';

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        $error = 'Ingresa un correo electrónico válido.';

    } elseif (mb_strlen($contrasena, 'UTF-8') < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';

    } elseif (strlen($contrasena) > 72 || strpos($contrasena, "\0") !== false) {
        $error = 'La contraseña es demasiado larga o contiene caracteres no válidos.';

    } elseif (!preg_match('/[A-Z]/', $contrasena) ||
              !preg_match('/[a-z]/', $contrasena) ||
              !preg_match('/[0-9]/', $contrasena) ||
              !preg_match('/[^\p{L}\p{N}\s]/u', $contrasena)) {
        $error = 'La contraseña debe contener una mayúscula, una minúscula, un número y un símbolo.';

    } elseif ($contrasena !== $confirmarContrasena) {
        $error = 'Las contraseñas no coinciden.';

    } elseif (!$aceptoTerminos) {
        $error = 'Debes aceptar los términos y condiciones.';

    } else {

        require_once __DIR__ . '/../config/conexion.php';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {

            // Proteger la contraseña
            $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);

            // Registrar al usuario
            $sql = "INSERT INTO usuarios
                    (nombre_completo, correo, contrasena_hash, acepto_terminos)
                    VALUES (?, ?, ?, ?)";

            $stmt = mysqli_prepare($conexion, $sql);

            mysqli_stmt_bind_param($stmt, "sssi",
                $nombre, $correo, $contrasenaHash, $aceptoTerminos);

            mysqli_stmt_execute($stmt);

            $idUsuario = mysqli_insert_id($conexion);

            mysqli_stmt_close($stmt);

            // Regenerar la sesión
            if (!session_regenerate_id(true)) {
                error_log('No fue posible regenerar la sesión.');

                $_SESSION['registro_exitoso'] = true;

                unset($_SESSION['csrf_registro']);

                header('Location: login.php', true, 303);
                exit;
            }

            // Iniciar sesión automáticamente
            $_SESSION = [
                'id_usuario' => (int) $idUsuario,
                'nombre_completo' => $nombre,
                'correo' => $correo,
                'rol' => 'cliente',
                'ultima_actividad' => time(),
                'firma_contrasena' => hash('sha256', $contrasenaHash)
            ];

            header('Location: ../index.php', true, 303);
            exit;

        } catch (mysqli_sql_exception $e) {

            // Evitar correos duplicados
            if ($e->getCode() === 1062) {
                $error = 'Este correo electrónico ya está registrado.';
            } else {
                error_log($e->getMessage());
                $error = 'No fue posible crear la cuenta. Intenta nuevamente.';
            }
        }
    }
}

// Cargar la vista HTML
$html = file_get_contents(__DIR__ . '/registro.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista de registro.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{nombre_completo}}' => htmlspecialchars($nombre),
    '{{correo}}' => htmlspecialchars($correo),
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_registro']),
    '{{terminos_marcados}}' => $aceptoTerminos ? 'checked' : ''
]);