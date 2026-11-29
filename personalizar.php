<?php

require_once __DIR__ . '/Login/sesion.php';

header('Cache-Control: no-store');

$metodo = $_SERVER['REQUEST_METHOD'];
$esPost = $metodo === 'POST';

if ($metodo !== 'GET' && !$esPost) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Validar sesión y permisos
if ($esPost) {
    verificarSesion('Login/login.php', 'cliente');
} elseif (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

$idProducto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
$esCliente = $idUsuario > 0 && ($_SESSION['rol'] ?? '') === 'cliente';

$error = '';
$esFavorito = false;
$grupos = [];
$transaccionActiva = false;

// Validar producto
if (!$idProducto || $idProducto <= 0) {
    header('Location: index.php#menu');
    exit;
}

// Validar token antes de agregar al carrito
if ($esPost) {

    $token = $_POST['csrf_token'] ?? '';
    $tokenSesion = $_SESSION['csrf_carrito'] ?? '';

    if (!is_string($token) || !is_string($tokenSesion) ||
        $tokenSesion === '' || !hash_equals($tokenSesion, $token)) {

        http_response_code(403);
        exit('Solicitud no válida.');
    }
}

// Generar tokens de seguridad
if ($esCliente) {

    if (empty($_SESSION['csrf_favoritos'])) {
        $_SESSION['csrf_favoritos'] = bin2hex(random_bytes(32));
    }

    if (empty($_SESSION['csrf_carrito'])) {
        $_SESSION['csrf_carrito'] = bin2hex(random_bytes(32));
    }
}

try {

    require_once __DIR__ . '/config/conexion.php';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Iniciar transacción al agregar al carrito
    if ($esPost) {

        mysqli_begin_transaction($conexion);
        $transaccionActiva = true;

        // Bloquear y validar usuario
        $stmt = mysqli_prepare($conexion,
            "SELECT activo, rol, contrasena_hash
             FROM usuarios WHERE id_usuario = ? FOR UPDATE");

        mysqli_stmt_bind_param($stmt, "i", $idUsuario);
        mysqli_stmt_execute($stmt);

        $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        mysqli_stmt_close($stmt);

        $firmaSesion = $_SESSION['firma_contrasena'] ?? '';

        if (!$usuario ||
            (int) $usuario['activo'] !== 1 ||
            $usuario['rol'] !== 'cliente' ||
            !is_string($firmaSesion) ||
            !hash_equals($firmaSesion,
                hash('sha256', $usuario['contrasena_hash'] ?? ''))) {

            mysqli_rollback($conexion);
            $transaccionActiva = false;

            finalizarSesion('Login/login.php', 'sesion_expirada');
        }
    }

    // Consultar producto disponible
    $sql = "SELECT id_producto, nombre, descripcion, precio, imagen_url
            FROM productos
            WHERE id_producto = ? AND disponible = 1";

    if ($esPost) {
        $sql .= " FOR UPDATE";
    }

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "i", $idProducto);
    mysqli_stmt_execute($stmt);

    $producto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    if (!$producto) {

        if ($transaccionActiva) {

            mysqli_rollback($conexion);
            $transaccionActiva = false;
        }

        header('Location: index.php#menu', true, 303);
        exit;
    }

    // Consultar personalizaciones del producto
    $sql = "SELECT o.id_opcion, o.tipo, o.nombre, o.precio_extra
            FROM producto_opciones po
            INNER JOIN opciones o ON po.id_opcion = o.id_opcion
            WHERE po.id_producto = ?
            ORDER BY o.id_opcion";

    if ($esPost) {
        $sql .= " FOR UPDATE";
    }

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "i", $idProducto);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    while ($opcion = mysqli_fetch_assoc($resultado)) {

        $grupos[$opcion['tipo']][$opcion['id_opcion']] = $opcion;
    }

    mysqli_stmt_close($stmt);

    // Consultar favoritos
    if ($esCliente) {

        $stmt = mysqli_prepare($conexion,
            "SELECT 1 FROM favoritos
             WHERE id_usuario = ? AND id_producto = ?");

        mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idProducto);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        $esFavorito = mysqli_stmt_num_rows($stmt) > 0;

        mysqli_stmt_close($stmt);
    }

    // Agregar producto al carrito
    if ($esPost) {

        $seleccion = $_POST['opciones'] ?? [];
        $seleccionadas = [];

        // Validar grupos de personalización
        if (!is_array($seleccion) || array_diff_key($seleccion, $grupos)) {

            throw new DomainException(
                'Las opciones seleccionadas no son válidas.'
            );
        }

        foreach ($grupos as $tipo => $opciones) {

            $valores = $seleccion[$tipo] ?? ($tipo === 'extra' ? [] : null);

            // Los extras permiten varias opciones
            if ($tipo !== 'extra') {
                $valores = [$valores];
            }

            if (!is_array($valores)) {

                throw new DomainException(
                    'Selecciona opciones válidas.'
                );
            }

            foreach ($valores as $valor) {

                if (!is_string($valor) || !ctype_digit($valor)) {

                    throw new DomainException(
                        'Selecciona las personalizaciones requeridas.'
                    );
                }

                $idOpcion = (int) $valor;

                if (!isset($opciones[$idOpcion]) ||
                    isset($seleccionadas[$idOpcion])) {

                    throw new DomainException(
                        'Una opción seleccionada no es válida.'
                    );
                }

                $seleccionadas[$idOpcion] = true;
            }
        }

        // Registrar producto
        $stmt = mysqli_prepare($conexion,
            "INSERT INTO carrito_items
             (id_usuario, id_producto, cantidad)
             VALUES (?, ?, 1)");

        mysqli_stmt_bind_param($stmt, "ii", $idUsuario, $idProducto);
        mysqli_stmt_execute($stmt);

        $idItem = (int) mysqli_insert_id($conexion);

        mysqli_stmt_close($stmt);

        // Registrar personalizaciones
        $stmt = mysqli_prepare($conexion,
            "INSERT INTO carrito_item_opciones
             (id_item, id_opcion)
             VALUES (?, ?)");

        foreach ($seleccionadas as $idOpcion => $valor) {

            mysqli_stmt_bind_param($stmt, "ii", $idItem, $idOpcion);
            mysqli_stmt_execute($stmt);
        }

        mysqli_stmt_close($stmt);

        // Confirmar cambios
        mysqli_commit($conexion);

        $transaccionActiva = false;

        // Redirigir al carrito
        header('Location: carrito/index.php', true, 303);
        exit;
    }

} catch (DomainException $e) {

    if ($transaccionActiva) {
        mysqli_rollback($conexion);
    }

    http_response_code(400);

    $error = $e->getMessage();

} catch (Throwable $e) {

    if ($transaccionActiva) {

        try {

            mysqli_rollback($conexion);

        } catch (Throwable $errorRollback) {

            error_log(
                'Error al revertir carrito: ' . $errorRollback->getMessage()
            );
        }
    }

    error_log('Error al personalizar producto: ' . $e->getMessage());

    http_response_code(500);
    exit('No fue posible procesar el producto.');
}

// Nombres de las personalizaciones
$tipos = [
    'tamano' => 'Tamaño',
    'leche' => 'Leche',
    'extra' => 'Extras',
    'preparacion' => 'Preparación'
];

$titulo = 'Personalizar - Coffee Shop';

include __DIR__ . '/includes/header.php';

?>

<div class="max-w-6xl mx-auto w-full px-4 md:px-6 py-6">

    <a href="index.php#menu"
       class="text-xs text-secundario hover:text-cafe mb-5 inline-block">

        <i class="bi bi-arrow-left"></i>
        Menú / Personalización

    </a>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8">

        <!-- Imagen del producto -->
        <div class="relative rounded-2xl overflow-hidden bg-crema min-h-64 md:min-h-[420px]">

            <?php if (!empty($producto['imagen_url']) &&
                      is_file(__DIR__ . '/' . $producto['imagen_url'])): ?>

                <img src="<?= htmlspecialchars($producto['imagen_url']) ?>"
                     alt="<?= htmlspecialchars($producto['nombre']) ?>"
                     class="absolute inset-0 w-full h-full object-cover">

            <?php else: ?>

                <div class="absolute inset-0 flex items-center justify-center text-6xl">

                    <i class="bi bi-cup-hot"></i>

                </div>

            <?php endif; ?>

            <!-- Favoritos -->
            <?php if ($esCliente): ?>

                <form method="post"
                      action="Favoritos/<?= $esFavorito ? 'eliminar_favorito.php' : 'agregar_favorito.php' ?>"
                      class="absolute top-3 right-3">

                    <input type="hidden"
                           name="id_producto"
                           value="<?= $idProducto ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_favoritos']) ?>">

                    <input type="hidden"
                           name="origen"
                           value="catalogo">

                    <button type="submit"
                            aria-label="<?= $esFavorito ? 'Quitar favorito' : 'Agregar favorito' ?>"
                            class="w-9 h-9 bg-white rounded-full flex items-center justify-center shadow-sm">

                        <i class="bi <?= $esFavorito ? 'bi-heart-fill text-cafe' : 'bi-heart text-moka' ?>"></i>

                    </button>

                </form>

            <?php elseif (!$idUsuario): ?>

                <a href="Login/login.php"
                   aria-label="Inicia sesión para guardar favoritos"
                   class="absolute top-3 right-3 w-9 h-9 bg-white rounded-full flex items-center justify-center shadow-sm">

                    <i class="bi bi-heart"></i>

                </a>

            <?php endif; ?>

        </div>

        <!-- Información del producto -->
        <section class="flex flex-col gap-4">

            <div class="flex items-start justify-between gap-3">

                <h1 class="text-lg font-bold">

                    <?= htmlspecialchars($producto['nombre']) ?>

                </h1>

                <span class="font-bold text-sm whitespace-nowrap">

                    $<?= number_format($producto['precio'], 2) ?>

                </span>

            </div>

            <p class="text-sm leading-relaxed">

                <?= htmlspecialchars($producto['descripcion'] ?? '') ?>

            </p>

            <!-- Mensajes de error -->
            <?php if ($error !== ''): ?>

                <p class="text-sm text-red-600" role="alert">

                    <?= htmlspecialchars($error) ?>

                </p>

            <?php endif; ?>

            <!-- Formulario de personalización -->
            <form method="post"
                  action="personalizar.php?id=<?= $idProducto ?>"
                  class="flex flex-col gap-4">

                <?php if ($esCliente): ?>

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_carrito']) ?>">

                <?php endif; ?>

                <?php if ($grupos): ?>

                    <h2 class="font-semibold text-sm">
                        Personalización
                    </h2>

                <?php endif; ?>

                <?php foreach ($grupos as $tipo => $opciones): ?>

                    <fieldset>

                        <legend class="block text-xs font-semibold mb-2">

                            <?= htmlspecialchars($tipos[$tipo] ?? $tipo) ?>

                        </legend>

                        <div class="flex flex-wrap gap-2 text-xs">

                            <?php $primero = true; ?>

                            <?php foreach ($opciones as $opcion): ?>

                                <label class="rounded-full bg-durazno px-3 py-2 cursor-pointer">

                                    <input type="<?= $tipo === 'extra' ? 'checkbox' : 'radio' ?>"
                                           name="opciones[<?= htmlspecialchars($tipo) ?>]<?= $tipo === 'extra' ? '[]' : '' ?>"
                                           value="<?= (int) $opcion['id_opcion'] ?>"
                                           <?= $tipo !== 'extra' && $primero ? 'checked' : '' ?>>

                                    <?= htmlspecialchars($opcion['nombre']) ?>

                                    <?php if ($opcion['precio_extra'] > 0): ?>

                                        (+$<?= number_format($opcion['precio_extra'], 2) ?>)

                                    <?php endif; ?>

                                </label>

                                <?php $primero = false; ?>

                            <?php endforeach; ?>

                        </div>

                    </fieldset>

                <?php endforeach; ?>

                <!-- Agregar al carrito -->
                <?php if ($esCliente): ?>

                    <button type="submit"
                            class="w-full rounded-lg bg-moka text-white py-3 text-xs font-semibold hover:opacity-90">

                        AGREGAR AL CARRITO

                    </button>

                <?php elseif (!$idUsuario): ?>

                    <a href="Login/login.php?error=carrito"
                       class="block text-center rounded-lg bg-moka text-white py-3 text-xs font-semibold">

                        INICIA SESIÓN PARA AGREGAR AL CARRITO

                    </a>

                <?php else: ?>

                    <p class="text-sm text-secundario">

                        Solo los clientes pueden realizar compras.

                    </p>

                <?php endif; ?>

            </form>

        </section>

    </div>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>