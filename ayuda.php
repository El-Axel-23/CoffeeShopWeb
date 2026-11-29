<?php

require_once __DIR__ . '/Login/sesion.php';
require_once __DIR__ . '/config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Validar sesión si el usuario está autenticado
if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

try {

    // Consultar preguntas frecuentes
    $sql = "SELECT pregunta, respuesta
            FROM preguntas_frecuentes ORDER BY orden";

    $resultado = mysqli_query($conexion, $sql);
    $resPreguntas = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    mysqli_free_result($resultado);

    // Consultar información de contacto
    $sql = "SELECT telefono, correo
            FROM cafeteria_info
            ORDER BY id_cafeteria LIMIT 1";

    $resultado = mysqli_query($conexion, $sql);
    $cafe = mysqli_fetch_assoc($resultado);
    mysqli_free_result($resultado);

} catch (RuntimeException $e) {

    error_log('Error al consultar ayuda: ' . $e->getMessage());

    http_response_code(500);
    exit('No fue posible consultar la información de ayuda.');
}

$titulo = 'Ayuda';

include __DIR__ . '/includes/header.php';

?>

<div class="max-w-2xl">

    <div class="flex items-center gap-4 mb-5">

        <a href="index.php" class="text-2xl leading-none"
           aria-label="Regresar">←</a>

        <h1 class="text-xl font-bold">Ayuda</h1>

    </div>

    <!-- Preguntas frecuentes -->
    <div class="grid gap-3">

        <?php foreach ($resPreguntas as $p): ?>

            <details class="bg-durazno rounded-2xl p-4">

                <summary class="cursor-pointer text-sm font-semibold">
                    <?= htmlspecialchars($p['pregunta']) ?>
                </summary>

                <p class="mt-3 text-sm">
                    <?= htmlspecialchars($p['respuesta']) ?>
                </p>

            </details>

        <?php endforeach; ?>

        <?php if (!$resPreguntas): ?>

            <p class="text-sm">
                Todavía no hay preguntas frecuentes.
            </p>

        <?php endif; ?>

    </div>

    <!-- Información de contacto -->
    <?php if ($cafe && ($cafe['telefono'] || $cafe['correo'])): ?>

        <div class="bg-durazno rounded-2xl p-4 mt-5 grid gap-3">

            <h2 class="text-base font-bold">¿Necesitas ayuda?</h2>

            <?php if ($cafe['telefono']): ?>

                <p class="text-sm flex gap-3">

                    <i class="bi bi-telephone"></i>

                    <a href="tel:<?= htmlspecialchars($cafe['telefono']) ?>"
                       class="hover:underline">
                        <?= htmlspecialchars($cafe['telefono']) ?>
                    </a>

                </p>

            <?php endif; ?>

            <?php if ($cafe['correo']): ?>

                <p class="text-sm flex gap-3">

                    <i class="bi bi-envelope"></i>

                    <a href="mailto:<?= htmlspecialchars($cafe['correo']) ?>"
                       class="hover:underline">
                        <?= htmlspecialchars($cafe['correo']) ?>
                    </a>

                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>