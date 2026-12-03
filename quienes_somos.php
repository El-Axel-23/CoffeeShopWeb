<?php

require_once _DIR_ . '/Login/sesion.php';
require_once _DIR_ . '/config/conexion.php';

// Validar sesión si el usuario está autenticado
if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

$titulo = 'Quiénes somos';

// Valores por defecto de respaldo
$info = [
    'subtitulo'   => 'CONOCE NUESTRA ESENCIA',
    'titulo_hero' => 'Más que una taza de café',
    'intro_1'     => 'Coffee Shop es un espacio pensado para disfrutar de deliciosas bebidas, alimentos y momentos especiales en un ambiente agradable y acogedor.',
    'intro_2'     => 'Nuestra pasión por el café nos inspira a ofrecer sabores únicos, ingredientes de calidad y una atención cálida, haciendo de cada visita una experiencia especial para nuestros clientes.',
    'historia'    => 'Coffee Shop nace del amor por el café y del deseo de crear un espacio donde las personas puedan disfrutar de sus bebidas y alimentos favoritos. Buscamos compartir momentos especiales, ofreciendo una variedad de sabores y preparaciones que conviertan cada visita en una experiencia agradable e inolvidable.',
    'mision'      => 'Ofrecer bebidas y alimentos de excelente calidad, preparados con dedicación y cuidado, brindando una atención amable y un ambiente acogedor que permita a nuestros clientes disfrutar de cada momento.',
    'vision'      => 'Ser una cafetería reconocida por la calidad de sus productos, el sabor de sus preparaciones, la excelencia en el servicio y la satisfacción de sus clientes, convirtiéndonos en su lugar favorito para disfrutar de un buen café.',
    'compromiso'  => 'Nos comprometemos a ofrecerte productos de calidad, deliciosos sabores y una atención excepcional. Queremos que cada visita sea una oportunidad para relajarte, compartir momentos especiales y disfrutar de una buena taza de café.',
    'imagen_url'  => 'img/cafe-login.jpg'
];

$valores = [
    ['icono' => 'bi-award',        'titulo' => 'Calidad',    'descripcion' => 'Cuidamos cada detalle y seleccionamos nuestros ingredientes para ofrecer productos de calidad.'],
    ['icono' => 'bi-heart',        'titulo' => 'Pasión',     'descripcion' => 'Preparamos cada bebida y alimento con dedicación y amor por lo que hacemos.'],
    ['icono' => 'bi-people',       'titulo' => 'Respeto',    'descripcion' => 'Brindamos una atención amable, cordial y respetuosa a todos nuestros clientes.'],
    ['icono' => 'bi-shield-check', 'titulo' => 'Compromiso', 'descripcion' => 'Trabajamos para ofrecer un excelente servicio y satisfacer a nuestros clientes.']
];

// Leer información principal desde MySQL
$resInfo = mysqli_query($conexion, "SELECT * FROM quienes_somos_info ORDER BY id_info ASC LIMIT 1");
if ($resInfo && mysqli_num_rows($resInfo) > 0) {
    $filaInfo = mysqli_fetch_assoc($resInfo);
    $info = array_merge($info, $filaInfo);
}

// Leer valores desde MySQL
$resValores = mysqli_query($conexion, "SELECT icono, titulo, descripcion FROM quienes_somos_valores ORDER BY orden ASC, id_valor ASC");
if ($resValores && mysqli_num_rows($resValores) > 0) {
    $valoresBD = [];
    while ($filaValor = mysqli_fetch_assoc($resValores)) {
        $valoresBD[] = $filaValor;
    }
    $valores = $valoresBD;
}

include _DIR_ . '/includes/header.php';

?>

<div class="max-w-6xl mx-auto">

    <!-- Encabezado -->
    <div class="flex items-center justify-between gap-4 mb-6">

        <div class="flex items-center gap-4">
            <a href="index.php"
               class="text-2xl leading-none"
               aria-label="Regresar">

                <i class="bi bi-arrow-left"></i>

            </a>

            <h1 class="text-2xl font-bold">Quiénes somos</h1>
        </div>

        <a href="dashboard_quienes_somos.php"
           class="bg-durazno border border-borde rounded-xl px-4 py-2 text-sm font-semibold">

            Editar en dashboard

        </a>

    </div>

    <!-- Presentación -->
    <section class="grid md:grid-cols-2 gap-8 items-center mb-10">

        <img src="<?= htmlspecialchars($info['imagen_url']) ?>"
             alt="Café de Coffee Shop"
             class="w-full h-80 object-cover rounded-2xl">

        <div>

            <p class="text-sm font-semibold text-cafe mb-2">
                <?= htmlspecialchars($info['subtitulo']) ?>
            </p>

            <h2 class="text-3xl font-bold mb-4">
                <?= htmlspecialchars($info['titulo_hero']) ?>
            </h2>

            <p class="text-sm leading-relaxed mb-4">

                <?= htmlspecialchars($info['intro_1']) ?>

            </p>

            <p class="text-sm leading-relaxed">

                <?= htmlspecialchars($info['intro_2']) ?>

            </p>

        </div>

    </section>

    <!-- Nuestra historia -->
    <section class="bg-durazno rounded-2xl p-6 mb-8">

        <h2 class="text-xl font-bold mb-3">
            Nuestra historia
        </h2>

        <p class="text-sm leading-relaxed">

            <?= htmlspecialchars($info['historia']) ?>

        </p>

    </section>

    <!-- Misión y visión -->
    <section class="grid md:grid-cols-2 gap-5 mb-10">

        <article class="bg-white border border-borde rounded-2xl p-6">

            <i class="bi bi-bullseye text-3xl text-cafe"></i>

            <h2 class="text-xl font-bold my-3">
                Nuestra misión
            </h2>

            <p class="text-sm leading-relaxed">

                <?= htmlspecialchars($info['mision']) ?>

            </p>

        </article>

        <article class="bg-white border border-borde rounded-2xl p-6">

            <i class="bi bi-eye text-3xl text-cafe"></i>

            <h2 class="text-xl font-bold my-3">
                Nuestra visión
            </h2>

            <p class="text-sm leading-relaxed">

                <?= htmlspecialchars($info['vision']) ?>

            </p>

        </article>

    </section>

    <!-- Valores -->
    <section class="mb-10">

        <h2 class="text-xl font-bold text-center mb-6">
            Nuestros valores
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            <?php foreach ($valores as $valor): ?>

                <article class="bg-durazno rounded-2xl p-5 text-center">

                    <i class="bi <?= htmlspecialchars($valor['icono']) ?> text-3xl text-cafe"></i>

                    <h3 class="font-bold my-3">
                        <?= htmlspecialchars($valor['titulo']) ?>
                    </h3>

                    <p class="text-sm leading-relaxed">
                        <?= htmlspecialchars($valor['descripcion']) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Nuestro compromiso -->
    <section class="bg-moka text-crema rounded-2xl p-8 text-center">

        <i class="bi bi-cup-hot text-4xl"></i>

        <h2 class="text-2xl font-bold my-4">
            Nuestro compromiso contigo
        </h2>

        <p class="text-sm leading-relaxed mb-6">

            <?= htmlspecialchars($info['compromiso']) ?>

        </p>

        <a href="index.php#menu"
           class="inline-block bg-crema text-moka rounded-xl px-6 py-3 text-sm font-bold">

            Explorar nuestro menú

        </a>

    </section>

</div>

<?php include _DIR_ . '/includes/footer.php'; ?>