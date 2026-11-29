// Elementos del formulario
const formPerfil = document.getElementById('formPerfil');
const nombre = document.getElementById('nombre_completo');
const correo = document.getElementById('correo');
const telefono = document.getElementById('telefono');
const contrasena = document.getElementById('contrasena_actual');
const mensajeError = document.getElementById('mensajeError');
const btnMostrarContrasena = document.getElementById('btnMostrarContrasena');
const iconoOjo = document.getElementById('iconoOjo');

// Guardar correo actual
const correoActual = correo.value.trim().toLowerCase();

// Mostrar u ocultar contraseña
function cambiarVisibilidad() {
    const mostrar = contrasena.type === 'password';

    contrasena.type = mostrar ? 'text' : 'password';
    iconoOjo.classList.toggle('bi-eye', mostrar);
    iconoOjo.classList.toggle('bi-eye-slash', !mostrar);

    btnMostrarContrasena.setAttribute('aria-label',
        mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
}

// Validar formulario
function validarFormulario(evento) {

    mensajeError.classList.add('d-none');

    nombre.value = nombre.value.trim();
    correo.value = correo.value.trim();
    telefono.value = telefono.value.trim();

    let error = '';
    let campo = null;

    // Validar nombre
    if (!nombre.value || nombre.value.length > 120) {
        error = 'Ingresa un nombre completo válido.';
        campo = nombre;

    // Validar correo
    } else if (!correo.validity.valid || correo.value.length > 120) {
        error = 'Ingresa un correo electrónico válido.';
        campo = correo;

    // Validar teléfono
    } else if (telefono.value && !/^\+?[0-9]{10,14}$/.test(telefono.value)) {
        error = 'Ingresa un número de teléfono válido, sin espacios.';
        campo = telefono;

    // Comprobar si cambió el correo
    } else if (correo.value.toLowerCase() !== correoActual &&
               !contrasena.value.trim()) {

        error = 'Ingresa tu contraseña actual para cambiar el correo.';
        campo = contrasena;
    }

    // Mostrar error
    if (error !== '') {
        evento.preventDefault();
        mensajeError.textContent = error;
        mensajeError.classList.remove('d-none');
        campo.focus();
    }
}

// Eventos
btnMostrarContrasena.addEventListener('click', cambiarVisibilidad);
formPerfil.addEventListener('submit', validarFormulario);