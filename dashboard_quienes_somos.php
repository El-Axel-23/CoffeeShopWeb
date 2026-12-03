<?php

require_once _DIR_ . '/Login/sesion.php';
require_once _DIR_ . '/config/conexion.php';

if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

$titulo = 'Dashboard - Quiénes somos';
$mensaje = '';
$tipoMensaje = 'ok';

// Guardar cambios de la información principal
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

    $check = mysqli_query($conexion, "SELECT id_info FROM quienes_somos_info ORDER BY id_info ASC LIMIT 1");
    $existeRegistro = ($check && mysqli_num_rows($check) > 0);

    if ($existeRegistro) {
        $filaExistente = mysqli_fetch_assoc($check);
        $idInfo = (int)$filaExistente['id_info'];

        $stmt = mysqli_prepare($conexion, "
            UPDATE quienes_somos_info
            SET subtitulo = ?, titulo_hero = ?, intro_1 = ?, intro_2 = ?,
                historia = ?, mision = ?, vision = ?, compromiso = ?, imagen_url = ?
            WHERE id_info = ?
        ");
        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'sssssssssi',
                $subtitulo, $titulo_hero, $intro_1, $intro_2,
                $historia, $mision, $vision, $compromiso, $imagen_url,
                $idInfo
            );
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = 'Cambios guardados correctamente en la base de datos.';
            } else {
                $mensaje = 'No se pudieron guardar los cambios.';
                $tipoMensaje = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $stmt = mysqli_prepare($conexion, "
            INSERT INTO quienes_somos_info
            (subtitulo, titulo_hero, intro_1, intro_2, historia, mision, vision, compromiso, imagen_url)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                'sssssssss',
                $subtitulo, $titulo_hero, $intro_1, $intro_2,
                $historia, $mision, $vision, $compromiso, $imagen_url
            );
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = 'Información guardada correctamente en la base de datos.';
            } else {
                $mensaje = 'No se pudo guardar la información.';
                $tipoMensaje = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Agregar un valor nuevo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'agregar_valor') {
    $icono     = trim($_POST['icono'] ?? 'bi-award');
    $tituloVal = trim($_POST['titulo_valor'] ?? '');
    $descVal   = trim($_POST['descripcion_valor'] ?? '');
    $ordenVal  = (int)($_POST['orden_valor'] ?? 1);

    if ($tituloVal !== '' && $descVal !== '') {
        $stmt = mysqli_prepare($conexion, "
            INSERT INTO quienes_somos_valores (icono, titulo, descripcion, orden)
            VALUES (?, ?, ?, ?)
        ");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssi', $icono, $tituloVal, $descVal, $ordenVal);
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = 'Valor agregado correctamente.';
            } else {
                $mensaje = 'No se pudo agregar el valor.';
                $tipoMensaje = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $mensaje = 'Completa el título y la descripción del valor.';
        $tipoMensaje = 'error';
    }
}

// Eliminar un valor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar_valor') {
    $idValor = (int)($_POST['id_valor'] ?? 0);
    if ($idValor > 0) {
        $stmt = mysqli_prepare($conexion, "DELETE FROM quienes_somos_valores WHERE id_valor = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $idValor);
            if (mysqli_stmt_execute($stmt)) {
                $mensaje = 'Valor eliminado correctamente.';
            } else {
                $mensaje = 'No se pudo eliminar el valor.';
                $tipoMensaje = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Consultar información actual
$info = [
    'subtitulo'      => 'CONOCE NUESTRA ESENCIA',
    'titulo_hero'    => 'Más que una taza de café',
    'intro_1'        => '',
    'intro_2'        => '',
    'historia'       => '',
    'mision'         => '',
    'vision'         => '',
    'compromiso'     => '',
    'imagen_url'     => 'img/cafe-login.jpg',
    'actualizado_en' => 'Sin registro'
];

$resInfo = mysqli_query($conexion, "SELECT * FROM quienes_somos_info ORDER BY id_info ASC LIMIT 1");
if ($resInfo && mysqli_num_rows($resInfo) > 0) {
    $info = array_merge($info, mysqli_fetch_assoc($resInfo));
}

// Consultar valores actuales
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
            <a href="quienes_somos.php" class="text-xl" aria-label="Regresar">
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

    <!-- Resumen -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
        <div class="bg-white border border-borde rounded-2xl p-5">
            <p class="text-xs uppercase text-gray-500 font-semibold">Valores registrados</p>
            <p class="text-2xl font-bold mt-1"><?= count($valores) ?></p>
        </div>
        <div class="bg-white border border-borde rounded-2xl p-5">
            <p class="text-xs uppercase text-gray-500 font-semibold">Última actualización</p>
            <p class="text-sm font-bold mt-2"><?= htmlspecialchars($info['actualizado_en']) ?></p>
        </div>
        <div class="bg-white border border-borde rounded-2xl p-5">
            <p class="text-xs uppercase text-gray-500 font-semibold">Base de datos</p>
            <p class="text-sm font-bold mt-2 text-green-700">Conectada</p>
        </div>
    </div>

    <!-- Formulario de secciones -->
    <form method="POST" class="bg-white border border-borde rounded-2xl p-6 space-y-4 mb-10">
        <input type="hidden" name="accion" value="guardar_info">
        <h2 class="text-lg font-bold mb-2">Editar información de Quiénes somos</h2>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Subtítulo</label>
                <input type="text" name="subtitulo" value="<?= htmlspecialchars($info['subtitulo']) ?>" class="w-full border rounded-xl p-2.5 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Título principal</label>
                <input type="text" name="titulo_hero" value="<?= htmlspecialchars($info['titulo_hero']) ?>" class="w-full border rounded-xl p-2.5 text-sm" required>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Presentación (párrafo 1)</label>
                <textarea name="intro_1" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['intro_1']) ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Presentación (párrafo 2)</label>
                <textarea name="intro_2" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['intro_2']) ?></textarea>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Nuestra historia</label>
            <textarea name="historia" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['historia']) ?></textarea>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Misión</label>
                <textarea name="mision" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['mision']) ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Visión</label>
                <textarea name="vision" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['vision']) ?></textarea>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold mb-1">Compromiso</label>
                <textarea name="compromiso" rows="3" class="w-full border rounded-xl p-2.5 text-sm" required><?= htmlspecialchars($info['compromiso']) ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Ruta de imagen</label>
                <input type="text" name="imagen_url" value="<?= htmlspecialchars($info['imagen_url']) ?>" class="w-full border rounded-xl p-2.5 text-sm" required>
            </div>
        </div>

        <button type="submit" class="bg-moka text-crema rounded-xl px-6 py-2.5 text-sm font-bold">
            Guardar cambios
        </button>
    </form>

    <!-- Gestión de valores -->
    <div class="bg-white border border-borde rounded-2xl p-6">
        <h2 class="text-lg font-bold mb-4">Valores de la cafetería</h2>

        <form method="POST" class="grid sm:grid-cols-5 gap-3 mb-6">
            <input type="hidden" name="accion" value="agregar_valor">
            <input type="text" name="icono" placeholder="Ícono (ej. bi-award)" value="bi-award" class="border rounded-xl p-2 text-sm" required>
            <input type="text" name="titulo_valor" placeholder="Nombre del valor" class="border rounded-xl p-2 text-sm" required>
            <input type="text" name="descripcion_valor" placeholder="Descripción" class="border rounded-xl p-2 text-sm sm:col-span-2" required>
            <button type="submit" class="bg-moka text-crema rounded-xl px-4 py-2 text-sm font-bold">
                + Agregar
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