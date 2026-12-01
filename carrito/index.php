<?php
require_once __DIR__ . '/../Login/sesion.php';
verificarSesion('../Login/login.php', 'cliente');

$idUsuario = (int) $_SESSION['id_usuario'];
$iniciales = mb_strtoupper(mb_substr($_SESSION['nombre_completo'], 0, 2));
$_SESSION['csrf_carrito'] ??= bin2hex(random_bytes(32));

$nav = [
    '../index.php' => ['Inicio', ''], '../index.php#menu' => ['Menú', ''],
    '../quienes_somos.php' => ['Quiénes somos', ''], '../Favoritos/favoritos.php' => ['Favoritos', ''],
    '../Pedidos/mis_pedidos.php' => ['Mis pedidos', 'navPedidos'], '../ubicacion.php' => ['Ubicación', ''],
    '../ayuda.php' => ['Ayuda', ''], 'index.php' => ['Carrito', 'navCarrito'],
];
$pagos = [
    ['en_cafeteria', 'shop', 'Pagar en la cafetería', 'Efectivo al recoger tu pedido'],
    ['domicilio', 'scooter', 'Entrega a domicilio', 'Efectivo al recibir tu pedido'],
];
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
:root { --arena: #f5e8d6; --marca: #c4511a; --texto: #3e1f0f; }
body { background: #fdf6ec; color: var(--texto); font-size: .85rem; }
.nav-link, .navbar-brand { color: var(--texto); font-weight: 500; font-size: .8rem; }
.nav-link.active { color: var(--marca) !important; text-decoration: underline; }
.arena { background: var(--arena); }
.cs-card { background: #fff; border: 1px solid #efe6d8; border-radius: 12px; box-shadow: 0 1px 4px #0000000d; }
.item-thumb { width: 52px; height: 52px; flex-shrink: 0; }
.item-thumb img { width: 100%; height: 100%; object-fit: cover; }
.price-accent { color: var(--marca); font-weight: 700; }
.btn-cs { background: var(--marca); color: #fff; font-weight: 700; padding: .8rem; }
.btn-cs:hover, .btn-cs:disabled { background: #a84214; color: #fff; }
.btn-del { color: #9b9189; }
.btn-del:hover:not(:disabled) { color: #c0392b; }
.pay-option { border: 2px solid transparent; cursor: pointer; }
.pay-option.selected { border-color: var(--marca); }
.form-check-input:checked { background-color: var(--marca); border-color: var(--marca); }
.check-circle { width: 64px; height: 64px; background: #4f7a44; font-size: 2rem; }
.view { display: none; }
.view.active { display: block; }
footer a { color: var(--texto); text-decoration: none; }
footer a:hover { color: var(--marca); }
</style>
</head>
<body class="min-vh-100 d-flex flex-column">

<nav class="navbar navbar-expand-lg bg-white border-bottom">
  <div class="container">
    <a class="navbar-brand" href="../index.php"><i class="bi bi-cup-hot"></i> COFFEE SHOP</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav" aria-label="Abrir menú">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menuNav">
      <ul class="navbar-nav me-auto">
        <?php foreach ($nav as $href => [$texto, $id]): ?>
          <li class="nav-item">
            <a class="nav-link text-nowrap<?= $id === 'navCarrito' ? ' active' : '' ?>" href="<?= $href ?>"<?= $id ? " id=\"$id\"" : '' ?>><?= $texto ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <a href="../Notificaciones/notificaciones.php" class="text-reset" aria-label="Notificaciones"><i class="bi bi-bell fs-5"></i></a>
        <a href="../perfil.php" class="arena rounded-circle d-grid text-reset text-decoration-none" style="width:36px;height:36px;place-items:center" aria-label="Mi perfil"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></a>
      </div>
    </div>
  </div>
</nav>

<main class="container pb-4 flex-grow-1">
  <div id="alertaError" class="alert alert-danger mt-3 d-none" role="alert"></div>

  <!-- Mi carrito -->
  <section id="view-cart" class="view active">
    <h1 class="fs-3 fw-bold my-4">Mi carrito</h1>
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="d-flex justify-content-end mb-2">
          <button type="button" class="btn btn-sm btn-link btn-del text-decoration-none" id="btnVaciar" disabled>
            <i class="bi bi-trash3"></i> Vaciar carrito
          </button>
        </div>
        <div id="cartItems" class="d-grid gap-3"><div class="cs-card p-4 text-center">Cargando carrito...</div></div>
      </div>
      <div class="col-lg-5">
        <div class="cs-card p-3 mb-3">
          <h2 class="fs-6 fw-bold">Resumen de costos</h2>
          <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span id="subtotal" class="price-accent">$0.00</span></div>
          <div class="d-flex justify-content-between border-bottom pb-2 mb-2"><span>Impuestos</span><span id="impuestos" class="price-accent">$0.00</span></div>
          <div class="d-flex justify-content-between"><strong>Total a pagar:</strong><span id="total" class="price-accent fs-4">$0.00</span></div>
        </div>
        <button type="button" class="btn btn-cs w-100" id="btnConfirmarPagar" disabled>Confirmar y pagar</button>
      </div>
    </div>
  </section>

  <!-- Forma de pago -->
  <section id="view-checkout" class="view">
    <h1 class="fs-3 fw-bold my-4">Finaliza tu pedido</h1>
    <div class="row g-4">
      <div class="col-lg-7"><div id="checkoutItems" class="d-grid gap-3"></div></div>
      <div class="col-lg-5">
        <div class="cs-card p-3">
          <h2 class="fs-6 fw-bold">¿Cómo quieres pagar?</h2>
          <?php foreach ($pagos as $i => [$valor, $icono, $titulo, $desc]): ?>
            <label class="pay-option arena d-flex align-items-center gap-3 rounded-3 p-3 mb-2<?= $i ? '' : ' selected' ?>">
              <i class="bi bi-<?= $icono ?> fs-4"></i>
              <span><strong><?= $titulo ?></strong><br><?= $desc ?></span>
              <input class="form-check-input ms-auto" type="radio" name="pago" value="<?= $valor ?>"<?= $i ? '' : ' checked' ?>>
            </label>
          <?php endforeach; ?>

          <div id="domicilioFields" class="d-none mb-3">
            <label for="direccion">Dirección de entrega</label>
            <input type="text" id="direccion" class="form-control mb-2" maxlength="200">
            <label for="referencias">Referencias (opcional)</label>
            <input type="text" id="referencias" class="form-control" maxlength="200">
          </div>

          <div class="d-flex justify-content-between my-3"><strong>Total a pagar:</strong><span id="totalCheckout" class="price-accent">$0.00</span></div>
          <button type="button" class="btn btn-cs w-100 mb-2" id="btnConfirmarPedido" disabled>Confirmar pedido</button>
          <button type="button" class="btn btn-link w-100" id="btnCancelar">Cancelar</button>
        </div>
      </div>
    </div>
  </section>

  <!-- Pedido confirmado -->
  <section id="view-done" class="view">
    <h1 class="fs-3 fw-bold my-4">Pedido confirmado</h1>
    <div class="text-center mx-auto mt-4" style="max-width:320px">
      <div class="check-circle text-white rounded-circle d-grid mx-auto" style="place-items:center"><i class="bi bi-check-lg"></i></div>
      <h2 class="fs-6 fw-bold mt-3">¡Pedido confirmado!</h2>
      <p id="doneMessage"></p>
      <div class="arena rounded-3 p-3 text-start mb-3"><div id="doneItems"></div><strong id="doneTotal"></strong></div>
      <a href="../index.php" class="btn btn-cs w-100 mb-2">Volver al inicio</a>
      <a href="../Pedidos/mis_pedidos.php" class="btn btn-outline-secondary w-100">Ver mis pedidos</a>
    </div>
  </section>

  <!-- Mis pedidos -->
  <section id="view-orders" class="view">
    <h1 class="fs-3 fw-bold my-4">Mis pedidos</h1>
    <div class="row g-3" id="ordersList"></div>
  </section>
</main>

<!-- Confirmar vaciar carrito -->
<div class="modal fade" id="modalVaciar" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-body text-center p-4">
        <p class="fw-bold mb-1">¿Vaciar el carrito?</p>
        <p class="mb-3">Se quitarán todos los productos.</p>
        <button type="button" class="btn btn-outline-secondary btn-sm me-2" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger btn-sm" id="btnVaciarOk">Sí, vaciar</button>
      </div>
    </div>
  </div>
</div>

<footer class="arena p-3 mt-5">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
    <span>Coffee Shop · Un momento delicioso en cada sorbo</span>
    <div class="d-flex flex-wrap gap-3">
      <a href="../index.php#menu">Menú</a>·<a href="../quienes_somos.php">Quiénes somos</a>·<a href="../ubicacion.php">Ubicación</a>·<a href="../ayuda.php">Ayuda</a>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const ID_USUARIO = <?= $idUsuario ?>;
const CSRF = <?= json_encode($_SESSION['csrf_carrito']) ?>;
const CAMPO_ID = 'id_item'; // nombre del id de cada renglón que devuelve carrito.php
const VACIO = { items: [], subtotal: 0, impuestos: 0, total: 0 };
let carrito = { ...VACIO }, confirmando = false;

const $ = id => document.getElementById(id);
const money = n => '$' + Number(n).toFixed(2);
const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

async function api(url, op = {}) {
  const r = await fetch('../' + url, { ...op, credentials: 'same-origin' });
  if (r.redirected && new URL(r.url).pathname.endsWith('/Login/login.php')) {
    location.href = '../Login/login.php';
    throw new Error('Tu sesión ha finalizado.');
  }
  const d = (r.headers.get('Content-Type') || '').includes('application/json') ? await r.json().catch(() => null) : null;
  if (!d || typeof d !== 'object') {
    throw new Error(r.status === 404 ? 'No se encontró la API: ' + url.split('?')[0] : `La API ${url.split('?')[0]} no devolvió una respuesta JSON válida. HTTP ${r.status}`);
  }
  if (!r.ok || d.ok === false || d.status === false) throw new Error(d.error || d.message || 'Error del servidor.');
  return d.status === true && d.data !== undefined ? d.data : d;
}

function mostrarError(msg) {
  $('alertaError').textContent = msg;
  $('alertaError').classList.toggle('d-none', !msg);
}

function mostrarVista(vista) {
  document.querySelectorAll('.view').forEach(v => v.classList.toggle('active', v.id === 'view-' + vista));
  $('navCarrito').classList.toggle('active', vista !== 'orders');
  $('navPedidos').classList.toggle('active', vista === 'orders');
  scrollTo(0, 0);
}

// Tarjeta de producto; borrar = true agrega el botón de eliminar (solo en el carrito)
function itemHtml(p, borrar) {
  const img = p.imagen_url
    ? `<img src="${esc(encodeURI('../' + p.imagen_url))}" alt="" onerror="this.replaceWith('☕')">`
    : '<i class="bi bi-cup-hot fs-4"></i>';
  const btn = borrar
    ? `<button type="button" class="btn btn-link btn-del ms-auto" data-id="${Number(p[CAMPO_ID])}" aria-label="Quitar ${esc(p.nombre)}" title="Quitar"><i class="bi bi-trash fs-5"></i></button>`
    : '';
  return `<div class="cs-card p-2 d-flex align-items-center gap-3">
    <div class="item-thumb arena rounded-2 overflow-hidden d-grid" style="place-items:center">${img}</div>
    <div><strong>${Number(p.cantidad)} ${esc(p.nombre)}</strong><div>${esc(p.detalle)}</div>
    <span class="price-accent">${money(p.subtotal)}</span></div>${btn}</div>`;
}

function renderCarrito() {
  const cantidad = carrito.items.reduce((s, p) => s + Number(p.cantidad), 0);

  $('cartItems').innerHTML = carrito.items.map(p => itemHtml(p, true)).join('')
    || '<div class="cs-card p-4 text-center">Tu carrito está vacío.</div>';
  $('checkoutItems').innerHTML = carrito.items.map(p => itemHtml(p, false)).join('');

  for (const k of ['subtotal', 'impuestos', 'total']) $(k).textContent = money(carrito[k]);
  $('totalCheckout').textContent = money(carrito.total);
  $('navCarrito').textContent = `Carrito (${cantidad})`;
  $('btnConfirmarPagar').disabled = cantidad === 0;
  $('btnConfirmarPedido').disabled = cantidad === 0 || confirmando;
  $('btnVaciar').disabled = cantidad === 0;
}

async function cargarCarrito() {
  $('btnConfirmarPagar').disabled = $('btnConfirmarPedido').disabled = $('btnVaciar').disabled = true;
  try {
    const datos = await api('carrito.php?id_usuario=' + ID_USUARIO);
    if (!Array.isArray(datos?.items)) throw new Error('La API del carrito devolvió datos incorrectos.');
    carrito = datos;
    mostrarError('');
    renderCarrito();
  } catch (e) {
    carrito = { ...VACIO };
    $('cartItems').innerHTML = '<div class="cs-card p-4 text-center">No fue posible cargar el carrito.</div>';
    $('checkoutItems').innerHTML = '';
    ['subtotal', 'impuestos', 'total', 'totalCheckout'].forEach(id => $(id).textContent = '—');
    $('navCarrito').textContent = 'Carrito';
    mostrarError(e.message);
  }
}

// Quitar un producto ({ id_item }) o vaciar todo ({ vaciar: true })
async function quitar(cuerpo) {
  if (confirmando) return;
  confirmando = true;
  document.querySelectorAll('.btn-del').forEach(b => b.disabled = true);
  mostrarError('');
  try {
    const datos = await api('carrito_eliminar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify(cuerpo)
    });
    if (!Array.isArray(datos?.items)) throw new Error('La API del carrito devolvió datos incorrectos.');
    carrito = datos;
  } catch (e) {
    mostrarError(e.message);
  } finally {
    confirmando = false;
    renderCarrito();
  }
}

async function cargarPedidos() {
  try {
    const datos = await api('pedidos.php?id_usuario=' + ID_USUARIO);
    if (!Array.isArray(datos?.pedidos)) throw new Error('No se recibieron correctamente los pedidos.');
    $('ordersList').innerHTML = datos.pedidos.map(p => `<div class="col-md-6"><div class="cs-card p-3 h-100">
      <strong>Pedido #${Number(p.id_pedido)} · ${esc(p.fecha)}</strong>
      <p class="my-2">${esc(p.productos)}</p><p>Total: ${money(p.total)}</p>
      <span class="badge text-bg-secondary">${esc(p.estado_texto)}</span>
      <div class="mt-3"><a href="../Pedidos/detalle_pedido.php?id_pedido=${Number(p.id_pedido)}" class="btn btn-outline-secondary btn-sm">Ver detalle</a></div>
      </div></div>`).join('') || '<div class="cs-card p-4">Aún no tienes pedidos.</div>';
    mostrarError('');
  } catch (e) {
    $('ordersList').innerHTML = '';
    mostrarError(e.message);
  }
}

const tipoEntrega = () => document.querySelector('input[name="pago"]:checked').value;

async function confirmarPedido() {
  if (confirmando) return;
  const tipo = tipoEntrega(), direccion = $('direccion').value.trim(), referencias = $('referencias').value.trim();

  if (!carrito.items.length) return mostrarError('Tu carrito está vacío.');
  if (tipo === 'domicilio' && !direccion) { mostrarError('Escribe la dirección de entrega.'); return $('direccion').focus(); }

  confirmando = true;
  $('btnConfirmarPedido').disabled = true;
  mostrarError('');

  try {
    const pedido = await api('crear_pedido.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify({ id_usuario: ID_USUARIO, tipo_entrega: tipo, direccion, referencias })
    });

    $('doneMessage').textContent = tipo === 'domicilio'
      ? 'Tu pedido fue registrado. Pagarás en efectivo al recibirlo.'
      : 'Recoge tu pedido en la cafetería y paga en efectivo.';
    $('doneItems').innerHTML = (Array.isArray(pedido?.items) ? pedido.items : carrito.items)
      .map(p => `<p>${Number(p.cantidad)} ${esc(p.nombre)}</p>`).join('');
    $('doneTotal').textContent = 'Total: ' + money(pedido?.total ?? carrito.total);
    $('direccion').value = $('referencias').value = '';

    carrito = { ...VACIO };
    renderCarrito();
    mostrarVista('done');
    await cargarCarrito();
  } catch (e) {
    mostrarError(e.message);
  } finally {
    confirmando = false;
    $('btnConfirmarPedido').disabled = !carrito.items.length;
  }
}

const ir = (vista, cargar) => e => { e.preventDefault(); if (!confirmando) { mostrarVista(vista); cargar(); } };
const modalVaciar = new bootstrap.Modal($('modalVaciar'));

document.querySelectorAll('input[name="pago"]').forEach(r => r.addEventListener('change', () => {
  document.querySelectorAll('.pay-option').forEach(l => l.classList.toggle('selected', l.querySelector('input').checked));
  $('domicilioFields').classList.toggle('d-none', tipoEntrega() !== 'domicilio');
}));

$('cartItems').addEventListener('click', e => {
  const btn = e.target.closest('.btn-del');
  if (btn) quitar({ id_item: Number(btn.dataset.id) });
});
$('btnVaciar').onclick = () => modalVaciar.show();
$('btnVaciarOk').onclick = () => { modalVaciar.hide(); quitar({ vaciar: true }); };

$('btnConfirmarPagar').onclick = () => { if (carrito.items.length && !confirmando) { mostrarError(''); mostrarVista('checkout'); } };
$('btnCancelar').onclick = () => { if (!confirmando) { mostrarError(''); mostrarVista('cart'); } };
$('btnConfirmarPedido').onclick = confirmarPedido;
$('navPedidos').onclick = ir('orders', cargarPedidos);
$('navCarrito').onclick = ir('cart', cargarCarrito);

cargarCarrito();
</script>
</body>
</html>
