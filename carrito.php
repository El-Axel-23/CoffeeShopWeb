<?php

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/Login/sesion.php';

// Enviar respuesta JSON
function responderCarrito($codigo, $datos) {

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

    responderCarrito(405, [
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

    responderCarrito(401, [
        'ok' => false,
        'error' => 'Debes iniciar sesión'
    ]);
}

// Obtener usuario desde la sesión
$idUsuario = (int) $_SESSION['id_usuario'];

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

        responderCarrito(401, [
            'ok' => false,
            'error' => 'Tu sesión ya no es válida'
        ]);
    }

    // Validar permisos
    if ($usuario['rol'] !== 'cliente') {

        responderCarrito(403, [
            'ok' => false,
            'error' => 'No tienes permiso para consultar el carrito'
        ]);
    }

    // Actualizar actividad del usuario
    $_SESSION['ultima_actividad'] = time();

    // Consultar productos y opciones del carrito
    $sql = "SELECT c.id_item,
                   c.id_producto,
                   c.cantidad,
                   p.nombre,
                   p.precio,
                   p.imagen_url,
                   o.id_opcion,
                   o.tipo AS tipo_opcion,
                   o.nombre AS nombre_opcion,
                   o.precio_extra
            FROM carrito_items c
            INNER JOIN productos p
                ON c.id_producto = p.id_producto
            LEFT JOIN carrito_item_opciones cio
                ON c.id_item = cio.id_item
            LEFT JOIN opciones o
                ON cio.id_opcion = o.id_opcion
            WHERE c.id_usuario = ?
            ORDER BY c.id_item, o.id_opcion";

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    $productos = [];
    $subtotal = 0;
    $cantidadTotal = 0;

    // Agrupar productos y personalizaciones
    while ($fila = mysqli_fetch_assoc($resultado)) {

        $idItem = (int) $fila['id_item'];

        // Agregar producto
        if (!isset($productos[$idItem])) {

            $productos[$idItem] = [
                'id_item' => $idItem,
                'id_producto' => (int) $fila['id_producto'],
                'nombre' => $fila['nombre'],
                'imagen_url' => $fila['imagen_url'],
                'precio_unitario' => (float) $fila['precio'],
                'cantidad' => (int) $fila['cantidad'],
                'subtotal' => 0,
                'detalle' => '',
                'opciones' => []
            ];
        }

        // Agregar opciones seleccionadas
        if ($fila['id_opcion'] !== null) {

            $precioExtra = (float) $fila['precio_extra'];

            $productos[$idItem]['precio_unitario'] += $precioExtra;

            $productos[$idItem]['opciones'][] = [
                'id_opcion' => (int) $fila['id_opcion'],
                'tipo' => $fila['tipo_opcion'],
                'nombre' => $fila['nombre_opcion'],
                'precio_extra' => $precioExtra
            ];
        }
    }

    mysqli_stmt_close($stmt);

    // Calcular importes y generar detalles
    $items = [];

    foreach ($productos as $producto) {

        $detalles = [];

        // Obtener nombres de las opciones
        foreach ($producto['opciones'] as $opcion) {

            $detalles[] = $opcion['nombre'];
        }

        // Generar descripción de las personalizaciones
        $producto['detalle'] = implode(' · ', $detalles);

        // Calcular precio unitario
        $producto['precio_unitario'] = round(
            $producto['precio_unitario'], 2
        );

        // Calcular subtotal del producto
        $producto['subtotal'] = round(
            $producto['precio_unitario'] * $producto['cantidad'],
            2
        );

        // Acumular subtotal y cantidad
        $subtotal += $producto['subtotal'];

        $cantidadTotal += $producto['cantidad'];

        $items[] = $producto;
    }

    // Consultar porcentaje de impuestos
    $sql = "SELECT valor
            FROM configuracion_sistema
            WHERE clave = 'impuesto_porcentaje'
            LIMIT 1";

    $resultado = mysqli_query($conexion, $sql);

    $configuracion = mysqli_fetch_assoc($resultado);

    mysqli_free_result($resultado);

    $porcentajeImpuesto = (float) ($configuracion['valor'] ?? 0);

    // Calcular total del carrito
    $subtotal = round($subtotal, 2);

    $impuestos = round(
        $subtotal * $porcentajeImpuesto / 100,
        2
    );

    $total = round($subtotal + $impuestos, 2);

    // Enviar datos del carrito
    responderCarrito(200, [
        'ok' => true,
        'items' => $items,
        'cantidad_total' => $cantidadTotal,
        'subtotal' => $subtotal,
        'impuestos' => $impuestos,
        'total' => $total
    ]);

} catch (Throwable $e) {

    error_log(
        'Error al consultar carrito: ' . $e->getMessage()
    );

    responderCarrito(500, [
        'ok' => false,
        'error' => 'No se pudo leer el carrito'
    ]);
}