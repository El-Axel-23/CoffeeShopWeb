<?php

require_once __DIR__ . '/../Login/sesion.php';

verificarSesion('../Login/login.php');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$idUsuario = (int) $_SESSION['id_usuario'];
$idPedido = filter_input(INPUT_GET, 'id_pedido', FILTER_VALIDATE_INT);

// Validar identificador del pedido
if (!$idPedido || $idPedido <= 0) {
    header('Location: mis_pedidos.php');
    exit;
}

try {

    // Consultar pedido y cantidad del carrito
    $sql = "SELECT p.*,
                   (SELECT COALESCE(SUM(cantidad), 0)
                    FROM carrito_items
                    WHERE id_usuario = p.id_usuario) AS cantidad_carrito
            FROM pedidos p
            WHERE p.id_pedido = ? AND p.id_usuario = ?";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $idPedido, $idUsuario);
    mysqli_stmt_execute($stmt);

    $pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    // Comprobar que el pedido pertenezca al usuario
    if (!$pedido) {
        header('Location: mis_pedidos.php');
        exit;
    }

    // Consultar productos comprados
    $sql = "SELECT d.id_detalle, d.nombre_producto,
                   d.precio_unitario, d.cantidad,
                   d.subtotal, p.imagen_url
            FROM pedido_detalle d
            LEFT JOIN productos p ON d.id_producto = p.id_producto
            WHERE d.id_pedido = ?
            ORDER BY d.id_detalle";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idPedido);
    mysqli_stmt_execute($stmt);

    $productos = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt), MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

    // Consultar personalizaciones
    $sql = "SELECT d.id_detalle, o.nombre, po.precio_extra
            FROM pedido_detalle_opciones po
            INNER JOIN opciones o ON po.id_opcion = o.id_opcion
            INNER JOIN pedido_detalle d ON po.id_detalle = d.id_detalle
            WHERE d.id_pedido = ?";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idPedido);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $opcionesProducto = [];

    // Agrupar opciones por producto
    while ($opcion = mysqli_fetch_assoc($resultado)) {

        $texto = $opcion['nombre'];

        if ($opcion['precio_extra'] > 0) {
            $texto .= ' (+$' . number_format($opcion['precio_extra'], 2) . ')';
        }

        $opcionesProducto[$opcion['id_detalle']][] = $texto;
    }

    mysqli_stmt_close($stmt);

} catch (RuntimeException $e) {

    error_log('Error al consultar pedido: ' . $e->getMessage());

    http_response_code(500);
    exit('No fue posible consultar el pedido.');
}

// Obtener iniciales del usuario
$palabras = preg_split('/\s+/', trim($_SESSION['nombre_completo']));

$iniciales = mb_strtoupper(
    mb_substr($palabras[0], 0, 1) .
    mb_substr($palabras[1] ?? '', 0, 1)
);

// Estados del pedido
$estados = [
    'pendiente' => 'Pendiente',
    'en_preparacion' => 'En preparación',
    'listo' => 'Listo',
    'en_camino' => 'En camino',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado'
];

$estado = $estados[$pedido['estado']] ?? 'Desconocido';

$claseEstado = isset($estados[$pedido['estado']])
    ? 'estado-' . str_replace('_', '-', $pedido['estado'])
    : '';

// Tipos de entrega
$entregas = [
    'en_cafeteria' => 'En cafetería',
    'domicilio' => 'Entrega a domicilio'
];

// Métodos de pago
$metodosPago = [
    'efectivo_cafeteria' => 'Efectivo en cafetería',
    'efectivo_domicilio' => 'Efectivo a domicilio'
];

$tipoEntrega = $entregas[$pedido['tipo_entrega']] ?? 'No especificado';
$metodoPago = $metodosPago[$pedido['metodo_pago']] ?? 'No especificado';

$fechaPedido = date('d/m/Y · h:i A', strtotime($pedido['fecha']));

// Generar lista de productos
ob_start();

?>

<?php if (!$productos): ?>

    <p class="text-muted small">
        No hay productos disponibles para mostrar.
    </p>

<?php endif; ?>

<?php foreach ($productos as $producto): ?>

    <?php

    $textoOpciones = implode(', ',
        $opcionesProducto[$producto['id_detalle']] ?? []);

    $imagen = $producto['imagen_url'] ?? '';

    ?>

    <div class="producto-detalle">

        <?php if ($imagen !== '' && is_file(__DIR__ . '/../' . $imagen)): ?>

            <img src="../<?= htmlspecialchars($imagen) ?>"
                 alt="<?= htmlspecialchars($producto['nombre_producto']) ?>"
                 class="imagen-producto">

        <?php else: ?>

            <div class="imagen-producto imagen-sin-producto">
                <i class="bi bi-cup-hot"></i>
            </div>

        <?php endif; ?>

        <div class="informacion-producto">

            <h4 class="nombre-producto">
                <?= htmlspecialchars($producto['nombre_producto']) ?>
            </h4>

            <?php if ($textoOpciones !== ''): ?>

                <p class="opciones-producto">
                    <?= htmlspecialchars($textoOpciones) ?>
                </p>

            <?php endif; ?>

            <p class="cantidad-producto">
                Cantidad: <?= (int) $producto['cantidad'] ?>
            </p>

            <p class="precio-unitario">
                Precio unitario: $<?= number_format($producto['precio_unitario'], 2) ?>
            </p>

        </div>

        <span class="precio-producto">
            $<?= number_format($producto['subtotal'], 2) ?>
        </span>

    </div>

<?php endforeach; ?>

<?php

$listaProductos = ob_get_clean();

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/detalle_pedido.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista del pedido.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{iniciales}}' => htmlspecialchars($iniciales),
    '{{cantidad_carrito}}' => (string) $pedido['cantidad_carrito'],
    '{{id_pedido}}' => (string) $idPedido,
    '{{fecha_pedido}}' => htmlspecialchars($fechaPedido),
    '{{estado_pedido}}' => htmlspecialchars($estado),
    '{{clase_estado}}' => $claseEstado,
    '{{lista_productos}}' => $listaProductos,
    '{{tipo_entrega}}' => htmlspecialchars($tipoEntrega),
    '{{metodo_pago}}' => htmlspecialchars($metodoPago),
    '{{subtotal}}' => number_format($pedido['subtotal'], 2),
    '{{impuestos}}' => number_format($pedido['impuestos'], 2),
    '{{total}}' => number_format($pedido['total'], 2)
]);