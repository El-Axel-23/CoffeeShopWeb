<?php

require_once __DIR__ . '/../Login/sesion.php';
verificarSesion('../Login/login.php', 'admin');

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/filtros.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Generar token de seguridad
if (!isset($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

// Obtener el ID del producto
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Obtener los filtros del listado para regresar al mismo lugar
$q = trim((string) filter_input(INPUT_GET, 'q'));
$cat = max(0, (int) filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT));
$pagina = max(1, (int) filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT));
$urlListado = urlAdmin('index.php', $q, $cat, $pagina);

if (!$id || $id <= 0) {
    header('Location: index.php');
    exit;
}

// Consultar el producto y las categorías
try {
    $stmt = mysqli_prepare($conexion,
        "SELECT * FROM productos WHERE id_producto = ?");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $producto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    if (!$producto) {
        header('Location: index.php');
        exit;
    }

    $resultado = mysqli_query($conexion,
        "SELECT id_categoria, nombre FROM categorias ORDER BY orden, nombre");

    $resCategorias = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    mysqli_free_result($resultado);

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No fue posible obtener los datos.');
}

// Obtener los datos actuales
$error = '';
$nombre = $producto['nombre'];
$descripcion = $producto['descripcion'] ?? '';
$precio = $producto['precio'];
$id_categoria = (int) $producto['id_categoria'];
$destacado = (int) $producto['destacado'];
$disponible = (int) $producto['disponible'];

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validar token
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_admin'], $token)) {
        http_response_code(403);
        exit('Solicitud no válida.');
    }

    // Obtener los datos
    $nombre = trim((string) filter_input(INPUT_POST, 'nombre'));
    $descripcion = trim((string) filter_input(INPUT_POST, 'descripcion'));
    $precio = trim((string) filter_input(INPUT_POST, 'precio'));
    $id_categoria = filter_input(INPUT_POST, 'id_categoria', FILTER_VALIDATE_INT);
    $destacado = isset($_POST['destacado']) ? 1 : 0;
    $disponible = isset($_POST['disponible']) ? 1 : 0;

    $imagen = $_FILES['imagen'] ?? [];
    $rutaBD = null;
    $rutaNueva = null;

    // Validar los datos
    if ($nombre === '' || mb_strlen($nombre) > 80) {
        $error = 'Introduce un nombre válido de hasta 80 caracteres.';

    } elseif (mb_strlen($descripcion) > 255) {
        $error = 'La descripción no debe superar los 255 caracteres.';

    } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $precio) || (float) $precio <= 0) {
        $error = 'Introduce un precio entre 0.01 y 999999.99.';

    } elseif (!$id_categoria || !in_array($id_categoria, array_column($resCategorias, 'id_categoria'))) {
        $error = 'Selecciona una categoría válida.';
    }

    // Validar y guardar la imagen nueva
    if ($error === '' && ($imagen['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {

        if (
            $imagen['error'] !== UPLOAD_ERR_OK ||
            !is_string($imagen['tmp_name'] ?? null) ||
            !is_uploaded_file($imagen['tmp_name'])
        ) {
            $error = 'Selecciona una imagen válida.';

        } elseif ($imagen['size'] <= 0 || $imagen['size'] > 2 * 1024 * 1024) {
            $error = 'La imagen debe pesar como máximo 2 MB.';

        } else {

            $formatos = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($imagen['tmp_name']);

            if (!isset($formatos[$mime]) || @getimagesize($imagen['tmp_name']) === false) {
                $error = 'Solo se permiten imágenes JPG, PNG y WEBP.';

            } else {

                $directorio = __DIR__ . '/../upload/productos/';
                $nombreUnico = 'prod_' . bin2hex(random_bytes(16)) . '.' . $formatos[$mime];

                if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
                    $error = 'No fue posible crear la carpeta de imágenes.';

                } elseif (!move_uploaded_file($imagen['tmp_name'], $directorio . $nombreUnico)) {
                    $error = 'No fue posible guardar la imagen.';

                } else {
                    $rutaNueva = $directorio . $nombreUnico;
                    $rutaBD = 'upload/productos/' . $nombreUnico;
                }
            }
        }
    }

    // Actualizar el producto
    if ($error === '') {

        try {

            $sql = "UPDATE productos SET
                        id_categoria = ?,
                        nombre = ?,
                        descripcion = ?,
                        precio = ?,
                        imagen_url = COALESCE(?, imagen_url),
                        destacado = ?,
                        disponible = ?
                    WHERE id_producto = ?";

            $stmt = mysqli_prepare($conexion, $sql);

            mysqli_stmt_bind_param($stmt, "issssiii",
                $id_categoria, $nombre, $descripcion, $precio,
                $rutaBD, $destacado, $disponible, $id
            );

            mysqli_stmt_execute($stmt);
            $filas = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($rutaNueva !== null && $filas === 0) {
                throw new RuntimeException('El producto ya no existe.');
            }

            header('Location: ' . urlAdmin('index.php', $q, $cat, $pagina, ['msg' => 'editado']), true, 303);
            exit;

        } catch (RuntimeException $e) {

            // Eliminar la imagen nueva si falla la actualización
            if ($rutaNueva !== null && is_file($rutaNueva)) {
                unlink($rutaNueva);
            }

            error_log($e->getMessage());
            $error = 'No fue posible actualizar el producto.';
        }
    }
}

$base = '../';
$titulo = 'Editar producto';

$inputClase = 'w-full bg-durazno border border-moka rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-cafe';

include __DIR__ . '/../includes/header.php';

?>

<h1 class="text-xl font-bold mb-2">Editar producto</h1>

<a href="<?= htmlspecialchars($urlListado) ?>" class="text-sm underline">← Ver listado</a>

<?php if ($error !== ''): ?>
    <p class="bg-red-100 border border-red-400 text-red-800 rounded-xl p-3 my-4 text-sm max-w-xl">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="grid gap-4 max-w-xl mt-4">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">

    <label class="grid gap-1 text-sm font-semibold">
        Nombre
        <input type="text" name="nombre" maxlength="80"
               value="<?= htmlspecialchars($nombre) ?>"
               class="<?= $inputClase ?>" required>
    </label>

    <label class="grid gap-1 text-sm font-semibold">
        Descripción
        <textarea name="descripcion" rows="3" maxlength="255"
                  class="<?= $inputClase ?>"><?= htmlspecialchars($descripcion) ?></textarea>
    </label>

    <label class="grid gap-1 text-sm font-semibold">
        Precio
        <input type="number" name="precio" step="0.01"
               min="0.01" max="999999.99"
               value="<?= htmlspecialchars($precio) ?>"
               class="<?= $inputClase ?>" required>
    </label>

    <label class="grid gap-1 text-sm font-semibold">
        Categoría
        <select name="id_categoria" class="<?= $inputClase ?>" required>

            <option value="">Elige una categoría</option>

            <?php foreach ($resCategorias as $c): ?>
                <option value="<?= (int) $c['id_categoria'] ?>"
                    <?= $id_categoria == $c['id_categoria'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['nombre']) ?>
                </option>
            <?php endforeach; ?>

        </select>
    </label>

    <label class="flex items-center gap-2 text-sm font-semibold">
        <input type="checkbox" name="destacado" value="1"
            <?= $destacado ? 'checked' : '' ?>>
        Mostrar en "Cafés destacados de hoy"
    </label>

    <label class="flex items-center gap-2 text-sm font-semibold">
        <input type="checkbox" name="disponible" value="1"
            <?= $disponible ? 'checked' : '' ?>>
        Disponible en el menú
    </label>

    <div class="grid gap-2 text-sm font-semibold">

        Imagen (JPG, PNG o WEBP, máximo 2 MB)

        <?php if (!empty($producto['imagen_url']) && is_file(__DIR__ . '/../' . $producto['imagen_url'])): ?>

            <img src="../<?= htmlspecialchars($producto['imagen_url']) ?>"
                 width="120" class="rounded-xl" alt="Imagen actual">

            <span class="text-xs font-normal">
                Si eliges otra imagen, reemplaza la actual.
            </span>

        <?php endif; ?>

        <input type="file" name="imagen"
               accept="image/jpeg,image/png,image/webp"
               class="text-xs font-normal">

    </div>

    <div class="flex gap-3">

        <button type="submit"
                class="bg-moka text-crema rounded-xl px-5 py-2 text-sm font-semibold">
            Guardar cambios
        </button>

        <a href="<?= htmlspecialchars($urlListado) ?>" class="bg-durazno rounded-xl px-5 py-2 text-sm">
            Cancelar
        </a>

    </div>

</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>