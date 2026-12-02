<?php

require_once __DIR__ . '/Login/sesion.php';

verificarSesion('Login/login.php', 'admin');

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/filtros.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Validar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

// Validar token de seguridad
$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_admin']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_admin'], $token)
) {

    http_response_code(403);
    exit('Solicitud no válida.');
}

// Obtener el ID del producto
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

// Obtener los filtros del listado para regresar al mismo lugar
$q = trim((string) filter_input(INPUT_POST, 'q'));
$cat = max(0, (int) filter_input(INPUT_POST, 'cat', FILTER_VALIDATE_INT));
$pagina = max(1, (int) filter_input(INPUT_POST, 'pagina', FILTER_VALIDATE_INT));

$resultado = 'no_encontrado';

// Consultar si existe un registro
function existeRegistro($conexion, $sql, $id) {

    $stmt = mysqli_prepare($conexion, $sql);

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $existe = mysqli_stmt_num_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    return $existe;
}

if ($id > 0) {

    try {

        mysqli_begin_transaction($conexion);

        // Comprobar que el producto exista
        $existe = existeRegistro(
            $conexion,
            "SELECT id_producto FROM productos
             WHERE id_producto = ? FOR UPDATE",
            $id
        );

        if ($existe) {

            // Comprobar si pertenece a pedidos o carritos
            $enPedidos = existeRegistro(
                $conexion,
                "SELECT id_detalle FROM pedido_detalle
                 WHERE id_producto = ? LIMIT 1 FOR UPDATE",
                $id
            );

            $enCarrito = existeRegistro(
                $conexion,
                "SELECT id_item FROM carrito_items
                 WHERE id_producto = ? LIMIT 1 FOR UPDATE",
                $id
            );

            if ($enPedidos || $enCarrito) {

                $resultado = 'en_uso';

            } else {

                // Eliminar el producto
                $stmt = mysqli_prepare(
                    $conexion,
                    "DELETE FROM productos WHERE id_producto = ?"
                );

                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $resultado = 'eliminado';
            }
        }

        mysqli_commit($conexion);

    } catch (mysqli_sql_exception $e) {

        mysqli_rollback($conexion);

        error_log($e->getMessage());

        $resultado = 'error';
    }
}

// Regresar al listado
header('Location: ' . urlAdmin('index.php', $q, $cat, $pagina, ['msg' => $resultado]), true, 303);

exit;