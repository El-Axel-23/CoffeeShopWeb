<?php

require_once __DIR__ . '/sesion.php';

header('Cache-Control: no-store');

// Validar método GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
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

// Cargar configuración de Google
$rutaConfig = __DIR__ . '/../config/google.local.php';

if (!is_file($rutaConfig)) {
    http_response_code(500);
    exit('El acceso con Google no está configurado.');
}

$config = require $rutaConfig;

// Validar configuración
if (!is_array($config) ||
    empty($config['client_id']) ||
    empty($config['client_secret']) ||
    empty($config['redirect_uri'])) {

    http_response_code(500);
    exit('Configuración de Google no válida.');
}

// Generar token de seguridad
$_SESSION['google_state'] = bin2hex(random_bytes(32));
$_SESSION['google_inicio'] = time();
$_SESSION['google_nonce'] = bin2hex(random_bytes(32));

// Parámetros de autenticación
$parametros = [
    'client_id' => $config['client_id'],
    'redirect_uri' => $config['redirect_uri'],
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['google_state'],
    'prompt' => 'select_account',
    'nonce' => $_SESSION['google_nonce'],
    'access_type' => 'online'
    
];

// Crear dirección de autenticación
$url = 'https://accounts.google.com/o/oauth2/v2/auth?'
       . http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);

// Redirigir a Google
header('Location: ' . $url, true, 303);
exit;