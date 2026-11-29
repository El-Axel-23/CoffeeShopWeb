<?php

require_once __DIR__ . '/../Login/sesion.php';

verificarSesion('../Login/login.php', 'cliente');

$idUsuario = (int) $_SESSION['id_usuario'];
$iniciales = mb_strtoupper(mb_substr($_SESSION['nombre_completo'], 0, 2));

// Generar token de seguridad
if (!isset($_SESSION['csrf_carrito'])) {
    $_SESSION['csrf_carrito'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Coffee Shop | Carrito</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>

        :root {
            --fondo: #fdf6ec;
            --arena: #f5e8d6;
            --marca: #c4511a;
            --texto: #3e1f0f;
        }

        body {
            background: var(--fondo);
            color: var(--texto);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-size: .85rem;
        }

        main {
            flex: 1;
        }

        .navbar {
            background: white;
            border-bottom: 1px solid #efe6d8;
        }

        .navbar-brand {
            color: var(--texto);
        }

        .nav-link {
            color: var(--texto);
            font-weight: 500;
            font-size: .8rem;
        }

        .nav-link.active {
            color: var(--marca) !important;
            text-decoration: underline;
        }

        .avatar {
            background: var(--arena);
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            color: var(--texto);
            text-decoration: none;
        }

        .page-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 1.8rem 0 1.2rem;
        }

        .cs-card {
            background: white;
            border: 1px solid #efe6d8;
            border-radius: 12px;
            box-shadow: 0 1px 4px #0000000d;
        }

        .item-thumb {
            width: 52px;
            height: 52px;
            background: var(--arena);
            border-radius: 8px;
            overflow: hidden;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }

        .item-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .price-accent {
            color: var(--marca);
            font-weight: 700;
        }

        .btn-cs {
            background: var(--marca);
            color: white;
            font-weight: 700;
            padding: .8rem;
            border-radius: 8px;
        }

        .btn-cs:hover,
        .btn-cs:disabled {
            background: #a84214;
            color: white;
        }

        .pay-option {
            display: flex;
            align-items: center;
            gap: .75rem;
            background: var(--arena);
            border: 2px solid transparent;
            border-radius: 10px;
            padding: .8rem;
            cursor: pointer;
            margin-bottom: .7rem;
        }

        .pay-option.selected {
            border-color: var(--marca);
        }

        .form-check-input:checked {
            background-color: var(--marca);
            border-color: var(--marca);
        }

        .check-circle {
            width: 64px;
            height: 64px;
            background: #4f7a44;
            color: white;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 2rem;
            margin: auto;
        }

        .order-box {
            background: var(--arena);
            border-radius: 10px;
            padding: 1rem;
        }

        footer {
            background: var(--arena);
            padding: 1rem;
            margin-top: 3rem;
        }

        footer a {
            color: var(--texto);
            text-decoration: none;
        }

        footer a:hover {
            color: var(--marca);
        }

        .view {
            display: none;
        }

        .view.active {
            display: block;
        }

    </style>

</head>

<body>

    <!-- Barra de navegación -->
    <header>

        <nav class="navbar navbar-expand-lg">
            <div class="container">

                <a class="navbar-brand" href="../index.php">
                    <i class="bi bi-cup-hot"></i> COFFEE SHOP
                </a>

                <button class="navbar-toggler" type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#menuNav"
                        aria-controls="menuNav"
                        aria-expanded="false"
                        aria-label="Abrir menú">

                    <span class="navbar-toggler-icon"></span>

                </button>

                <div class="collapse navbar-collapse" id="menuNav">

                    <ul class="navbar-nav me-auto">

                        <li class="nav-item">
                            <a class="nav-link" href="../index.php">Inicio</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="../index.php#menu">Menú</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-nowrap" href="../quienes_somos.php">
                                Quiénes somos
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="../Favoritos/favoritos.php">
                                Favoritos
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link text-nowrap"
                               href="../Pedidos/mis_pedidos.php"
                               id="navPedidos">

                                Mis pedidos

                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="../ubicacion.php">Ubicación</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="../ayuda.php">Ayuda</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link active text-nowrap"
                               href="index.php"
                               id="navCarrito">

                                Carrito

                            </a>
                        </li>

                    </ul>

                    <!-- Iconos del usuario -->
                    <div class="d-flex align-items-center gap-3">

                        <a href="../Notificaciones/notificaciones.php"
                           class="text-reset text-decoration-none"
                           aria-label="Notificaciones">

                            <i class="bi bi-bell fs-5"></i>

                        </a>

                        <a href="../perfil.php"
                           class="avatar"
                           aria-label="Mi perfil">

                            <?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?>

                        </a>

                    </div>

                </div>

            </div>
        </nav>

    </header>

    <!-- Contenido principal -->
    <main class="container pb-4">

        <!-- Mensajes de error -->
        <div id="alertaError"
             class="alert alert-danger mt-3 d-none"
             role="alert">
        </div>

        <!-- Mi carrito -->
        <section id="view-cart" class="view active">

            <h1 class="page-title">Mi carrito</h1>

            <div class="row g-4">

                <div class="col-lg-7">

                    <div id="cartItems" class="d-grid gap-3">

                        <div class="cs-card p-4 text-center">
                            Cargando carrito...
                        </div>

                    </div>

                </div>

                <div class="col-lg-5">

                    <div class="cs-card p-3 mb-3">

                        <h2 class="fs-6 fw-bold">Resumen de costos</h2>

                        <div class="d-flex justify-content-between mb-2">

                            <span>Subtotal</span>
                            <span id="subtotal" class="price-accent">$0.00</span>

                        </div>

                        <div class="d-flex justify-content-between border-bottom pb-2 mb-2">

                            <span>Impuestos</span>
                            <span id="impuestos" class="price-accent">$0.00</span>

                        </div>

                        <div class="d-flex justify-content-between">

                            <strong>Total a pagar:</strong>
                            <span id="total" class="price-accent fs-4">$0.00</span>

                        </div>

                    </div>

                    <button type="button"
                            class="btn btn-cs w-100"
                            id="btnConfirmarPagar"
                            disabled>

                        Confirmar y pagar

                    </button>

                </div>

            </div>

        </section>

        <!-- Forma de pago -->
        <section id="view-checkout" class="view">

            <h1 class="page-title">Finaliza tu pedido</h1>

            <div class="row g-4">

                <div class="col-lg-7">
                    <div id="checkoutItems" class="d-grid gap-3"></div>
                </div>

                <div class="col-lg-5">

                    <div class="cs-card p-3">

                        <h2 class="fs-6 fw-bold">¿Cómo quieres pagar?</h2>

                        <!-- Pago en la cafetería -->
                        <label class="pay-option selected" id="optCafeteria">

                            <i class="bi bi-shop fs-4"></i>

                            <span>

                                <strong>Pagar en la cafetería</strong><br>
                                Efectivo al recoger tu pedido

                            </span>

                            <input class="form-check-input ms-auto"
                                   type="radio"
                                   name="pago"
                                   value="en_cafeteria"
                                   checked>

                        </label>

                        <!-- Entrega a domicilio -->
                        <label class="pay-option" id="optDomicilio">

                            <i class="bi bi-scooter fs-4"></i>

                            <span>

                                <strong>Entrega a domicilio</strong><br>
                                Efectivo al recibir tu pedido

                            </span>

                            <input class="form-check-input ms-auto"
                                   type="radio"
                                   name="pago"
                                   value="domicilio">

                        </label>

                        <!-- Dirección -->
                        <div id="domicilioFields" class="d-none mb-3">

                            <label for="direccion">Dirección de entrega</label>

                            <input type="text"
                                   id="direccion"
                                   class="form-control mb-2"
                                   maxlength="200">

                            <label for="referencias">Referencias (opcional)</label>

                            <input type="text"
                                   id="referencias"
                                   class="form-control"
                                   maxlength="200">

                        </div>

                        <div class="d-flex justify-content-between my-3">

                            <strong>Total a pagar:</strong>
                            <span id="totalCheckout" class="price-accent">$0.00</span>

                        </div>

                        <button type="button"
                                class="btn btn-cs w-100 mb-2"
                                id="btnConfirmarPedido"
                                disabled>

                            Confirmar pedido

                        </button>

                        <button type="button"
                                class="btn btn-link w-100"
                                id="btnCancelar">

                            Cancelar

                        </button>

                    </div>

                </div>

            </div>

        </section>

        <!-- Pedido confirmado -->
        <section id="view-done" class="view">

            <h1 class="page-title">Pedido confirmado</h1>

            <div class="text-center mx-auto mt-4" style="max-width: 320px">

                <div class="check-circle">

                    <i class="bi bi-check-lg"></i>

                </div>

                <h2 class="fs-6 fw-bold mt-3">
                    ¡Pedido confirmado!
                </h2>

                <p id="doneMessage"></p>

                <div class="order-box text-start mb-3">

                    <div id="doneItems"></div>
                    <strong id="doneTotal"></strong>

                </div>

                <a href="../index.php" class="btn btn-cs w-100 mb-2">
                    Volver al inicio
                </a>

                <a href="../Pedidos/mis_pedidos.php" class="btn btn-outline-secondary w-100">
                    Ver mis pedidos
                </a>

            </div>

        </section>

        <!-- Mis pedidos -->
        <section id="view-orders" class="view">

            <h1 class="page-title">Mis pedidos</h1>

            <div class="row g-3" id="ordersList"></div>

        </section>

    </main>

    <!-- Pie de página -->
    <footer>

        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">

            <span>Coffee Shop · Un momento delicioso en cada sorbo</span>

            <div class="d-flex flex-wrap align-items-center gap-3">

                <a href="../index.php#menu">Menú</a>
                <span>·</span>

                <a href="../quienes_somos.php">Quiénes somos</a>
                <span>·</span>

                <a href="../ubicacion.php">Ubicación</a>
                <span>·</span>

                <a href="../ayuda.php">Ayuda</a>

            </div>

        </div>

    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>

        // Ruta de las APIs
        const API = '../';

        const ID_USUARIO = <?= $idUsuario ?>;
        const CSRF = <?= json_encode($_SESSION['csrf_carrito']) ?>;

        let carrito = {
            items: [],
            subtotal: 0,
            impuestos: 0,
            total: 0
        };

        let confirmando = false;

        // Obtener elemento
        function $(id) {

            return document.getElementById(id);
        }

        // Formato de moneda
        function money(numero) {

            return '$' + Number(numero).toFixed(2);
        }

        // Escapar caracteres especiales
        function esc(texto) {

            const entidades = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            };

            return String(texto ?? '').replace(/[&<>"']/g, function(c) {
                return entidades[c];
            });
        }

        // Consultar las APIs
        async function api(url, opciones = {}) {

            opciones.credentials = 'same-origin';

            const respuesta = await fetch(API + url, opciones);

            // Detectar redirecciones al inicio de sesión
            if (respuesta.redirected) {

                if (new URL(respuesta.url).pathname.endsWith('/Login/login.php')) {

                    window.location.href = '../Login/login.php';

                    throw new Error('Tu sesión ha finalizado.');
                }
            }

            const contenido = respuesta.headers.get('Content-Type') || '';

            // Validar que la respuesta sea JSON
            if (!contenido.includes('application/json')) {

                if (respuesta.status === 404) {

                    throw new Error('No se encontró la API: ' + url.split('?')[0]);
                }

                throw new Error(
                    'La API ' + url.split('?')[0] +
                    ' no devolvió una respuesta JSON válida. HTTP ' +
                    respuesta.status
                );
            }

            let datos;

            try {

                datos = await respuesta.json();

            } catch (error) {

                throw new Error('La respuesta JSON del servidor no es válida.');
            }

            if (!datos || typeof datos !== 'object') {

                throw new Error('Respuesta incorrecta del servidor.');
            }

            if (!respuesta.ok ||
                datos.ok === false ||
                datos.status === false) {

                throw new Error(
                    datos.error ||
                    datos.message ||
                    'Error del servidor.'
                );
            }

            return datos.status === true && datos.data !== undefined
                ? datos.data
                : datos;
        }

        // Mostrar mensajes de error
        function mostrarError(mensaje) {

            $('alertaError').textContent = mensaje;

            $('alertaError').classList.toggle('d-none', !mensaje);
        }

        // Cambiar de pantalla
        function mostrarVista(vista) {

            for (const elemento of document.querySelectorAll('.view')) {

                elemento.classList.remove('active');
            }

            $('view-' + vista).classList.add('active');

            $('navCarrito').classList.toggle('active', vista !== 'orders');
            $('navPedidos').classList.toggle('active', vista === 'orders');

            window.scrollTo(0, 0);
        }

        // Mostrar productos del carrito
        function renderCarrito() {

            let html = '';
            let cantidad = 0;

            for (const p of carrito.items) {

                const imagen = p.imagen_url
                    ? `<img src="${esc(encodeURI('../' + p.imagen_url))}" alt=""
                            onerror="this.replaceWith('☕')">`
                    : '<i class="bi bi-cup-hot fs-4"></i>';

                html += `
                    <div class="cs-card p-2 d-flex align-items-center gap-3">

                        <div class="item-thumb">
                            ${imagen}
                        </div>

                        <div>

                            <strong>
                                ${Number(p.cantidad)} ${esc(p.nombre)}
                            </strong>

                            <div>${esc(p.detalle)}</div>

                            <span class="price-accent">
                                ${money(p.subtotal)}
                            </span>

                        </div>

                    </div>`;

                cantidad += Number(p.cantidad);
            }

            $('cartItems').innerHTML = html ||
                '<div class="cs-card p-4 text-center">Tu carrito está vacío.</div>';

            $('checkoutItems').innerHTML = html;

            $('subtotal').textContent = money(carrito.subtotal);
            $('impuestos').textContent = money(carrito.impuestos);
            $('total').textContent = money(carrito.total);
            $('totalCheckout').textContent = money(carrito.total);

            $('navCarrito').textContent = `Carrito (${cantidad})`;

            $('btnConfirmarPagar').disabled = cantidad === 0;

            $('btnConfirmarPedido').disabled =
                cantidad === 0 || confirmando;
        }

        // Consultar carrito
        async function cargarCarrito() {

            $('btnConfirmarPagar').disabled = true;
            $('btnConfirmarPedido').disabled = true;

            try {

                const datos = await api(
                    'carrito.php?id_usuario=' + ID_USUARIO
                );

                if (!datos || !Array.isArray(datos.items)) {

                    throw new Error('La API del carrito devolvió datos incorrectos.');
                }

                carrito = datos;

                mostrarError('');
                renderCarrito();

            } catch (error) {

                carrito = {
                    items: [],
                    subtotal: 0,
                    impuestos: 0,
                    total: 0
                };

                $('cartItems').innerHTML =
                    '<div class="cs-card p-4 text-center">No fue posible cargar el carrito.</div>';

                $('checkoutItems').innerHTML = '';

                $('subtotal').textContent = '—';
                $('impuestos').textContent = '—';
                $('total').textContent = '—';
                $('totalCheckout').textContent = '—';

                $('navCarrito').textContent = 'Carrito';

                $('btnConfirmarPagar').disabled = true;
                $('btnConfirmarPedido').disabled = true;

                mostrarError(error.message);
            }
        }

        // Consultar pedidos
        async function cargarPedidos() {

            try {

                const datos = await api(
                    'pedidos.php?id_usuario=' + ID_USUARIO
                );

                if (!datos || !Array.isArray(datos.pedidos)) {

                    throw new Error('No se recibieron correctamente los pedidos.');
                }

                let html = '';

                for (const p of datos.pedidos) {

                    html += `
                        <div class="col-md-6">

                            <div class="cs-card p-3 h-100">

                                <strong>
                                    Pedido #${Number(p.id_pedido)} · ${esc(p.fecha)}
                                </strong>

                                <p class="my-2">
                                    ${esc(p.productos)}
                                </p>

                                <p>
                                    Total: ${money(p.total)}
                                </p>

                                <span class="badge text-bg-secondary">
                                    ${esc(p.estado_texto)}
                                </span>

                                <div class="mt-3">

                                    <a href="../Pedidos/detalle_pedido.php?id_pedido=${Number(p.id_pedido)}"
                                       class="btn btn-outline-secondary btn-sm">

                                        Ver detalle

                                    </a>

                                </div>

                            </div>

                        </div>`;
                }

                $('ordersList').innerHTML = html ||
                    '<div class="cs-card p-4">Aún no tienes pedidos.</div>';

                mostrarError('');

            } catch (error) {

                $('ordersList').innerHTML = '';

                mostrarError(error.message);
            }
        }

        // Obtener tipo de entrega
        function tipoEntrega() {

            return document.querySelector(
                'input[name="pago"]:checked'
            ).value;
        }

        // Cambiar forma de pago
        function cambiarPago() {

            const domicilio = tipoEntrega() === 'domicilio';

            $('optCafeteria').classList.toggle('selected', !domicilio);

            $('optDomicilio').classList.toggle('selected', domicilio);

            $('domicilioFields').classList.toggle('d-none', !domicilio);
        }

        // Registrar pedido
        async function confirmarPedido() {

            if (confirmando) {
                return;
            }

            const tipo = tipoEntrega();

            const direccion = $('direccion').value.trim();
            const referencias = $('referencias').value.trim();

            // Validar productos
            if (!carrito.items.length) {

                mostrarError('Tu carrito está vacío.');
                return;
            }

            // Validar dirección
            if (tipo === 'domicilio' && !direccion) {

                mostrarError('Escribe la dirección de entrega.');

                $('direccion').focus();

                return;
            }

            confirmando = true;

            $('btnConfirmarPedido').disabled = true;

            mostrarError('');

            try {

                const pedido = await api('crear_pedido.php', {

                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF
                    },

                    body: JSON.stringify({

                        id_usuario: ID_USUARIO,
                        tipo_entrega: tipo,
                        direccion: direccion,
                        referencias: referencias

                    })

                });

                // Mostrar confirmación
                $('doneMessage').textContent = tipo === 'domicilio'
                    ? 'Tu pedido fue registrado. Pagarás en efectivo al recibirlo.'
                    : 'Recoge tu pedido en la cafetería y paga en efectivo.';

                // Usar los productos devueltos por la API
                const productosPedido = Array.isArray(pedido?.items)
                    ? pedido.items
                    : carrito.items;

                let html = '';

                for (const p of productosPedido) {

                    html += `
                        <p>
                            ${Number(p.cantidad)} ${esc(p.nombre)}
                        </p>`;
                }

                $('doneItems').innerHTML = html;

                $('doneTotal').textContent =
                    'Total: ' + money(pedido?.total ?? carrito.total);

                $('direccion').value = '';
                $('referencias').value = '';

                // Limpiar carrito y mostrar confirmación
                carrito = {
                    items: [],
                    subtotal: 0,
                    impuestos: 0,
                    total: 0
                };

                renderCarrito();

                mostrarVista('done');

                await cargarCarrito();

            } catch (error) {

                mostrarError(error.message);

            } finally {

                confirmando = false;

                $('btnConfirmarPedido').disabled =
                    carrito.items.length === 0;
            }
        }

        // Abrir pantalla de pago
        function abrirPago() {

            if (!carrito.items.length || confirmando) {
                return;
            }

            mostrarError('');

            mostrarVista('checkout');
        }

        // Cancelar pago
        function cancelarPago() {

            if (confirmando) {
                return;
            }

            mostrarError('');

            mostrarVista('cart');
        }

        // Abrir pedidos
        function abrirPedidos(evento) {

            evento.preventDefault();

            if (confirmando) {
                return;
            }

            mostrarVista('orders');

            cargarPedidos();
        }

        // Abrir carrito
        function abrirCarrito(evento) {

            evento.preventDefault();

            if (confirmando) {
                return;
            }

            mostrarVista('cart');

            cargarCarrito();
        }

        // Eventos de las opciones de pago
        for (const radio of document.querySelectorAll('input[name="pago"]')) {

            radio.addEventListener('change', cambiarPago);
        }

        // Eventos de los botones
        $('btnConfirmarPagar').addEventListener('click', abrirPago);

        $('btnCancelar').addEventListener('click', cancelarPago);

        $('btnConfirmarPedido').addEventListener('click', confirmarPedido);

        $('navPedidos').addEventListener('click', abrirPedidos);

        $('navCarrito').addEventListener('click', abrirCarrito);

        // Cargar datos iniciales
        cargarCarrito();

    </script>

</body>
</html>