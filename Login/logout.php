<?php

session_start();

// Comprobar si existe una sesión
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

// Validar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Validar token de seguridad
$token = $_POST['csrf_token'] ?? '';

if (!isset($_SESSION['csrf_logout']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_logout'], $token)) {

    http_response_code(403);
    exit('Solicitud no válida.');
}

// Eliminar los datos de sesión
$_SESSION = [];

// Eliminar la cookie de sesión
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    unset($params['lifetime']);
    $params['expires'] = time() - 3600;

    setcookie(session_name(), '', $params);
}

// Destruir la sesión
session_destroy();

// Regresar al inicio de sesión
header('Location: login.php', true, 303);
exit;