<?php

require_once __DIR__ . '/../Login/sesion.php';
verificarSesion('../Login/login.php', 'admin');

require_once __DIR__ . '/../config/conexion.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Generar token de seguridad
if (!isset($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

// Quitar los ceros sobrantes de una coordenada (20.5400000 -> 20.54)
function quitarCeros($valor) {

    $valor = (string) $valor;

    if (strpos($valor, '.') !== false) {
        $valor = rtrim(rtrim($valor, '0'), '.');
    }

    return $valor;
}

// Consultar los datos actuales de la cafetería
try {
    $sql = "SELECT id_cafeteria, nombre, direccion, latitud, longitud,
                   dias_atencion, hora_apertura, hora_cierre
            FROM cafeteria_info
            ORDER BY id_cafeteria LIMIT 1";

    $resultado = mysqli_query($conexion, $sql);
    $cafe = mysqli_fetch_assoc($resultado);
    mysqli_free_result($resultado);

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No fue posible consultar los datos de la cafetería.');
}

// Obtener los datos actuales
$error = '';
$nombre = $cafe['nombre'] ?? '';
$direccion = $cafe['direccion'] ?? '';
$latitud = quitarCeros($cafe['latitud'] ?? '');
$longitud = quitarCeros($cafe['longitud'] ?? '');
$dias = $cafe['dias_atencion'] ?? '';
$apertura = substr((string) ($cafe['hora_apertura'] ?? ''), 0, 5);
$cierre = substr((string) ($cafe['hora_cierre'] ?? ''), 0, 5);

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
    $direccion = trim((string) filter_input(INPUT_POST, 'direccion'));
    $latitud = trim((string) filter_input(INPUT_POST, 'latitud'));
    $longitud = trim((string) filter_input(INPUT_POST, 'longitud'));
    $dias = trim((string) filter_input(INPUT_POST, 'dias_atencion'));
    $apertura = trim((string) filter_input(INPUT_POST, 'hora_apertura'));
    $cierre = trim((string) filter_input(INPUT_POST, 'hora_cierre'));

    // Si pegó las dos coordenadas juntas en Latitud ("20.53, -97.45"), separarlas
    if ($longitud === '' && strpos($latitud, ',') !== false) {
        $partes = explode(',', $latitud, 2);
        $latitud = trim($partes[0]);
        $longitud = trim($partes[1]);
    }

    // Validar los datos
    if ($nombre === '' || mb_strlen($nombre) > 100) {
        $error = 'Introduce un nombre válido de hasta 100 caracteres.';

    } elseif ($direccion === '' || mb_strlen($direccion) > 255) {
        $error = 'Introduce una dirección válida de hasta 255 caracteres.';

    } elseif (($latitud === '') !== ($longitud === '')) {
        $error = 'Escribe la latitud y la longitud, o deja las dos vacías.';

    } elseif ($latitud !== '' && (
        !preg_match('/^-?\d{1,2}(\.\d+)?$/D', $latitud) || abs((float) $latitud) > 90
    )) {
        $error = 'La latitud debe ser un número entre -90 y 90.';

    } elseif ($longitud !== '' && (
        !preg_match('/^-?\d{1,3}(\.\d+)?$/D', $longitud) || abs((float) $longitud) > 180
    )) {
        $error = 'La longitud debe ser un número entre -180 y 180.';

    } elseif ($dias === '' || mb_strlen($dias) > 100) {
        $error = 'Introduce los días de atención (hasta 100 caracteres).';

    } elseif (
        !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $apertura) ||
        !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $cierre)
    ) {
        $error = 'Introduce una hora de apertura y de cierre válidas.';
    }

    // Guardar los cambios
    if ($error === '') {

        // Si no hay coordenadas se guarda NULL y el mapa usa la dirección
        $latGuardar = $latitud === '' ? null : $latitud;
        $lonGuardar = $longitud === '' ? null : $longitud;

        try {

            if ($cafe) {

                $sql = "UPDATE cafeteria_info SET
                            nombre = ?,
                            direccion = ?,
                            latitud = ?,
                            longitud = ?,
                            dias_atencion = ?,
                            hora_apertura = ?,
                            hora_cierre = ?
                        WHERE id_cafeteria = ?";

                $stmt = mysqli_prepare($conexion, $sql);

                $idCafeteria = (int) $cafe['id_cafeteria'];

                mysqli_stmt_bind_param($stmt, "sssssssi",
                    $nombre, $direccion, $latGuardar, $lonGuardar,
                    $dias, $apertura, $cierre, $idCafeteria
                );

            } else {

                // Si todavía no existe el registro, se crea
                $sql = "INSERT INTO cafeteria_info
                        (nombre, direccion, latitud, longitud,
                         dias_atencion, hora_apertura, hora_cierre)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conexion, $sql);

                mysqli_stmt_bind_param($stmt, "sssssss",
                    $nombre, $direccion, $latGuardar, $lonGuardar,
                    $dias, $apertura, $cierre
                );
            }

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            header('Location: index.php?msg=ubicacion_editada', true, 303);
            exit;

        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $error = 'No fue posible guardar la ubicación.';
        }
    }
}

$base = '../';
$titulo = 'Cambiar ubicación';

$inputClase = 'w-full bg-durazno border border-moka rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-cafe';

include __DIR__ . '/../includes/header.php';

?>

<h1 class="text-xl font-bold mb-2">Cambiar ubicación</h1>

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
        Nombre de la cafetería
        <input type="text" name="nombre" maxlength="100"
               value="<?= htmlspecialchars($nombre) ?>"
               class="<?= $inputClase ?>" required>
    </label>

    <label class="grid gap-1 text-sm font-semibold">
        Dirección
        <input type="text" name="direccion" maxlength="255"
               value="<?= htmlspecialchars($direccion) ?>"
               class="<?= $inputClase ?>" required>
    </label>

    <div class="grid grid-cols-2 gap-4">

        <label class="grid gap-1 text-sm font-semibold">
            Latitud
            <input type="text" name="latitud"
                   value="<?= htmlspecialchars($latitud) ?>"
                   placeholder="Ej. 20.5388"
                   class="<?= $inputClase ?>">
        </label>

        <label class="grid gap-1 text-sm font-semibold">
            Longitud
            <input type="text" name="longitud"
                   value="<?= htmlspecialchars($longitud) ?>"
                   placeholder="Ej. -97.4586"
                   class="<?= $inputClase ?>">
        </label>

    </div>

    <p class="text-xs -mt-2">
        Para obtenerlas: en Google Maps haz clic derecho sobre el lugar y
        toca los números que aparecen para copiarlos. Puedes pegar los dos
        juntos en Latitud. Si las dejas vacías, el mapa usará la dirección.
    </p>

    <label class="grid gap-1 text-sm font-semibold">
        Días de atención
        <input type="text" name="dias_atencion" maxlength="100"
               value="<?= htmlspecialchars($dias) ?>"
               placeholder="Ej. Lunes a Domingo"
               class="<?= $inputClase ?>" required>
    </label>

    <div class="grid grid-cols-2 gap-4">

        <label class="grid gap-1 text-sm font-semibold">
            Hora de apertura
            <input type="time" name="hora_apertura"
                   value="<?= htmlspecialchars($apertura) ?>"
                   class="<?= $inputClase ?>" required>
        </label>

        <label class="grid gap-1 text-sm font-semibold">
            Hora de cierre
            <input type="time" name="hora_cierre"
                   value="<?= htmlspecialchars($cierre) ?>"
                   class="<?= $inputClase ?>" required>
        </label>

    </div>

    <div class="flex flex-wrap gap-3">

        <button type="submit"
                class="bg-moka text-crema rounded-xl px-5 py-2 text-sm font-semibold">
            Guardar ubicación
        </button>

        <a href="index.php" class="bg-durazno rounded-xl px-5 py-2 text-sm">
            Cancelar
        </a>

        <a href="../ubicacion.php" target="_blank"
           class="bg-durazno rounded-xl px-5 py-2 text-sm">
            Ver página de Ubicación
        </a>

    </div>

</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>