<?php

require_once __DIR__ . '/../Login/sesion.php';

verificarSesion('../Login/login.php');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header('Cache-Control: no-store');

$idUsuario = (int) $_SESSION['id_usuario'];

$notificaciones = [];
$error = '';

// Consultar notificaciones del usuario
try {

    $sql = "SELECT id_notificacion, id_pedido, titulo, leida, fecha
            FROM notificaciones
            WHERE id_usuario = ?
            ORDER BY fecha DESC, id_notificacion DESC";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    $notificaciones = mysqli_fetch_all($resultado, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

} catch (RuntimeException $e) {

    error_log('Error al consultar notificaciones: ' . $e->getMessage());

    http_response_code(500);

    $error = 'No fue posible consultar las notificaciones.';
}

// Obtener iniciales del usuario
$palabras = preg_split('/\s+/', trim($_SESSION['nombre_completo']));

$iniciales = mb_strtoupper(
    mb_substr($palabras[0], 0, 1) .
    mb_substr($palabras[1] ?? '', 0, 1)
);

// Generar lista de notificaciones
ob_start();

foreach ($notificaciones as $n):

?>

    <article class="notificacion">

        <div class="d-flex align-items-start gap-3">

            <i class="bi <?= $n['id_pedido'] ? 'bi-receipt' : 'bi-bell' ?> fs-4"></i>

            <div class="flex-grow-1">

                <p class="notificacion-mensaje">

                    <?= htmlspecialchars($n['titulo']) ?>

                    <?php if (!(int) $n['leida']): ?>

                        <span class="badge bg-warning text-dark">
                            Nueva
                        </span>

                    <?php endif; ?>

                </p>

                <p class="notificacion-fecha">

                    <?= date('d/m/Y · h:i A', strtotime($n['fecha'])) ?>

                </p>

                <?php if ($n['id_pedido']): ?>

                    <a href="../Pedidos/detalle_pedido.php?id_pedido=<?= (int) $n['id_pedido'] ?>"
                       class="text-decoration-none text-dark fw-semibold">

                        Ver pedido <i class="bi bi-chevron-right"></i>

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </article>

<?php

endforeach;

$listaNotificaciones = ob_get_clean();

// Cargar vista HTML
$html = file_get_contents(__DIR__ . '/notificaciones.html');

if ($html === false || trim($html) === '') {

    http_response_code(500);
    exit('No fue posible cargar la vista de notificaciones.');
}

// Enviar datos a la vista
echo strtr($html, [
    '{{iniciales}}' => htmlspecialchars($iniciales),
    '{{clase_error}}' => $error === '' ? 'd-none' : '',
    '{{mensaje_error}}' => htmlspecialchars($error),
    '{{clase_vacio}}' => !$notificaciones && $error === '' ? '' : 'd-none',
    '{{lista_notificaciones}}' => $listaNotificaciones
]);