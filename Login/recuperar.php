<?php

session_start();

header('Cache-Control: no-store');

// Generar token de seguridad
if (!isset($_SESSION['csrf_recuperar'])) {
    $_SESSION['csrf_recuperar'] = bin2hex(random_bytes(32));
}

$error = '';
$exito = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $correo = trim((string) filter_input(INPUT_POST, 'correo'));
    $token = $_POST['csrf_token'] ?? '';

    // Validar los datos
    if (!is_string($token) || !hash_equals($_SESSION['csrf_recuperar'], $token)) {
        $error = 'Solicitud no válida. Intenta nuevamente.';

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        $error = 'Ingresa un correo electrónico válido.';

    } elseif (time() - ($_SESSION['ultima_recuperacion'] ?? 0) < 60) {
        $error = 'Espera un minuto antes de solicitar otro enlace.';

    } else {

        require_once __DIR__ . '/../config/conexion.php';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $_SESSION['ultima_recuperacion'] = time();

        $remitente = 'TU_CORREO_DEL_HOSTING';

        try {

            // Comprobar la configuración del correo
            if (!filter_var($remitente, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) {
                throw new RuntimeException('El servicio de correo no está configurado.');
            }

            // Buscar usuario activo
            $sql = "SELECT id_usuario, correo FROM usuarios
                    WHERE correo = ? AND activo = 1 AND proveedor = 'local'";

            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "s", $correo);
            mysqli_stmt_execute($stmt);

            $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            mysqli_stmt_close($stmt);

            if ($usuario) {

                $idUsuario = (int) $usuario['id_usuario'];

                // Evitar solicitudes frecuentes
                $sql = "SELECT id FROM recuperacion_contrasena
                        WHERE id_usuario = ?
                        AND expira > DATE_ADD(NOW(), INTERVAL 29 MINUTE)
                        LIMIT 1";

                $stmt = mysqli_prepare($conexion, $sql);
                mysqli_stmt_bind_param($stmt, "i", $idUsuario);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);

                $solicitudReciente = mysqli_stmt_num_rows($stmt) > 0;

                mysqli_stmt_close($stmt);

                if (!$solicitudReciente) {

                    // Generar y guardar el token
                    $tokenRecuperacion = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $tokenRecuperacion);

                    $sql = "INSERT INTO recuperacion_contrasena
                            (id_usuario, token, expira, usado)
                            VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), 0)";

                    $stmt = mysqli_prepare($conexion, $sql);
                    mysqli_stmt_bind_param($stmt, "is", $idUsuario, $tokenHash);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    // Crear enlace de recuperación
                    $enlace = 'https://madison.4buthh.com/coffeshopweb1/CoffeeShopWeb/Login/restablecer.php?token='
                              . $tokenRecuperacion;

                    // Preparar el correo
                    $asunto = 'Recuperar acceso | Coffee Shop';

                    $mensaje = "Recibimos una solicitud para recuperar tu contraseña.\n\n"
                             . "Establece una nueva contraseña aquí:\n\n"
                             . $enlace . "\n\n"
                             . "El enlace vence en 30 minutos.\n\n"
                             . "Si no solicitaste este cambio, ignora este correo.";

                    $cabeceras = "From: Coffee Shop <$remitente>\r\n"
                               . "MIME-Version: 1.0\r\n"
                               . "Content-Type: text/plain; charset=UTF-8\r\n";

                    // Enviar correo
                    if (!mail($usuario['correo'], $asunto, $mensaje, $cabeceras)) {

                        // Eliminar el token si falla el envío
                        $stmt = mysqli_prepare($conexion,
                            "DELETE FROM recuperacion_contrasena WHERE token = ?");

                        mysqli_stmt_bind_param($stmt, "s", $tokenHash);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        error_log('No fue posible enviar el correo de recuperación.');
                    }
                }
            }

            // Proteger la privacidad de las cuentas
            $exito = 'Si el correo está asociado a una cuenta, recibirás un enlace para recuperar tu contraseña.';

        } catch (RuntimeException $e) {

            error_log($e->getMessage());
            $error = 'No fue posible procesar la solicitud. Intenta nuevamente.';
        }
    }
}

// Cargar la vista HTML
$html = file_get_contents(__DIR__ . '/recuperar.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista de recuperación.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_recuperar']),
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{mensaje_exito}}' => htmlspecialchars($exito),
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{clase_exito}}' => $exito === '' ? 'd-none' : ''
]);