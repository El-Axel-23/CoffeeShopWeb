<?php

require_once __DIR__ . '/../Login/sesion.php';
verificarSesion('../Login/login.php', 'admin');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Generar token de seguridad
if (!isset($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

$error = '';
$nombre = '';

// Obtener las categorías existentes
try {
    $resultado = mysqli_query($conexion,
        "SELECT id_categoria, nombre FROM categorias ORDER BY orden, nombre");

    $resCategorias = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    mysqli_free_result($resultado);

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No fue posible obtener las categorías.');
}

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

    // Validar los datos
    if ($nombre === '' || mb_strlen($nombre) > 50) {
        $error = 'Introduce un nombre válido de hasta 50 caracteres.';

    } else {

        // Comprobar que la categoría no exista
        foreach ($resCategorias as $c) {
            if (mb_strtolower($c['nombre']) === mb_strtolower($nombre)) {
                $error = 'Ya existe una categoría con ese nombre.';
            }
        }
    }

    // Guardar la categoría
    if ($error === '') {

        try {

            // La nueva categoría se coloca al final
            $resultado = mysqli_query($conexion,
                "SELECT COALESCE(MAX(orden), 0) + 1 FROM categorias");

            $orden = (int) mysqli_fetch_row($resultado)[0];
            mysqli_free_result($resultado);

            $sql = "INSERT INTO categorias (nombre, orden) VALUES (?, ?)";

            $stmt = mysqli_prepare($conexion, $sql);
            mysqli_stmt_bind_param($stmt, "si", $nombre, $orden);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: index.php?msg=categoria_creada', true, 303);
            exit;

        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $error = 'No fue posible agregar la categoría.';
        }
    }
}

$base = '../';
$titulo = 'Agregar categoría';

$inputClase = 'w-full bg-durazno border border-moka rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-cafe';

include __DIR__ . '/../includes/header.php';

?>

<h1 class="text-xl font-bold mb-2">Agregar categoría</h1>

<a href="index.php" class="text-sm underline">← Ver listado</a>

<?php if ($error !== ''): ?>
    <p class="bg-red-100 border border-red-400 text-red-800 rounded-xl p-3 my-4 text-sm max-w-xl">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="post" class="grid gap-4 max-w-xl mt-4">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_admin']) ?>">

    <label class="grid gap-1 text-sm font-semibold">
        Nombre de la categoría
        <input type="text" name="nombre" maxlength="50"
               value="<?= htmlspecialchars($nombre) ?>"
               class="<?= $inputClase ?>" required>
    </label>

    <div class="flex gap-3">

        <button type="submit"
                class="bg-moka text-crema rounded-xl px-5 py-2 text-sm font-semibold">
            Guardar categoría
        </button>

        <a href="index.php" class="bg-durazno rounded-xl px-5 py-2 text-sm">
            Cancelar
        </a>

    </div>

</form>

<!-- Categorías que ya existen -->
<div class="max-w-xl mt-8">

    <h2 class="text-sm font-semibold mb-2">Categorías actuales</h2>

    <div class="flex flex-wrap gap-2">

        <?php foreach ($resCategorias as $c): ?>
            <span class="bg-durazno border border-moka rounded-full px-3 py-1 text-xs">
                <?= htmlspecialchars($c['nombre']) ?>
            </span>
        <?php endforeach; ?>

    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>