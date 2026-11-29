<?php

require_once __DIR__ . '/Login/sesion.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

// Enviar respuesta JSON
function responderPedido($codigo, $datos) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Validar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');

    responderPedido(405, [
        'ok' => false,
        'error' => 'Usa el método POST'
    ]);
}

// Validar sesión
if (empty($_SESSION['id_usuario']) ||
    time() - ($_SESSION['ultima_actividad'] ?? 0) >= 1800) {

    destruirSesion();

    responderPedido(401, [
        'ok' => false,
        'error' => 'Debes iniciar sesión'
    ]);
}

// Validar token de seguridad
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!isset($_SESSION['csrf_carrito']) ||
    !hash_equals($_SESSION['csrf_carrito'], $csrf)) {

    responderPedido(403, [
        'ok' => false,
        'error' => 'Solicitud no válida'
    ]);
}

// Obtener los datos enviados
$datos = json_decode(file_get_contents('php://input'), true);

if (!is_array($datos)) {
    responderPedido(400, [
        'ok' => false,
        'error' => 'JSON inválido'
    ]);
}

$idUsuario = (int) $_SESSION['id_usuario'];

$tipo = $datos['tipo_entrega'] ?? '';
$direccion = $datos['direccion'] ?? '';
$referencias = $datos['referencias'] ?? '';

// Validar datos del pedido
if (!in_array($tipo, ['en_cafeteria', 'domicilio'], true)) {
    responderPedido(400, [
        'ok' => false,
        'error' => 'Elige el tipo de entrega'
    ]);
}

if (!is_string($direccion) || !is_string($referencias)) {
    responderPedido(400, [
        'ok' => false,
        'error' => 'Los datos de la dirección no son válidos'
    ]);
}

$direccion = trim($direccion);
$referencias = trim($referencias);

if ($tipo === 'domicilio' && $direccion === '') {
    responderPedido(400, [
        'ok' => false,
        'error' => 'Escribe la dirección de entrega'
    ]);
}

if (mb_strlen($direccion) > 200 || mb_strlen($referencias) > 200) {
    responderPedido(400, [
        'ok' => false,
        'error' => 'La dirección o referencias superan los 200 caracteres'
    ]);
}

// Determinar método de pago
$metodoPago = $tipo === 'domicilio'
    ? 'efectivo_domicilio' : 'efectivo_cafeteria';

require_once __DIR__ . '/config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transaccionActiva = false;

try {

    // Iniciar transacción
    mysqli_begin_transaction($conexion);
    $transaccionActiva = true;

    // Bloquear y validar usuario
    $sql = "SELECT activo, rol, contrasena_hash
            FROM usuarios WHERE id_usuario = ? FOR UPDATE";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    $firmaSesion = $_SESSION['firma_contrasena'] ?? '';

    if (!$usuario || (int) $usuario['activo'] !== 1 ||
        !is_string($firmaSesion) ||
        !hash_equals($firmaSesion, hash('sha256', $usuario['contrasena_hash'] ?? ''))) {

        throw new DomainException('Tu sesión ya no es válida', 401);
    }

    if ($usuario['rol'] !== 'cliente') {
        throw new DomainException('No tienes permiso para realizar pedidos', 403);
    }

    $_SESSION['ultima_actividad'] = time();

    // Consultar y bloquear el carrito
    $sql = "SELECT c.id_item, c.id_producto, c.cantidad,
                   p.nombre, p.precio, p.disponible,
                   o.id_opcion, o.precio_extra
            FROM carrito_items c
            INNER JOIN productos p ON c.id_producto = p.id_producto
            LEFT JOIN carrito_item_opciones cio ON c.id_item = cio.id_item
            LEFT JOIN opciones o ON cio.id_opcion = o.id_opcion
            WHERE c.id_usuario = ?
            ORDER BY c.id_item, o.id_opcion
            FOR UPDATE";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    $productos = [];
    $subtotal = 0;

    // Agrupar productos y opciones
    while ($fila = mysqli_fetch_assoc($resultado)) {

        if ((int) $fila['disponible'] !== 1 ||
            (int) $fila['cantidad'] <= 0) {

            throw new DomainException(
                'Hay productos no disponibles o cantidades incorrectas en tu carrito', 409
            );
        }

        $idItem = (int) $fila['id_item'];

        if (!isset($productos[$idItem])) {

            $productos[$idItem] = [
                'id_item' => $idItem,
                'id_producto' => (int) $fila['id_producto'],
                'nombre' => $fila['nombre'],
                'precio_unitario' => (float) $fila['precio'],
                'cantidad' => (int) $fila['cantidad'],
                'opciones' => []
            ];
        }

        if ($fila['id_opcion'] !== null) {

            $precioExtra = (float) $fila['precio_extra'];

            $productos[$idItem]['precio_unitario'] += $precioExtra;

            $productos[$idItem]['opciones'][] = [
                'id_opcion' => (int) $fila['id_opcion'],
                'precio_extra' => $precioExtra
            ];
        }
    }

    mysqli_stmt_close($stmt);

    // Comprobar carrito
    if (!$productos) {
        throw new DomainException('Tu carrito está vacío', 400);
    }

    // Calcular importes
    $items = [];

    foreach ($productos as $producto) {

        $producto['precio_unitario'] = round($producto['precio_unitario'], 2);

        $producto['subtotal'] = round(
            $producto['precio_unitario'] * $producto['cantidad'], 2
        );

        $subtotal += $producto['subtotal'];
        $items[] = $producto;
    }

    // Consultar porcentaje de impuestos
    $sql = "SELECT valor FROM configuracion_sistema
            WHERE clave = 'impuesto_porcentaje' LIMIT 1";

    $resultado = mysqli_query($conexion, $sql);
    $configuracion = mysqli_fetch_assoc($resultado);

    mysqli_free_result($resultado);

    $porcentaje = (float) ($configuracion['valor'] ?? 0);

    $subtotal = round($subtotal, 2);
    $impuestos = round($subtotal * $porcentaje / 100, 2);
    $total = round($subtotal + $impuestos, 2);

    // Registrar dirección de entrega
    $idDireccion = null;

    if ($tipo === 'domicilio') {

        $sql = "INSERT INTO direcciones
                (id_usuario, alias, direccion, referencias, es_principal)
                VALUES (?, 'Casa', ?, ?, 0)";

        $referencias = $referencias === '' ? null : $referencias;

        $stmt = mysqli_prepare($conexion, $sql);

        mysqli_stmt_bind_param($stmt, "iss",
            $idUsuario, $direccion, $referencias);

        mysqli_stmt_execute($stmt);

        $idDireccion = (int) mysqli_insert_id($conexion);

        mysqli_stmt_close($stmt);
    }

    // Registrar pedido
    $sql = "INSERT INTO pedidos
            (id_usuario, tipo_entrega, metodo_pago, id_direccion,
             subtotal, impuestos, total)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "issiddd",
        $idUsuario, $tipo, $metodoPago, $idDireccion,
        $subtotal, $impuestos, $total);

    mysqli_stmt_execute($stmt);

    $idPedido = (int) mysqli_insert_id($conexion);

    mysqli_stmt_close($stmt);

    // Preparar registro de productos
    $stmtDetalle = mysqli_prepare($conexion,
        "INSERT INTO pedido_detalle
         (id_pedido, id_producto, nombre_producto,
          precio_unitario, cantidad, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)");

    // Preparar registro de personalizaciones
    $stmtOpcion = mysqli_prepare($conexion,
        "INSERT INTO pedido_detalle_opciones
         (id_detalle, id_opcion, precio_extra)
         VALUES (?, ?, ?)");

    $resumen = [];

    foreach ($items as $item) {

        $idProducto = $item['id_producto'];
        $nombre = $item['nombre'];
        $precio = $item['precio_unitario'];
        $cantidad = $item['cantidad'];
        $importe = $item['subtotal'];

        mysqli_stmt_bind_param($stmtDetalle, "iisdid",
            $idPedido, $idProducto, $nombre,
            $precio, $cantidad, $importe);

        mysqli_stmt_execute($stmtDetalle);

        $idDetalle = (int) mysqli_insert_id($conexion);

        // Registrar opciones del producto
        foreach ($item['opciones'] as $opcion) {

            $idOpcion = $opcion['id_opcion'];
            $precioExtra = $opcion['precio_extra'];

            mysqli_stmt_bind_param($stmtOpcion, "iid",
                $idDetalle, $idOpcion, $precioExtra);

            mysqli_stmt_execute($stmtOpcion);
        }

        $resumen[] = [
            'cantidad' => $cantidad,
            'nombre' => $nombre
        ];
    }

    mysqli_stmt_close($stmtDetalle);
    mysqli_stmt_close($stmtOpcion);

    // Registrar notificación
    $titulo = "Recibimos tu pedido #$idPedido";

    $stmt = mysqli_prepare($conexion,
        "INSERT INTO notificaciones (id_usuario, id_pedido, titulo)
         VALUES (?, ?, ?)");

    mysqli_stmt_bind_param($stmt, "iis",
        $idUsuario, $idPedido, $titulo);

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Eliminar productos comprados del carrito
    $stmt = mysqli_prepare($conexion,
        "DELETE FROM carrito_items
         WHERE id_usuario = ? AND id_item = ?");

    foreach ($items as $item) {

        $idItem = $item['id_item'];

        mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idItem);
        mysqli_stmt_execute($stmt);
    }

    mysqli_stmt_close($stmt);

    // Confirmar cambios
    mysqli_commit($conexion);
    $transaccionActiva = false;

    responderPedido(201, [
        'ok' => true,
        'id_pedido' => $idPedido,
        'tipo_entrega' => $tipo,
        'subtotal' => $subtotal,
        'impuestos' => $impuestos,
        'total' => $total,
        'items' => $resumen
    ]);

} catch (DomainException $e) {

    if ($transaccionActiva) {
        mysqli_rollback($conexion);
    }

    if ($e->getCode() === 401) {
        destruirSesion();
    }

    responderPedido($e->getCode(), [
        'ok' => false,
        'error' => $e->getMessage()
    ]);

} catch (Throwable $e) {

    if ($transaccionActiva) {
        mysqli_rollback($conexion);
    }

    error_log('Error al crear pedido: ' . $e->getMessage());

    responderPedido(500, [
        'ok' => false,
        'error' => 'No se pudo crear el pedido'
    ]);
}