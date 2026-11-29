<?php

require_once __DIR__ . '/Login/sesion.php';

// Validar sesión si el usuario está autenticado
if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

$titulo = 'Quiénes somos';

// Valores de la cafetería
$valores = [
    ['bi-award', 'Calidad', 'Cuidamos cada detalle y seleccionamos nuestros ingredientes para ofrecer productos de calidad.'],
    ['bi-heart', 'Pasión', 'Preparamos cada bebida y alimento con dedicación y amor por lo que hacemos.'],
    ['bi-people', 'Respeto', 'Brindamos una atención amable, cordial y respetuosa a todos nuestros clientes.'],
    ['bi-shield-check', 'Compromiso', 'Trabajamos para ofrecer un excelente servicio y satisfacer a nuestros clientes.']
];

include __DIR__ . '/includes/header.php';

?>

<div class="max-w-6xl mx-auto">

    <!-- Encabezado -->
    <div class="flex items-center gap-4 mb-6">

        <a href="index.php"
           class="text-2xl leading-none"
           aria-label="Regresar">

            <i class="bi bi-arrow-left"></i>

        </a>

        <h1 class="text-2xl font-bold">Quiénes somos</h1>

    </div>

    <!-- Presentación -->
    <section class="grid md:grid-cols-2 gap-8 items-center mb-10">

        <img src="img/cafe-login.jpg"
             alt="Café de Coffee Shop"
             class="w-full h-80 object-cover rounded-2xl">

        <div>

            <p class="text-sm font-semibold text-cafe mb-2">
                CONOCE NUESTRA ESENCIA
            </p>

            <h2 class="text-3xl font-bold mb-4">
                Más que una taza de café
            </h2>

            <p class="text-sm leading-relaxed mb-4">

                Coffee Shop es un espacio pensado para disfrutar
                de deliciosas bebidas, alimentos y momentos
                especiales en un ambiente agradable y acogedor.

            </p>

            <p class="text-sm leading-relaxed">

                Nuestra pasión por el café nos inspira a ofrecer
                sabores únicos, ingredientes de calidad y una
                atención cálida, haciendo de cada visita una
                experiencia especial para nuestros clientes.

            </p>

        </div>

    </section>

    <!-- Nuestra historia -->
    <section class="bg-durazno rounded-2xl p-6 mb-8">

        <h2 class="text-xl font-bold mb-3">
            Nuestra historia
        </h2>

        <p class="text-sm leading-relaxed">

            Coffee Shop nace del amor por el café y del deseo
            de crear un espacio donde las personas puedan
            disfrutar de sus bebidas y alimentos favoritos.
            Buscamos compartir momentos especiales, ofreciendo
            una variedad de sabores y preparaciones que conviertan
            cada visita en una experiencia agradable e inolvidable.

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

                Ofrecer bebidas y alimentos de excelente calidad,
                preparados con dedicación y cuidado, brindando
                una atención amable y un ambiente acogedor
                que permita a nuestros clientes disfrutar
                de cada momento.

            </p>

        </article>

        <article class="bg-white border border-borde rounded-2xl p-6">

            <i class="bi bi-eye text-3xl text-cafe"></i>

            <h2 class="text-xl font-bold my-3">
                Nuestra visión
            </h2>

            <p class="text-sm leading-relaxed">

                Ser una cafetería reconocida por la calidad
                de sus productos, el sabor de sus preparaciones,
                la excelencia en el servicio y la satisfacción
                de sus clientes, convirtiéndonos en su lugar
                favorito para disfrutar de un buen café.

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

                    <i class="bi <?= htmlspecialchars($valor[0]) ?> text-3xl text-cafe"></i>

                    <h3 class="font-bold my-3">
                        <?= htmlspecialchars($valor[1]) ?>
                    </h3>

                    <p class="text-sm leading-relaxed">
                        <?= htmlspecialchars($valor[2]) ?>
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

            Nos comprometemos a ofrecerte productos de calidad,
            deliciosos sabores y una atención excepcional.
            Queremos que cada visita sea una oportunidad para
            relajarte, compartir momentos especiales y disfrutar
            de una buena taza de café.

        </p>

        <a href="index.php#menu"
           class="inline-block bg-crema text-moka rounded-xl px-6 py-3 text-sm font-bold">

            Explorar nuestro menú

        </a>

    </section>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>