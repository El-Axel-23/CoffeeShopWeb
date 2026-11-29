<?php

require_once __DIR__ . '/../Login/sesion.php';

verificarSesion('../Login/login.php');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$idUsuario = (int) $_SESSION['id_usuario'];

try {

    // Consultar los pedidos del usuario
    $sql = "SELECT id_pedido, fecha, total, estado
            FROM pedidos
            WHERE id_usuario = ?
            ORDER BY fecha DESC, id_pedido DESC";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $pedidos = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt), MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

    // Consultar los productos comprados
    $sql = "SELECT d.id_pedido, d.nombre_producto, d.cantidad
            FROM pedido_detalle d
            INNER JOIN pedidos p ON d.id_pedido = p.id_pedido
            WHERE p.id_usuario = ?
            ORDER BY d.id_detalle";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $productosPedido = [];

    // Agrupar productos por pedido
    while ($detalle = mysqli_fetch_assoc($resultado)) {

        $productosPedido[$detalle['id_pedido']][] =
            $detalle['cantidad'] . ' ' . $detalle['nombre_producto'];
    }

    mysqli_stmt_close($stmt);

    // Consultar cantidad del carrito
    $sql = "SELECT COALESCE(SUM(cantidad), 0)
            FROM carrito_items WHERE id_usuario = ?";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $cantidadCarrito = 0;

    mysqli_stmt_bind_result($stmt, $cantidadCarrito);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

} catch (RuntimeException $e) {

    error_log('Error al consultar pedidos: ' . $e->getMessage());

    http_response_code(500);
    exit('No fue posible consultar los pedidos.');
}

// Obtener iniciales del usuario
$palabras = preg_split('/\s+/', trim($_SESSION['nombre_completo']));

$iniciales = mb_strtoupper(
    mb_substr($palabras[0], 0, 1) .
    mb_substr($palabras[1] ?? '', 0, 1)
);

// Estados de los pedidos
$estados = [
    'pendiente' => 'Pendiente',
    'en_preparacion' => 'En preparación',
    'listo' => 'Listo',
    'en_camino' => 'En camino',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado'
];

// Generar tarjetas de pedidos
ob_start();

?>

<?php foreach ($pedidos as $pedido): ?>

    <?php

    $idPedido = (int) $pedido['id_pedido'];

    $fecha = date('d/m/Y', strtotime($pedido['fecha']));

    $estado = $estados[$pedido['estado']] ?? 'Desconocido';

    $claseEstado = isset($estados[$pedido['estado']])
        ? 'estado-' . str_replace('_', '-', $pedido['estado'])
        : '';

    $resumenProductos = implode(', ',
        $productosPedido[$idPedido] ?? []);

    if ($resumenProductos === '') {
        $resumenProductos = 'Sin detalle de productos disponible.';
    }

    ?>

    <div class="col-12 col-md-6">

        <a href="detalle_pedido.php?id_pedido=<?= $idPedido ?>"
           class="tarjeta-pedido"
           aria-label="Ver detalle del pedido <?= $idPedido ?>">

            <p class="encabezado-pedido">
                Pedido #<?= $idPedido ?> · <?= htmlspecialchars($fecha) ?>
            </p>

            <p class="productos-pedido">
                <?= htmlspecialchars($resumenProductos) ?>
            </p>

            <p class="total-pedido">
                Total: $<?= number_format($pedido['total'], 2) ?>
            </p>

            <span class="estado-pedido <?= $claseEstado ?>">
                <?= htmlspecialchars($estado) ?>
            </span>

        </a>

    </div>

<?php endforeach; ?>

<?php

$listaPedidos = ob_get_clean();

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/mis_pedidos.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista de pedidos.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{iniciales}}' => htmlspecialchars($iniciales),
    '{{cantidad_carrito}}' => (string) $cantidadCarrito,
    '{{clase_vacio}}' => !$pedidos ? '' : 'd-none',
    '{{clase_lista}}' => !$pedidos ? 'd-none' : '',
    '{{lista_pedidos}}' => $listaPedidos
]);