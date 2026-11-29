<?php

require_once __DIR__ . '/Login/sesion.php';
require_once __DIR__ . '/config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Validar sesión si el usuario está autenticado
if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

try {

    // Consultar información de la cafetería
    $sql = "SELECT nombre, direccion, latitud, longitud,
                   dias_atencion, hora_apertura, hora_cierre
            FROM cafeteria_info
            ORDER BY id_cafeteria LIMIT 1";

    $resultado = mysqli_query($conexion, $sql);
    $cafe = mysqli_fetch_assoc($resultado);

    mysqli_free_result($resultado);

} catch (RuntimeException $e) {

    error_log('Error al consultar ubicación: ' . $e->getMessage());

    http_response_code(500);
    exit('No fue posible consultar los datos de la cafetería.');
}

$tieneMapa = false;
$urlMapa = '';
$urlRuta = '';

if ($cafe) {

    // Validar coordenadas
    $tieneMapa = is_numeric($cafe['latitud']) &&
                 is_numeric($cafe['longitud']) &&
                 abs((float) $cafe['latitud']) <= 90 &&
                 abs((float) $cafe['longitud']) <= 180;

    if ($tieneMapa) {

        $lat = (float) $cafe['latitud'];
        $lon = (float) $cafe['longitud'];

        // Generar mapa de OpenStreetMap
        $bbox = implode(',', [
            max(-180, $lon - 0.005),
            max(-90, $lat - 0.003),
            min(180, $lon + 0.005),
            min(90, $lat + 0.003)
        ]);

        $urlMapa = 'https://www.openstreetmap.org/export/embed.html?bbox='
                 . urlencode($bbox)
                 . '&layer=mapnik&marker='
                 . urlencode($lat . ',' . $lon);
    }

    // Generar ruta de Google Maps
    $destino = $tieneMapa
        ? $lat . ',' . $lon
        : $cafe['direccion'];

    $urlRuta = 'https://www.google.com/maps/dir/?api=1&destination='
             . urlencode($destino);
}

$titulo = 'Ubicación';

include __DIR__ . '/includes/header.php';

?>

<div class="flex items-center gap-4 mb-5">

    <a href="index.php" class="text-2xl leading-none"
       aria-label="Regresar">←</a>

    <h1 class="text-xl font-bold">Ubicación</h1>

</div>

<?php if (!$cafe): ?>

    <p class="text-sm">
        Todavía no hay datos de la cafetería.
    </p>

<?php else: ?>

    <div class="grid md:grid-cols-2 gap-6">

        <!-- Mapa de la cafetería -->
        <div class="rounded-2xl overflow-hidden bg-durazno min-h-64">

            <?php if ($tieneMapa): ?>

                <iframe src="<?= htmlspecialchars($urlMapa) ?>"
                        title="Mapa de ubicación de la cafetería"
                        loading="lazy"
                        class="w-full h-72 md:h-full border-0"></iframe>

            <?php else: ?>

                <div class="h-full min-h-64 flex items-center justify-center text-5xl">
                    <i class="bi bi-geo-alt"></i>
                </div>

            <?php endif; ?>

        </div>

        <!-- Información de la cafetería -->
        <div class="grid gap-4 content-start">

            <h2 class="text-xl font-bold">
                <?= htmlspecialchars($cafe['nombre']) ?>
            </h2>

            <p class="flex gap-3 text-sm">

                <i class="bi bi-geo-alt"></i>

                <span>
                    <?= htmlspecialchars($cafe['direccion']) ?>
                </span>

            </p>

            <div class="flex gap-3 text-sm">

                <i class="bi bi-clock"></i>

                <div>

                    <p class="font-bold">Horario:</p>

                    <p>
                        <?= htmlspecialchars($cafe['dias_atencion']) ?>:
                        <?= date('g:i a', strtotime($cafe['hora_apertura'])) ?>
                        a
                        <?= date('g:i a', strtotime($cafe['hora_cierre'])) ?>
                    </p>

                </div>

            </div>

            <a href="<?= htmlspecialchars($urlRuta) ?>"
               target="_blank" rel="noopener noreferrer"
               class="mt-2 bg-moka text-crema rounded-xl h-12 flex items-center justify-center text-sm font-bold tracking-wide">

                VER RUTA

            </a>

        </div>

    </div>

<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>