<?php

$base = $base ?? '';
$titulo = $titulo ?? 'Coffee Shop';
$rutaBase = htmlspecialchars($base, ENT_QUOTES, 'UTF-8');

$logueado = isset($_SESSION['id_usuario']);
$esAdmin = $logueado && ($_SESSION['rol'] ?? '') === 'admin';

$inicialesNav = '';
$cantidadNav = 0;

// Datos del usuario
if ($logueado) {

    $palabras = preg_split('/\s+/', trim($_SESSION['nombre_completo'] ?? ''));

    $inicialesNav = mb_strtoupper(
        mb_substr($palabras[0], 0, 1) .
        mb_substr($palabras[1] ?? '', 0, 1)
    );

    if (!isset($_SESSION['csrf_logout'])) {
        $_SESSION['csrf_logout'] = bin2hex(random_bytes(32));
    }

    // Consultar cantidad del carrito
    if (($_SESSION['rol'] ?? '') === 'cliente') {

        require_once __DIR__ . '/../config/conexion.php';

        $idUsuario = (int) $_SESSION['id_usuario'];
        $cantidadNav = null;

        try {
            $stmtNav = mysqli_prepare($conexion,
                "SELECT COALESCE(SUM(cantidad), 0)
                 FROM carrito_items WHERE id_usuario = ?");

            if (!$stmtNav) {
                throw new RuntimeException(mysqli_error($conexion));
            }

            if (!mysqli_stmt_bind_param($stmtNav, "i", $idUsuario) ||
                !mysqli_stmt_execute($stmtNav) ||
                !mysqli_stmt_bind_result($stmtNav, $cantidadNav) ||
                mysqli_stmt_fetch($stmtNav) !== true) {

                throw new RuntimeException(mysqli_stmt_error($stmtNav));
            }

        } catch (RuntimeException $e) {
            error_log($e->getMessage());
            $cantidadNav = null;

        } finally {
            if ($stmtNav instanceof mysqli_stmt) {
                mysqli_stmt_close($stmtNav);
            }
        }
    }
}

// Identificar la página actual
$paginaActual = basename($_SERVER['SCRIPT_NAME'] ?? '');
$claseActiva = 'text-cafe underline underline-offset-4';

$claseInicio = $paginaActual === 'index.php' && $base === '' ? $claseActiva : '';
$claseUbicacion = $paginaActual === 'ubicacion.php' ? $claseActiva : '';
$claseAyuda = $paginaActual === 'ayuda.php' ? $claseActiva : '';
$claseFavoritos = $paginaActual === 'favoritos.php' ? $claseActiva : '';

$clasePedidos = in_array($paginaActual, ['mis_pedidos.php', 'detalle_pedido.php'], true)
    ? $claseActiva : '';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($titulo) ?></title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        fondo: '#FAF5EC',
                        blanco: '#FFFFFF',
                        cafe: '#C3470D',
                        cafeHover: '#A83809',
                        crema: '#F2E6D5',
                        durazno: '#F9E5D6',
                        moka: '#482519',
                        borde: '#EBD8C2',
                        secundario: '#805542'
                    },
                    fontFamily: {
                        sans: ['Arial', 'Helvetica', 'sans-serif']
                    }
                }
            }
        };
    </script>
</head>

<body class="bg-fondo text-moka min-h-screen font-sans">

<div class="min-h-screen flex flex-col">

    <!-- Barra de navegación -->
    <nav class="bg-white border-b border-borde sticky top-0 z-50 shadow-sm">

        <div class="w-full px-4 md:px-6 xl:px-10 py-3 flex flex-wrap xl:flex-nowrap items-center justify-between gap-4">

            <a href="<?= $rutaBase ?>index.php" class="flex items-center gap-3 whitespace-nowrap">
                <i class="bi bi-cup-hot text-2xl"></i>
                <span class="text-sm">COFFEE SHOP</span>
            </a>

            <div class="flex flex-wrap xl:flex-nowrap items-center justify-center gap-3 md:gap-5 text-xs font-semibold flex-1 min-w-0">

                <a href="<?= $rutaBase ?>index.php" class="hover:text-cafe <?= $claseInicio ?>">
                    Inicio
                </a>

                <a href="<?= $rutaBase ?>index.php#menu" class="hover:text-cafe">
                    Menú
                </a>

                <a href="<?= $rutaBase ?>Favoritos/favoritos.php" class="hover:text-cafe <?= $claseFavoritos ?>">
                    Favoritos
                </a>

                <a href="<?= $rutaBase ?>Pedidos/mis_pedidos.php" class="hover:text-cafe <?= $clasePedidos ?>">
                    Mis pedidos
                </a>

                <a href="<?= $rutaBase ?>ubicacion.php" class="hover:text-cafe <?= $claseUbicacion ?>">
                    Ubicación
                </a>

                <a href="<?= $rutaBase ?>ayuda.php" class="hover:text-cafe <?= $claseAyuda ?>">
                    Ayuda
                </a>

                <a href="<?= $rutaBase ?>carrito/index.php" class="hover:text-cafe">
                    Carrito<?= $cantidadNav !== null ? ' (' . (int) $cantidadNav . ')' : '' ?>
                </a>

            </div>

            <div class="flex items-center gap-3 md:gap-5 shrink-0">

                <span title="Notificaciones">
                    <i class="bi bi-bell text-lg"></i>
                </span>

                <?php if ($esAdmin): ?>

                    <a href="<?= $rutaBase ?>admin/index.php"
                       class="bg-cafe hover:bg-cafeHover text-white rounded-lg px-3 py-2 text-xs font-semibold">
                        Administrar
                    </a>

                <?php endif; ?>

                <?php if ($logueado): ?>

                    <a href="<?= $rutaBase ?>perfil.php" title="Mi perfil"
                       class="w-9 h-9 rounded-full bg-crema flex items-center justify-center text-xs font-bold hover:bg-borde">
                        <?= htmlspecialchars($inicialesNav) ?>
                    </a>

                    <form action="<?= $rutaBase ?>Login/logout.php" method="post">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_logout']) ?>">

                        <button type="submit" class="text-xs font-semibold hover:text-cafe">
                            Salir
                        </button>

                    </form>

                <?php else: ?>

                    <a href="<?= $rutaBase ?>Login/login.php"
                       class="bg-cafe hover:bg-cafeHover text-white rounded-lg px-4 py-2 text-xs font-semibold">
                        Iniciar sesión
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </nav>

    <main class="w-full max-w-6xl mx-auto flex-1 px-4 md:px-6 py-8">