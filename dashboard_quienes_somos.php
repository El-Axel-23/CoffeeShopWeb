<?php
require_once _DIR_ . '/Login/sesion.php';
require_once _DIR_ . '/config/conexion.php';

if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

$titulo = 'Dashboard - Quiénes somos';

// Crear tablas si no existen
mysqli_query($conexion, "
    CREATE TABLE IF NOT EXISTS quienes_somos_info (
        id_info INT AUTO_INCREMENT PRIMARY KEY,
        subtitulo VARCHAR(100) NOT NULL,
        titulo_hero VARCHAR(120) NOT NULL,
        intro_1 TEXT NOT NULL,
        intro_2 TEXT NOT NULL,
        historia TEXT NOT NULL,
        mision TEXT NOT NULL,
        vision TEXT NOT NULL,
        compromiso TEXT NOT NULL,
        imagen_url VARCHAR(255) NOT NULL DEFAULT 'img/cafe-login.jpg',
        actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

mysqli_query($conexion, "
    CREATE TABLE IF NOT EXISTS quienes_somos_valores (
        id_valor INT AUTO_INCREMENT PRIMARY KEY,
        icono VARCHAR(50) NOT NULL,
        titulo VARCHAR(60) NOT NULL,
        descripcion VARCHAR(255) NOT NULL,
        orden TINYINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Insertar registro inicial si está vacío
$checkInfo = mysqli_query($conexion, "SELECT id_info FROM quienes_somos_info LIMIT 1");
if ($checkInfo && mysqli_num_rows($checkInfo) === 0) {
    $sqlSeed = "INSERT INTO quienes_somos_info
        (subtitulo, titulo_hero, intro_1, intro_2, historia, mision, vision, compromiso, imagen_url)
        VALUES (
            'CONOCE NUESTRA ESENCIA',
            'Más que una taza de café',
            'Coffee Shop es un espacio pensado para disfrutar de deliciosas bebidas, alimentos y momentos especiales en un ambiente agradable y acogedor.',
            'Nuestra pasión por el café nos inspira a ofrecer sabores únicos, ingredientes de calidad y una atención cálida, haciendo de cada visita una experiencia especial para nuestros clientes.',
            'Coffee Shop nace del amor por el café y del deseo de crear un espacio donde las personas puedan disfrutar de sus bebidas y alimentos favoritos. Buscamos compartir momentos especiales, ofreciendo una variedad de sabores y preparaciones que conviertan cada visita en una experiencia agradable e inolvidable.',
            'Ofrecer bebidas y alimentos de excelente calidad, preparados con dedicación y cuidado, brindando una atención amable y un ambiente acogedor que permita a nuestros clientes disfrutar de cada momento.',
            'Ser una cafetería reconocida por la calidad de sus productos, el sabor de sus preparaciones, la excelencia en el servicio y la satisfacción de sus clientes, convirtiéndonos en su lugar favorito para disfrutar de un buen café.',
            'Nos comprometemos a ofrecerte productos de calidad, deliciosos sabores y una atención excepcional. Queremos que cada visita sea una oportunidad para relajarte, compartir momentos especiales y disfrutar de una buena taza de café.',
            'img/cafe-login.jpg'
        )";
    mysqli_query($conexion, $sqlSeed);
}

$checkValores = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM quienes_somos_valores");
$rowValores = $checkValores ? mysqli_fetch_assoc($checkValores) : ['total' => 0];
if ((int)$rowValores['total'] === 0) {
    mysqli_query($conexion, "
        INSERT INTO quienes_somos_valores (icono, titulo, descripcion, orden) VALUES
        ('bi-award', 'Calidad', 'Cuidamos cada detalle y seleccionamos nuestros ingredientes para ofrecer productos de calidad.', 1),
        ('bi-heart', 'Pasión', 'Preparamos cada bebida y alimento con dedicación y amor por lo que hacemos.', 2),
        ('bi-people', 'Respeto', 'Brindamos una atención amable, cordial y respetuosa a todos nuestros clientes.', 3),
        ('bi-shield-check', 'Compromiso', 'Trabajamos para ofrecer un excelente servicio y satisfacer a nuestros clientes.', 4)
    ");
}

$mensaje = '';
$tipoMensaje = 'ok';

// Guardar cambios del formulario principal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_info') {
    $subtitulo   = trim($_POST['subtitulo'] ?? '');
    $titulo_hero = trim($_POST['titulo_hero'] ?? '');
    $intro_1     = trim($_POST['intro_1'] ?? '');
    $intro_2     = trim($_POST['intro_2'] ?? '');
    $historia    = trim($_POST['historia'] ?? '');
    $mision      = trim($_POST['mision'] ?? '');
    $vision      = trim($_POST['vision'] ?? '');
    $compromiso  = trim($_POST['compromiso'] ?? '');
    $imagen_url  = trim($_POST['imagen_url'] ?? 'img/cafe-login.jpg');

    $stmt = mysqli_prepare($conexion, "
        UPDATE quienes_somos_info
        SET subtitulo = ?, titulo_hero = ?, intro_1 = ?, intro_2 = ?,
            historia = ?, mision = ?, vision = ?, compromiso = ?, imagen_url = ?
        ORDER BY id_info ASC LIMIT 1
    ");

    if ($stmt) {
        mysqli_stmt_bind_param(
            $stmt,
            'sssssssss',
            $subtitulo, $titulo_hero, $intro_1, $intro_2,
            $historia, $mision, $vision, $compromiso, $imagen_url
        );
        if (mysqli_stmt_execute($stmt)) {
            $mensaje = 'Información de Quiénes somos guardada en la base de datos.';
        } else {
            $mensaje = 'Error al guardar los cambios.';
            $tipoMensaje = 'error';
        }
        mysqli_stmt_close($stmt);
    }
}

// Agregar un nuevo valor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar_valor') {
    $icono       = trim($_POST['icono'] ?? 'bi-star');
    $tituloVal   = trim($_POST['titulo_valor'] ?? '');
    $descVal     = trim($_POST['descripcion_valor'] ?? '');
    $ordenVal    = (int)($_POST['orden_valor'] ?? 5);

    if ($tituloVal !== '' && $descVal !== '') {
        $stmt = mysqli_prepare($conexion, "
            INSERT INTO quienes_somos_valores (icono, titulo, descripcion, orden)
            VALUES (?, ?, ?, ?)
        ");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssi', $icono, $tituloVal, $descVal, $ordenVal);
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = 'Nuevo valor agregado correctamente.';
            } else {
                $mensaje = 'No se pudo agregar el valor.';
                $tipoMensaje = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Eliminar un valor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar_valor') {
    $idValor = (int)($_POST['id_valor'] ?? 0);
    if ($idValor > 0) {
        $stmt = mysqli_prepare($conexion, "DELETE FROM quienes_somos_valores WHERE id_valor = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $idValor);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $mensaje = 'Valor eliminado.';
        }
    }
}

// Consultar datos actuales
$resInfo = mysqli_query($conexion, "SELECT * FROM quienes_somos_info ORDER BY id_info ASC LIMIT 1");
$info = $resInfo ? mysqli_fetch_assoc($resInfo) : [];

$valores = [];
$resValores = mysqli_query($conexion, "SELECT * FROM quienes_somos_valores ORDER BY orden ASC, id_valor ASC");
if ($resValores) {
    while ($fila = mysqli_fetch_assoc($resValores)) {
        $valores[] = $fila;
    }
}

include _DIR_ . '/includes/header.php';
?>

<div class="max-w-6xl mx-auto py-6 px-4">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
            <a href="index.php" class="text-xl" aria-label="Regresar">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="text-2xl font-bold">Dashboard · Quiénes somos</h1>
        </div>
        <a href="quienes_somos.php" class="bg-durazno border border-borde rounded-xl px-4 py-2 text-sm font-semibold">
            Ver página pública
        </a>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="p-4 mb-6 rounded-2xl text-sm font-semibold <?= $tipoMensaje === 'error' ? 'bg-red-100 text-red-800' : 'bg-durazno text-moka' ?>">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <!-- Tarjetas de resumen del panel -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white border border-borde rounded-2xl p-5">
            <p class="text-xs uppercase text-gray-500 font-semibold">Valores activos</p>
            <p class="text-2xl font-bold mt-1"><?= count($valores) ?></p>
        </div>
        <div class="bg-white border border-borde rounded-2xl p-5">
            <p class="text-xs uppercase text-gray-500 font-semibold">Última actualización</p>
            <p class="text-sm font-bold mt-2"><?= htmlspecialchars($info['actualizado_en'] ?? 'Sin registro') ?></p>
        </div>
        <div class="bg-white border border-borde rounded-2xl p-5">
            <p class="text-xs uppercase text-gray-500 font-semibold">Estado</p>
            <p class="text-sm font-bold mt-2 text-green-700">Conectado a MySQL</p>
        </div>
    </div>

    <!-- Formulario principal -->
    <form method="POST" class="bg-white border border-borde rounded-2xl p-6 space-y-4 mb-10">
        <input type="hidden" name="accion" value="guardar_info">
        <h2 class="text-lg font-bold mb-2">Editar secciones de Quiénes somos</h2>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Subtítulo</label>
                <input type="text" name="subtitulo" value="<?= htmlspecialchars($info['subtitulo'] ?? '') ?>" class="w-full border rounded-xl p-2.5 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Título principal</label>
                <input type="text" name="titulo_hero" value="<?= htmlspecialchars($info['titulo_hero'] ?? '') ?>" class="w-full border rounded-xl p-2.5 text-sm" required>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Presentación (párrafo 1)</label>
                <textarea name="intro_1" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['intro_1'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Presentación (párrafo 2)</label>
                <textarea name="intro_2" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['intro_2'] ?? '') ?></textarea>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Nuestra historia</label>
            <textarea name="historia" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['historia'] ?? '') ?></textarea>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Misión</label>
                <textarea name="mision" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['mision'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Visión</label>
                <textarea name="vision" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['vision'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Compromiso</label>
                <textarea name="compromiso" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['compromiso'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Ruta de imagen</label>
                <input type="text" name="imagen_url" value="<?= htmlspecialchars($info['imagen_url'] ?? 'img/cafe-login.jpg') ?>" class="w-full border rounded-xl p-2.5 text-sm" required>
            </div>
        </div>

        <button type="submit" class="bg-moka text-crema rounded-xl px-6 py-2.5 text-sm font-bold">
            Guardar cambios
        </button>
    </form>

    <!-- Gestión de valores -->
    <div class="bg-white border border-borde rounded-2xl p-6">
        <h2 class="text-lg font-bold mb-4">Valores de la cafetería</h2>

        <form method="POST" class="grid sm:grid-cols-4 gap-3 mb-6">
            <input type="hidden" name="accion" value="agregar_valor">
            <input type="text" name="icono" placeholder="Ícono (ej. bi-cup-hot)" value="bi-cup-hot" class="border rounded-xl p-2 text-sm" required>
            <input type="text" name="titulo_valor" placeholder="Nombre del valor" class="border rounded-xl p-2 text-sm" required>
            <input type="text" name="descripcion_valor" placeholder="Descripción corta" class="border rounded-xl p-2 text-sm" required>
            <button type="submit" class="bg-moka text-crema rounded-xl px-4 py-2 text-sm font-bold">
                + Agregar valor
            </button>
        </form>

        <div class="space-y-2">
            <?php foreach ($valores as $val): ?>
                <div class="flex items-center justify-between gap-4 border rounded-xl p-3 text-sm">
                    <div>
                        <i class="bi <?= htmlspecialchars($val['icono']) ?> mr-2"></i>
                        <strong><?= htmlspecialchars($val['titulo']) ?>:</strong>
                        <span><?= htmlspecialchars($val['descripcion']) ?></span>
                    </div>
                    <form method="POST" onsubmit="return confirm('¿Eliminar este valor?');">
                        <input type="hidden" name="accion" value="eliminar_valor">
                        <input type="hidden" name="id_valor" value="<?= (int)$val['id_valor'] ?>">
                        <button type="submit" class="text-red-600 font-semibold text-xs">Eliminar</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include _DIR_ . '/includes/footer.php'; ?>