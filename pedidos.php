<?php

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/Login/sesion.php';

// Enviar respuesta JSON
function responderPedidos($codigo, $datos) {

    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// Validar método GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    header('Allow: GET');

    responderPedidos(405, [
        'ok' => false,
        'error' => 'Usa el método GET'
    ]);
}

// Validar sesión
if (
    empty($_SESSION['id_usuario']) ||
    time() - ($_SESSION['ultima_actividad'] ?? 0) >= 1800
) {

    destruirSesion();

    responderPedidos(401, [
        'ok' => false,
        'error' => 'Debes iniciar sesión'
    ]);
}

// Obtener usuario desde la sesión
$idUsuario = (int) $_SESSION['id_usuario'];

// Estados de los pedidos
$estados = [
    'pendiente' => 'Pendiente',
    'en_preparacion' => 'En preparación',
    'listo' => 'Listo para recoger',
    'en_camino' => 'En camino',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado'
];

try {

    require_once __DIR__ . '/config/conexion.php';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Comprobar que la sesión siga siendo válida
    $sql = "SELECT activo, rol, contrasena_hash
            FROM usuarios
            WHERE id_usuario = ?";

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    $usuario = mysqli_fetch_assoc($resultado);

    mysqli_free_result($resultado);
    mysqli_stmt_close($stmt);

    // Validar firma de la sesión
    $firmaSesion = $_SESSION['firma_contrasena'] ?? '';

    if (
        !$usuario ||
        (int) $usuario['activo'] !== 1 ||
        !is_string($firmaSesion) ||
        !hash_equals(
            $firmaSesion,
            hash('sha256', $usuario['contrasena_hash'] ?? '')
        )
    ) {

        destruirSesion();

        responderPedidos(401, [
            'ok' => false,
            'error' => 'Tu sesión ya no es válida'
        ]);
    }

    // Validar permisos
    if ($usuario['rol'] !== 'cliente') {

        responderPedidos(403, [
            'ok' => false,
            'error' => 'No tienes permiso para consultar los pedidos'
        ]);
    }

    // Actualizar actividad de la sesión
    $_SESSION['ultima_actividad'] = time();

    // Consultar pedidos y productos
    $sql = "SELECT p.id_pedido,
                   p.tipo_entrega,
                   p.metodo_pago,
                   p.subtotal,
                   p.impuestos,
                   p.total,
                   p.estado,
                   DATE_FORMAT(p.fecha, '%d/%m/%Y') AS fecha,
                   d.id_detalle,
                   d.cantidad,
                   d.nombre_producto
            FROM pedidos p
            LEFT JOIN pedido_detalle d
                ON p.id_pedido = d.id_pedido
            WHERE p.id_usuario = ?
            ORDER BY p.fecha DESC,
                     p.id_pedido DESC,
                     d.id_detalle";

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    $pedidos = [];

    // Agrupar productos por pedido
    while ($fila = mysqli_fetch_assoc($resultado)) {

        $idPedido = (int) $fila['id_pedido'];

        // Registrar información del pedido
        if (!isset($pedidos[$idPedido])) {

            $pedidos[$idPedido] = [
                'id_pedido' => $idPedido,
                'fecha' => $fila['fecha'],
                'productos' => [],
                'cantidad_total' => 0,
                'subtotal' => (float) $fila['subtotal'],
                'impuestos' => (float) $fila['impuestos'],
                'total' => (float) $fila['total'],
                'tipo_entrega' => $fila['tipo_entrega'],
                'metodo_pago' => $fila['metodo_pago'],
                'estado' => $fila['estado'],
                'estado_texto' => $estados[$fila['estado']] 
                    ?? $fila['estado']
            ];
        }

        // Agregar productos del pedido
        if ($fila['id_detalle'] !== null) {

            $cantidad = (int) $fila['cantidad'];

            $pedidos[$idPedido]['productos'][] =
                $cantidad . ' ' . $fila['nombre_producto'];

            $pedidos[$idPedido]['cantidad_total'] += $cantidad;
        }
    }

    mysqli_free_result($resultado);
    mysqli_stmt_close($stmt);

    // Generar historial de pedidos
    $lista = [];

    foreach ($pedidos as $pedido) {

        $pedido['productos'] = implode(
            ', ',
            $pedido['productos']
        );

        $lista[] = $pedido;
    }

    // Enviar pedidos del usuario
    responderPedidos(200, [
        'ok' => true,
        'cantidad_pedidos' => count($lista),
        'pedidos' => $lista
    ]);

} catch (Throwable $e) {

    error_log(
        'Error al consultar pedidos: ' . $e->getMessage()
    );

    responderPedidos(500, [
        'ok' => false,
        'error' => 'No se pudieron leer los pedidos'
    ]);
}