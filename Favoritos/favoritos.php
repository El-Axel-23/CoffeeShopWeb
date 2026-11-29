<?php

require_once __DIR__ . '/../Login/sesion.php';
verificarSesion('../Login/login.php', 'cliente');

require_once __DIR__ . '/../config/conexion.php';

header('Cache-Control: no-store');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$idUsuario = (int) $_SESSION['id_usuario'];

// Generar token de seguridad
if (!isset($_SESSION['csrf_favoritos'])) {
    $_SESSION['csrf_favoritos'] = bin2hex(random_bytes(32));
}

try {

    // Consultar los favoritos
    $sql = "SELECT p.id_producto, p.nombre, p.descripcion,
                   p.precio, p.imagen_url, p.disponible
            FROM favoritos f
            INNER JOIN productos p ON f.id_producto = p.id_producto
            WHERE f.id_usuario = ?
            ORDER BY f.fecha DESC";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $favoritos = mysqli_fetch_all($resultado, MYSQLI_ASSOC);

    mysqli_free_result($resultado);
    mysqli_stmt_close($stmt);

    // Consultar cantidad del carrito
    $sql = "SELECT COALESCE(SUM(cantidad), 0)
            FROM carrito_items WHERE id_usuario = ?";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $cantidadCarrito);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit('No fue posible obtener los datos.');
}

// Obtener las iniciales
$palabras = preg_split('/\s+/', trim($_SESSION['nombre_completo']));

$iniciales = mb_strtoupper(
    mb_substr($palabras[0], 0, 1) .
    mb_substr($palabras[1] ?? '', 0, 1)
);

// Mensajes de las operaciones
$estado = $_SESSION['estado_favoritos'] ?? '';

$mensajes = [
    'eliminado' => 'Producto eliminado de tus favoritos.',
    'agregado' => 'Producto agregado a tus favoritos.',
    'error' => 'No fue posible realizar la operación.'
];

$mensaje = $mensajes[$estado] ?? '';
$tipoMensaje = $estado === 'error' ? 'alert-danger' : 'alert-success';

unset($_SESSION['estado_favoritos']);

// Generar las tarjetas de favoritos
ob_start();

?>

<?php foreach ($favoritos as $p): ?>

    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
        <article class="tarjeta-favorito">

            <?php if (!empty($p['imagen_url']) && is_file(__DIR__ . '/../' . $p['imagen_url'])): ?>

                <img src="../<?= htmlspecialchars($p['imagen_url']) ?>"
                     alt="<?= htmlspecialchars($p['nombre']) ?>"
                     class="imagen-producto">

            <?php else: ?>

                <div class="imagen-producto d-flex align-items-center justify-content-center bg-light">
                    <i class="bi bi-cup-hot fs-1"></i>
                </div>

            <?php endif; ?>

            <!-- Eliminar favorito -->
            <form method="post" action="eliminar_favorito.php" class="form-eliminar-favorito">

                <input type="hidden" name="id_producto"
                       value="<?= (int) $p['id_producto'] ?>">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_favoritos']) ?>">

                <button type="submit" class="boton-eliminar" aria-label="Quitar de favoritos">
                    <i class="bi bi-heart-fill"></i>
                </button>

            </form>

            <div class="informacion-producto">

                <h2 class="nombre-producto">
                    <?= htmlspecialchars($p['nombre']) ?>
                </h2>

                <p class="descripcion-producto">
                    <?= htmlspecialchars($p['descripcion'] ?? '') ?>
                </p>

                <?php if (!(int) $p['disponible']): ?>
                    <p class="text-danger small">Producto no disponible</p>
                <?php endif; ?>

                <span class="precio-producto">
                    $<?= number_format((float) $p['precio'], 2) ?>
                </span>

            </div>

        </article>
    </div>

<?php endforeach; ?>

<?php

$listaFavoritos = ob_get_clean();

// Cargar la vista HTML
$html = file_get_contents(__DIR__ . '/favoritos.html');

if ($html === false || trim($html) === '') {
    http_response_code(500);
    exit('No fue posible cargar la vista de favoritos.');
}

// Enviar los datos a la vista
echo strtr($html, [
    '{{iniciales}}' => htmlspecialchars($iniciales),
    '{{cantidad_carrito}}' => (string) $cantidadCarrito,
    '{{mensaje}}' => htmlspecialchars($mensaje),
    '{{tipo_mensaje}}' => $tipoMensaje,
    '{{clase_mensaje}}' => $mensaje === '' ? 'd-none' : '',
    '{{clase_vacio}}' => empty($favoritos) ? '' : 'd-none',
    '{{clase_lista}}' => empty($favoritos) ? 'd-none' : '',
    '{{lista_favoritos}}' => $listaFavoritos
]);