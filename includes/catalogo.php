<?php

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Comprobar la sesión del cliente
$sesionActiva = session_status() === PHP_SESSION_ACTIVE
    && isset($_SESSION['id_usuario']);

$puedeFavoritos = $sesionActiva && ($_SESSION['rol'] ?? '') === 'cliente';

$favoritosUsuario = [];
$resDestacados = [];
$resMenu = [];

// Obtener los filtros
$q = $q ?? '';
$cat = max(0, (int) ($cat ?? 0));
$filtrando = $q !== '' || $cat > 0;
$like = '%' . $q . '%';

try {

    // Consultar los favoritos
    if ($puedeFavoritos) {

        if (!isset($_SESSION['csrf_favoritos'])) {
            $_SESSION['csrf_favoritos'] = bin2hex(random_bytes(32));
        }

        $idUsuario = (int) $_SESSION['id_usuario'];
        $idFavorito = 0;

        $stmt = mysqli_prepare($conexion,
            "SELECT id_producto FROM favoritos WHERE id_usuario = ?");

        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $idFavorito);

        while (mysqli_stmt_fetch($stmt)) {
            $favoritosUsuario[(int) $idFavorito] = true;
        }

        mysqli_stmt_close($stmt);
    }

    // Consultar los productos disponibles
    $sql = "SELECT * FROM productos
            WHERE disponible = 1
            AND nombre LIKE ?
            AND (? = 0 OR id_categoria = ?)
            ORDER BY id_producto";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "sii", $like, $cat, $cat);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    // Separar los productos destacados y normales
    while ($producto = mysqli_fetch_assoc($resultado)) {

        if (!$filtrando && $producto['destacado']) {
            $resDestacados[] = $producto;
        } else {
            $resMenu[] = $producto;
        }
    }

    mysqli_free_result($resultado);
    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit('No fue posible consultar el catálogo.');
}

// Mostrar el corazón de favoritos
function mostrarCorazonCatalogo($idProducto, $esFavorito, $sesionActiva) {

    $accion = $esFavorito
        ? 'Favoritos/eliminar_favorito.php'
        : 'Favoritos/agregar_favorito.php';

    $icono = $esFavorito ? 'bi-heart-fill text-cafe' : 'bi-heart text-moka';

    $clase = 'w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm hover:bg-crema';

    ?>

    <?php if ($sesionActiva): ?>

        <form method="post" action="<?= $accion ?>" class="absolute top-2 right-2">

            <input type="hidden" name="id_producto" value="<?= (int) $idProducto ?>">
            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_favoritos']) ?>">
            <input type="hidden" name="origen" value="catalogo">

            <button type="submit" class="<?= $clase ?>"
                    aria-label="<?= $esFavorito ? 'Quitar favorito' : 'Agregar favorito' ?>"
                    aria-pressed="<?= $esFavorito ? 'true' : 'false' ?>">

                <i class="bi <?= $icono ?> text-sm"></i>

            </button>
        </form>

    <?php else: ?>

        <a href="Login/login.php" class="absolute top-2 right-2 <?= $clase ?>"
           aria-label="Iniciar sesión para guardar favoritos">
            <i class="bi bi-heart text-sm"></i>
        </a>

    <?php endif; ?>

    <?php
}

// Mostrar tarjeta del producto
function mostrarProductoCatalogo($p, $favoritos, $sesionActiva, $destacado = false) {

    $idProducto = (int) $p['id_producto'];
    $esFavorito = isset($favoritos[$idProducto]);

    $claseTarjeta = $destacado
        ? 'flex min-h-52 md:min-h-60'
        : 'flex flex-col h-full';

    $claseImagen = $destacado
        ? 'w-1/2 shrink-0'
        : 'aspect-[3/2]';

    $claseContenido = $destacado
        ? 'w-1/2 p-4 md:p-5'
        : 'p-3 md:p-4 flex-1';

    ?>

    <article class="bg-white border border-borde rounded-2xl overflow-hidden <?= $claseTarjeta ?>">

        <div class="relative bg-crema <?= $claseImagen ?>">

            <?php if (!empty($p['imagen_url']) && is_file(__DIR__ . '/../' . $p['imagen_url'])): ?>

                <img src="<?= htmlspecialchars($p['imagen_url']) ?>"
                     alt="<?= htmlspecialchars($p['nombre']) ?>"
                     class="absolute inset-0 w-full h-full object-cover">

            <?php else: ?>

                <div class="absolute inset-0 flex items-center justify-center text-4xl">
                    ☕
                </div>

            <?php endif; ?>

            <?php mostrarCorazonCatalogo($idProducto, $esFavorito, $sesionActiva); ?>

        </div>

        <div class="<?= $claseContenido ?> flex flex-col gap-3">

            <div>
                <h3 class="text-sm font-bold mb-2">
                    <?= htmlspecialchars($p['nombre']) ?>
                </h3>

                <p class="text-xs leading-relaxed">
                    <?= htmlspecialchars($p['descripcion'] ?? '') ?>
                </p>
            </div>

            <div class="flex items-center justify-between gap-2 <?= $destacado ? '' : 'mt-auto' ?>">

                <span class="text-sm font-bold text-cafe">
                    $<?= number_format((float) $p['precio'], 2) ?>
                </span>

                <a href="personalizar.php?id=<?= $idProducto ?>"
                   class="w-9 h-9 rounded-xl bg-cafe text-white flex items-center justify-center hover:bg-cafeHover transition-colors shrink-0"
                   aria-label="Personalizar producto">

                    <i class="bi bi-plus-lg text-base"></i>
                </a>

            </div>
        </div>

    </article>

    <?php
}

?>

<!-- Cafés destacados -->
<?php if (!empty($resDestacados)): ?>

    <h2 class="text-sm font-semibold mb-5">
        CAFÉS DESTACADOS DE HOY (<?= count($resDestacados) ?>)
    </h2>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-8">

        <?php foreach ($resDestacados as $p): ?>
            <?php mostrarProductoCatalogo($p, $favoritosUsuario, $puedeFavoritos, true); ?>
        <?php endforeach; ?>

    </div>

<?php endif; ?>

<!-- Menú completo -->
<h2 id="menu" class="text-sm font-semibold mb-5">
    <?= $filtrando ? 'RESULTADOS' : 'MENÚ COMPLETO' ?>
</h2>

<?php if (!empty($resMenu)): ?>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-5">

        <?php foreach ($resMenu as $p): ?>
            <?php mostrarProductoCatalogo($p, $favoritosUsuario, $puedeFavoritos); ?>
        <?php endforeach; ?>

    </div>

<?php else: ?>

    <p class="text-sm text-secundario py-5">
        No encontramos productos. Prueba con otra búsqueda o categoría.
    </p>

<?php endif; ?>