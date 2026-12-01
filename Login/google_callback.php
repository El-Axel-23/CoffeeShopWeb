<?php

require_once __DIR__ . '/sesion.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

// Validar método y sesión activa
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Método no permitido.');
}

if (isset($_SESSION['id_usuario'])) {
    header('Location: login.php', true, 303);
    exit;
}

// Validar solicitud de Google
$codigo = $_GET['code'] ?? '';
$estado = $_GET['state'] ?? '';
$estadoSesion = $_SESSION['google_state'] ?? '';
$inicio = $_SESSION['google_inicio'] ?? 0;
$nonce = $_SESSION['google_nonce'] ?? '';

if (!is_string($estado) || $estadoSesion === '' ||
    !hash_equals($estadoSesion, $estado) ||
    time() - $inicio >= 600 || $nonce === '') {
    http_response_code(403);
    exit('Solicitud de Google no válida o expirada.');
}

// Evitar reutilizar la solicitud
unset($_SESSION['google_state'], $_SESSION['google_inicio'],
      $_SESSION['google_nonce'], $_SESSION['google_registro'],
      $_SESSION['csrf_google_registro']);

if (isset($_GET['error'])) {
    header('Location: login.php', true, 303);
    exit;
}

if (!is_string($codigo) || $codigo === '') {
    http_response_code(400);
    exit('Código de autorización no válido.');
}

$etapa = 'configuracion';

try {
    // Cargar credenciales privadas
    $rutaConfig = __DIR__ . '/../config/google.local.php';

    if (!is_readable($rutaConfig)) {
        throw new RuntimeException('Configuración no encontrada.');
    }

    $config = require $rutaConfig;

    if (!is_array($config) || empty($config['client_id']) ||
        empty($config['client_secret']) || empty($config['redirect_uri'])) {
        throw new RuntimeException('Configuración no válida.');
    }

    // Solicitar token directamente a Google
    $etapa = 'token';
    $curl = curl_init('https://oauth2.googleapis.com/token');

    if ($curl === false) {
        throw new RuntimeException('No fue posible iniciar cURL.');
    }

    if (!curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $codigo,
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $config['redirect_uri'],
            'grant_type' => 'authorization_code'
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
    ])) {
        curl_close($curl);
        throw new RuntimeException('Error al configurar cURL.');
    }

    $respuesta = curl_exec($curl);
    $codigoHttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $errorCurl = curl_errno($curl);

    curl_close($curl);

    if ($respuesta === false || $codigoHttp !== 200) {

        $motivo = json_decode($respuesta ?: '', true)['error'] ?? '';

        $permitidos = ['invalid_client', 'invalid_grant', 'invalid_request',
                       'unauthorized_client', 'redirect_uri_mismatch', 'unsupported_grant_type'];

        $motivo = in_array($motivo, $permitidos, true) ? $motivo : 'desconocido';

        error_log("Google HTTP: $codigoHttp - cURL: $errorCurl - $motivo");

        throw new RuntimeException('Error de comunicación con Google.');
    }

    // Obtener identidad del token recibido por HTTPS
    $etapa = 'identidad';
    $datos = json_decode($respuesta, true);
    $token = $datos['id_token'] ?? '';
    $partes = is_string($token) ? explode('.', $token) : [];

    if (count($partes) !== 3) {
        throw new RuntimeException('Token no válido.');
    }

    $contenido = strtr($partes[1], '-_', '+/');
    $contenido .= str_repeat('=', (4 - strlen($contenido) % 4) % 4);

    $identidad = json_decode(base64_decode($contenido, true) ?: '', true);

    // Validar emisor, destinatario, expiración y nonce
    if (!is_array($identidad) ||
        !in_array($identidad['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true) ||
        ($identidad['aud'] ?? '') !== $config['client_id'] ||
        ($identidad['azp'] ?? $config['client_id']) !== $config['client_id'] ||
        !is_int($identidad['exp'] ?? null) || $identidad['exp'] <= time() ||
        ($identidad['nonce'] ?? '') !== $nonce) {
        throw new RuntimeException('Identidad de Google no válida.');
    }

    // Obtener datos del usuario
    $idExterno = $identidad['sub'] ?? '';
    $correo = $identidad['email'] ?? '';
    $nombre = $identidad['name'] ?? '';

    if (!is_string($idExterno) || $idExterno === '' || strlen($idExterno) > 100 ||
        !is_string($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
        strlen($correo) > 120 ||
        !in_array($identidad['email_verified'] ?? false, [true, 'true'], true)) {
        throw new RuntimeException('Datos de Google no válidos.');
    }

    // Buscar cuenta vinculada con Google
    $etapa = 'base de datos';

    require_once __DIR__ . '/../config/conexion.php';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $stmt = mysqli_prepare($conexion,
        "SELECT id_usuario, nombre_completo, correo, contrasena_hash,
                rol, activo, acepto_terminos FROM usuarios
         WHERE proveedor = 'google' AND id_externo = ? LIMIT 1");

    mysqli_stmt_bind_param($stmt, 's', $idExterno);
    mysqli_stmt_execute($stmt);

    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    // Iniciar sesión si la cuenta ya existe
    if ($usuario) {

        if ((int) $usuario['activo'] !== 1 || (int) $usuario['acepto_terminos'] !== 1) {
            http_response_code(403);
            exit('Esta cuenta no está habilitada.');
        }

        $etapa = 'sesion';

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Error al regenerar sesión.');
        }

        $_SESSION = [
            'id_usuario' => (int) $usuario['id_usuario'],
            'nombre_completo' => $usuario['nombre_completo'],
            'correo' => $usuario['correo'],
            'rol' => $usuario['rol'],
            'ultima_actividad' => time(),
            'firma_contrasena' => hash('sha256', $usuario['contrasena_hash'] ?? '')
        ];

        $ruta = $usuario['rol'] === 'admin' ? '../perfil.php' : '../index.php';

        header('Location: ' . $ruta, true, 303);
        exit;
    }

    // Evitar correos duplicados y vínculos automáticos
    $stmt = mysqli_prepare($conexion, 'SELECT id_usuario FROM usuarios WHERE correo = ? LIMIT 1');

    mysqli_stmt_bind_param($stmt, 's', $correo);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $correoRegistrado = mysqli_stmt_num_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    if ($correoRegistrado) {
        http_response_code(409);
        exit('Este correo ya está registrado. Utiliza tu método de acceso original.');
    }

    // Preparar registro y solicitar aceptación de términos
    $etapa = 'registro';

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Error al regenerar sesión.');
    }

    $_SESSION['google_registro'] = [
        'id_externo' => $idExterno,
        'nombre_completo' => mb_substr(is_string($nombre) ? trim($nombre) : '', 0, 120, 'UTF-8'),
        'correo' => $correo,
        'inicio' => time()
    ];

    header('Location: google_registro.php', true, 303);
    exit;

} catch (Throwable $e) {

    error_log('Error Google [' . $etapa . ']: ' . get_class($e) . ' - Código: ' . $e->getCode());

    http_response_code(500);
    exit('No fue posible iniciar sesión con Google. Intenta nuevamente.');
}