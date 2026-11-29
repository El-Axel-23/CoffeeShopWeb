<?php

require_once __DIR__ . '/../Login/sesion.php';

verificarSesion('../Login/login.php');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$idUsuario = (int) $_SESSION['id_usuario'];

try {

    // Consultar los datos del usuario
    $sql = "SELECT nombre_completo, correo, telefono, fecha_registro
            FROM usuarios
            WHERE id_usuario = ? AND activo = 1";

    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idUsuario);
    mysqli_stmt_execute($stmt);

    $usuario = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    // Comprobar que el usuario siga activo
    if (!$usuario) {
        finalizarSesion('../Login/login.php', 'usuario_inactivo');
    }

} catch (RuntimeException $e) {

    error_log('Error al consultar perfil: ' . $e->getMessage());

    http_response_code(500);
    exit('No fue posible consultar el perfil.');
}

// Información del perfil
$datos = [
    'Nombre completo' => $usuario['nombre_completo'],
    'Correo electrónico' => $usuario['correo'],
    'Teléfono' => $usuario['telefono'] ?: 'No registrado',
    'Fecha de registro' => date('d/m/Y', strtotime($usuario['fecha_registro']))
];

$base = '../';
$titulo = 'Mi perfil';

include __DIR__ . '/../includes/header.php';

?>

<div class="max-w-xl">

    <div class="flex items-center gap-4 mb-5">

        <a href="../perfil.php" class="text-2xl" aria-label="Regresar">←</a>

        <h1 class="text-xl font-bold">Mi perfil</h1>

    </div>

    <p class="text-sm mb-5">
        Consulta y actualiza tu información personal.
    </p>

    <!-- Información del usuario -->
    <div class="space-y-4 mb-5">

        <?php foreach ($datos as $etiqueta => $valor): ?>

            <div class="bg-durazno rounded-2xl p-4">

                <p class="text-xs">
                    <?= htmlspecialchars($etiqueta) ?>
                </p>

                <p class="font-semibold">
                    <?= htmlspecialchars($valor) ?>
                </p>

            </div>

        <?php endforeach; ?>

    </div>

    <a href="editar_perfil.php"
       class="block text-center bg-moka text-crema rounded-xl py-3 font-semibold">

        Editar perfil

    </a>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>