<?php

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/sesion.php';

require_once __DIR__ . '/../PHPMailer/Exception.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';

header('Cache-Control: no-store');

// Generar token de seguridad
if (!isset($_SESSION['csrf_recuperar'])) {
    $_SESSION['csrf_recuperar'] = bin2hex(random_bytes(32));
}

$error = '';
$exito = '';

// Enviar correo de recuperación
function enviarCorreo($destinatario, $enlace, $configCorreo) {

    $mail = new PHPMailer(true);

    // Configuración SMTP
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $configCorreo['correo'];
    $mail->Password = $configCorreo['contrasena'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 20;

    // Remitente y destinatario
    $mail->setFrom($configCorreo['correo'], 'Coffee Shop');
    $mail->addAddress($destinatario);

    // Contenido del correo
    $mail->isHTML(false);

    $mail->Subject = 'Recuperar acceso | Coffee Shop';

    $mail->Body = "Hola, cliente de Coffee Shop.\n\n"
                . "Recibimos una solicitud para recuperar tu contraseña.\n\n"
                . "Establece una nueva contraseña en el siguiente enlace:\n\n"
                . $enlace . "\n\n"
                . "El enlace vence en 30 minutos.\n\n"
                . "Si no solicitaste este cambio, ignora este correo.\n\n"
                . "Saludos,\n"
                . "Equipo de Coffee Shop.";

    $mail->send();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $correo = trim((string) filter_input(INPUT_POST, 'correo'));
    $token = $_POST['csrf_token'] ?? '';

    // Validar token de seguridad
    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_recuperar'], $token)) {

        $error = 'Solicitud no válida. Intenta nuevamente.';

    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) ||
              strlen($correo) > 120) {

        $error = 'Ingresa un correo electrónico válido.';

    } elseif (time() - ($_SESSION['ultima_recuperacion'] ?? 0) < 60) {

        $error = 'Espera un minuto antes de solicitar otro enlace.';

    } else {

        $_SESSION['ultima_recuperacion'] = time();

        try {

            require_once __DIR__ . '/../config/conexion.php';

            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

            // Cargar configuración del correo
            $rutaCorreo = __DIR__ . '/../config/correo.local.php';

            if (!is_file($rutaCorreo)) {
                throw new RuntimeException('Falta configurar el correo.');
            }

            $configCorreo = require $rutaCorreo;

            if (!is_array($configCorreo) ||
                !filter_var($configCorreo['correo'] ?? '', FILTER_VALIDATE_EMAIL) ||
                empty($configCorreo['contrasena'])) {

                throw new RuntimeException('Configuración de correo inválida.');
            }

            // Buscar usuario activo
            $sql = "SELECT id_usuario, correo
                    FROM usuarios
                    WHERE correo = ?
                    AND activo = 1
                    AND proveedor = 'local'";

            $stmt = mysqli_prepare($conexion, $sql);

            mysqli_stmt_bind_param($stmt, "s", $correo);
            mysqli_stmt_execute($stmt);

            $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            mysqli_stmt_close($stmt);

            if ($usuario) {

                $idUsuario = (int) $usuario['id_usuario'];

                // Evitar solicitudes frecuentes
                $sql = "SELECT 1 FROM recuperacion_contrasena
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

                    // Generar token de recuperación
                    $tokenRecuperacion = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $tokenRecuperacion);

                    // Guardar token en la base de datos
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

                    try {

                        // Enviar correo mediante PHPMailer
                        enviarCorreo(
                            $usuario['correo'],
                            $enlace,
                            $configCorreo
                        );

                    } catch (Throwable $e) {

                        // Eliminar token si falla el envío
                        $stmt = mysqli_prepare($conexion,
                            "DELETE FROM recuperacion_contrasena
                             WHERE token = ?");

                        mysqli_stmt_bind_param($stmt, "s", $tokenHash);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        error_log('Error SMTP: ' . $e->getMessage());
                    }
                }
            }

            // Proteger la privacidad de las cuentas
            $exito = 'Si el correo está asociado a una cuenta, recibirás un enlace para recuperar tu contraseña.';

        } catch (Throwable $e) {

            error_log('Error de recuperación: ' . $e->getMessage());

            $error = 'No fue posible procesar la solicitud. Intenta nuevamente.';
        }
    }
}

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/recuperar.html');

if ($html === false || trim($html) === '') {

    http_response_code(500);
    exit('No fue posible cargar la vista de recuperación.');
}

// Enviar datos a la vista
echo strtr($html, [
    '{{csrf_token}}' => htmlspecialchars($_SESSION['csrf_recuperar']),
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{mensaje_exito}}' => htmlspecialchars($exito),
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{clase_exito}}' => $exito === '' ? 'd-none' : ''
]);