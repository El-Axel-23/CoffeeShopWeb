<?php

require_once __DIR__ . '/../Login/sesion.php';
verificarSesion('../Login/login.php', 'cliente');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Validar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Solo se permite POST.');
}

// Validar token de seguridad
$token = $_POST['csrf_token'] ?? '';

if (!isset($_SESSION['csrf_favoritos']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_favoritos'], $token)) {

    http_response_code(403);
    exit('Solicitud no válida.');
}

// Obtener y validar los datos
$idUsuario = (int) $_SESSION['id_usuario'];
$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);

if ($idProducto <= 0) {
    http_response_code(400);
    exit('Producto no válido.');
}

try {
    // Eliminar favorito
    $stmt = mysqli_prepare($conexion,
        "DELETE FROM favoritos WHERE id_usuario = ? AND id_producto = ?");

    mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idProducto);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $_SESSION['estado_favoritos'] = 'eliminado';

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $_SESSION['estado_favoritos'] = 'error';
}

// Regresar a la página de origen
$ruta = ($_POST['origen'] ?? '') === 'catalogo'
    ? '../index.php#menu'
    : 'favoritos.php';

header('Location: ' . $ruta, true, 303);
exit;