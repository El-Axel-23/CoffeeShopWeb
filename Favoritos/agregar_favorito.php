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

// Obtener los datos
$idUsuario = (int) $_SESSION['id_usuario'];
$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);

if (!$idProducto || $idProducto <= 0) {
    http_response_code(400);
    exit('Producto no válido.');
}

try {

    // Agregar únicamente productos disponibles
    $sql = "INSERT INTO favoritos (id_usuario, id_producto)
            SELECT ?, id_producto FROM productos
            WHERE id_producto = ? AND disponible = 1";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idProducto);
    mysqli_stmt_execute($stmt);

    $_SESSION['estado_favoritos'] = mysqli_stmt_affected_rows($stmt) > 0
        ? 'agregado' : 'error';

    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    // Evitar favoritos duplicados
    if ($e->getCode() === 1062) {
        $_SESSION['estado_favoritos'] = 'agregado';
    } else {
        error_log($e->getMessage());
        $_SESSION['estado_favoritos'] = 'error';
    }
}

// Regresar al catálogo
header('Location: ../index.php#menu', true, 303);
exit;