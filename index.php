<?php

require_once __DIR__ . '/Login/sesion.php';
verificarSesion('Login/login.php', 'admin');

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/filtros.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Generar token de seguridad
if (!isset($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

// Obtener los filtros
$q = trim((string) filter_input(INPUT_GET, 'q'));
$cat = max(0, (int) filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT));
$pagina = max(1, (int) filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT));

$porPagina = 10;
$like = '%' . $q . '%';

try {

    // Consultar las categorías con su número de productos
    $sql = "SELECT c.id_categoria, c.nombre, COUNT(p.id_producto) AS total
            FROM categorias c
            LEFT JOIN productos p ON p.id_categoria = c.id_categoria
            GROUP BY c.id_categoria, c.nombre, c.orden
            ORDER BY c.orden, c.nombre";

    $resCat = mysqli_query($conexion, $sql);
    $resCategorias = mysqli_fetch_all($resCat, MYSQLI_ASSOC);
    mysqli_free_result($resCat);

    // Contar los productos que cumplen los filtros
    $sql = "SELECT COUNT(*) FROM productos p
            WHERE p.nombre LIKE ?
            AND (? = 0 OR p.id_categoria = ?)";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "sii", $like, $cat, $cat);
    mysqli_stmt_execute($stmt);

    $resTotal = mysqli_stmt_get_result($stmt);
    $totalProductos = (int) mysqli_fetch_row($resTotal)[0];

    mysqli_free_result($resTotal);
    mysqli_stmt_close($stmt);

    // Calcular las páginas
    $totalPaginas = max(1, (int) ceil($totalProductos / $porPagina));
    $pagina = min($pagina, $totalPaginas);
    $offset = ($pagina - 1) * $porPagina;

    // Consultar los productos de la página actual
    $sql = "SELECT p.*, c.nombre AS categoria
            FROM productos p
            LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
            WHERE p.nombre LIKE ?
            AND (? = 0 OR p.id_categoria = ?)
            ORDER BY p.id_producto DESC
            LIMIT ? OFFSET ?";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "siiii", $like, $cat, $cat, $porPagina, $offset);
    mysqli_stmt_execute($stmt);

    $resProductos = mysqli_stmt_get_result($stmt);
    $resultado = mysqli_fetch_all($resProductos, MYSQLI_ASSOC);

    mysqli_free_result($resProductos);
    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No fue posible consultar los productos.');
}

// Datos para mostrar "Mostrando 1-10 de 34"
$primero = $totalProductos > 0 ? $offset + 1 : 0;
$ultimo = $offset + count($resultado);

// Páginas que se muestran en la paginación (2 antes y 2 después de la actual)
$desde = max(1, $pagina - 2);
$hasta = min($totalPaginas, $pagina + 2);

// Mensajes de las operaciones
$msg = (string) filter_input(INPUT_GET, 'msg');

$mensajes = [
    'creado' => 'Producto agregado correctamente.',
    'editado' => 'Producto actualizado correctamente.',
    'eliminado' => 'Producto eliminado correctamente.',
    'categoria_creada' => 'Categoría agregada correctamente.',
    'ubicacion_editada' => 'Ubicación actualizada correctamente.',
    'en_uso' => 'El producto está en pedidos o carritos. Desmarca la opción Disponible.',
    'error' => 'No fue posible eliminar el producto.',
    'no_encontrado' => 'El producto no existe.'
];

$mensaje = $mensajes[$msg] ?? '';

$claseMensaje = in_array($msg, ['en_uso', 'error', 'no_encontrado'], true)
    ? 'bg-red-100 border-red-400 text-red-800'
    : 'bg-green-100 border-green-500 text-green-800';

$base = '';
$titulo = 'Administrar productos';

include __DIR__ . '/includes/header.php';

?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-4">

    <h1 class="text-xl font-bold">Gestión de productos</h1>

    <div class="flex flex-wrap gap-2">

        <a href="ubicacion_editar.php"
           class="bg-durazno border border-moka rounded-xl px-4 py-2 text-sm font-semibold">
            Cambiar ubicación
        </a>

        <a href="crear_categoria.php"
           class="bg-durazno border border-moka rounded-xl px-4 py-2 text-sm font-semibold">
            + Agregar categoría
        </a>

        <a href="crear.php"
           class="bg-moka text-crema rounded-xl px-4 py-2 text-sm font-semibold">
            + Agregar producto
        </a>

    </div>

</div>

<?php if ($mensaje !== ''): ?>
    <p class="border rounded-xl p-3 mb-4 text-sm <?= $claseMensaje ?>">
        <?= htmlspecialchars($mensaje) ?>
    </p>
<?php endif; ?>

<!-- Filtro por categoría -->
<div class="flex flex-wrap gap-2 mb-4">

    <a href="<?= htmlspecialchars(urlAdmin('index.php', $q, 0, 1)) ?>"
       class="rounded-full border border-moka px-4 py-1.5 text-sm <?= $cat === 0 ? 'bg-moka text-crema' : 'bg-durazno' ?>">
        Todas
    </a>

    <?php foreach ($resCategorias as $c): ?>

        <a href="<?= htmlspecialchars(urlAdmin('index.php', $q, (int) $c['id_categoria'], 1)) ?>"
           class="rounded-full border border-moka px-4 py-1.5 text-sm <?= $cat === (int) $c['id_categoria'] ? 'bg-moka text-crema' : 'bg-durazno' ?>">
            <?= htmlspecialchars($c['nombre']) ?>
            (<?= (int) $c['total'] ?>)
        </a>

    <?php endforeach; ?>

</div>

<!-- Buscador -->
<form method="get" class="mb-4 flex gap-2">

    <?php if ($cat > 0): ?>
        <input type="hidden" name="cat" value="<?= $cat ?>">
    <?php endif; ?>

    <input type="text" name="q"
           value="<?= htmlspecialchars($q) ?>"
           placeholder="Buscar por nombre..."
           class="flex-1 bg-durazno border border-moka rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-cafe">

    <button type="submit" class="bg-durazno rounded-xl px-4 text-sm">
        Buscar
    </button>

</form>

<!-- Listado de productos -->
<div class="overflow-x-auto">

    <table class="w-full text-sm text-left">

        <thead>
            <tr class="border-b border-moka">
                <th class="py-2 pr-3">ID</th>
                <th class="py-2 pr-3">Vista previa</th>
                <th class="py-2 pr-3">Nombre</th>
                <th class="py-2 pr-3">Categoría</th>
                <th class="py-2 pr-3">Precio</th>
                <th class="py-2 pr-3">Destacado</th>
                <th class="py-2 pr-3">Estado</th>
                <th class="py-2">Acciones</th>
            </tr>
        </thead>

        <tbody>

        <?php foreach ($resultado as $row): ?>

            <tr class="border-b border-moka/20 align-middle">

                <td class="py-2 pr-3">
                    <?= (int) $row['id_producto'] ?>
                </td>

                <td class="py-2 pr-3">

                    <?php if (!empty($row['imagen_url']) && is_file(__DIR__ . '/../' . $row['imagen_url'])): ?>

                        <img src="../<?= htmlspecialchars($row['imagen_url']) ?>"
                             width="60" class="rounded-lg" alt="Vista previa">

                    <?php else: ?>

                        <div class="w-14 h-14 rounded-lg bg-durazno flex items-center justify-center">
                            ☕
                        </div>

                    <?php endif; ?>

                </td>

                <td class="py-2 pr-3">
                    <p class="font-semibold">
                        <?= htmlspecialchars($row['nombre']) ?>
                    </p>
                    <p class="text-xs max-w-xs truncate">
                        <?= htmlspecialchars($row['descripcion'] ?? '') ?>
                    </p>
                </td>

                <td class="py-2 pr-3">
                    <?= htmlspecialchars($row['categoria'] ?? '-') ?>
                </td>

                <td class="py-2 pr-3">
                    $<?= number_format((float) $row['precio'], 2) ?>
                </td>

                <td class="py-2 pr-3">
                    <?= $row['destacado'] ? 'Sí' : 'No' ?>
                </td>

                <td class="py-2 pr-3">
                    <?= $row['disponible'] ? 'Disponible' : 'No disponible' ?>
                </td>

                <td class="py-2">

                    <div class="flex gap-2">

                        <a href="<?= htmlspecialchars(urlAdmin('editar.php', $q, $cat, $pagina, ['id' => (int) $row['id_producto']])) ?>"
                           class="bg-durazno rounded-lg px-3 py-1">
                            Editar
                        </a>

                        <form method="post" action="eliminar.php"
                              onsubmit="return confirm('¿Eliminar este producto?');">

                            <input type="hidden" name="id"
                                   value="<?= (int) $row['id_producto'] ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">

                            <!-- Para regresar al mismo filtro y página -->
                            <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                            <input type="hidden" name="cat" value="<?= $cat ?>">
                            <input type="hidden" name="pagina" value="<?= $pagina ?>">

                            <button type="submit"
                                    class="bg-red-700 text-white rounded-lg px-3 py-1">
                                Eliminar
                            </button>

                        </form>

                    </div>

                </td>

            </tr>

        <?php endforeach; ?>

        <?php if (empty($resultado)): ?>
            <tr>
                <td colspan="8" class="py-6 text-center">
                    No se encontraron productos.
                </td>
            </tr>
        <?php endif; ?>

        </tbody>

    </table>

</div>

<!-- Paginación -->
<div class="flex flex-wrap items-center justify-between gap-3 mt-4 text-sm">

    <p>
        Mostrando <?= $primero ?>-<?= $ultimo ?> de <?= $totalProductos ?> productos
    </p>

    <?php if ($totalPaginas > 1): ?>

        <div class="flex flex-wrap gap-1">

            <?php if ($pagina > 1): ?>
                <a href="<?= htmlspecialchars(urlAdmin('index.php', $q, $cat, $pagina - 1)) ?>"
                   class="bg-durazno border border-moka rounded-lg px-3 py-1">
                    ← Anterior
                </a>
            <?php endif; ?>

            <?php for ($i = $desde; $i <= $hasta; $i++): ?>
                <a href="<?= htmlspecialchars(urlAdmin('index.php', $q, $cat, $i)) ?>"
                   class="border border-moka rounded-lg px-3 py-1 <?= $i === $pagina ? 'bg-moka text-crema' : 'bg-durazno' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($pagina < $totalPaginas): ?>
                <a href="<?= htmlspecialchars(urlAdmin('index.php', $q, $cat, $pagina + 1)) ?>"
                   class="bg-durazno border border-moka rounded-lg px-3 py-1">
                    Siguiente →
                </a>
            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>