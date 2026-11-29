// Elementos del formulario
const formRestablecer = document.getElementById('formRestablecer');
const contrasena = document.getElementById('contrasena');
const confirmar = document.getElementById('confirmar_contrasena');
const mensajeError = document.getElementById('mensajeError');

// Mostrar u ocultar contraseña
function cambiarVisibilidad(campo, icono, boton) {
    const mostrar = campo.type === 'password';

    campo.type = mostrar ? 'text' : 'password';
    icono.classList.toggle('bi-eye', mostrar);
    icono.classList.toggle('bi-eye-slash', !mostrar);

    boton.setAttribute('aria-label',
        mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
}

// Eventos de los botones
document.getElementById('btnContrasena').addEventListener('click', function () {
    cambiarVisibilidad(contrasena, document.getElementById('iconoContrasena'), this);
});

document.getElementById('btnConfirmar').addEventListener('click', function () {
    cambiarVisibilidad(confirmar, document.getElementById('iconoConfirmar'), this);
});

// Validar contraseña
function validarContrasena(valor) {
    return [...valor].length >= 8 &&
           new TextEncoder().encode(valor).length <= 72 &&
           /[A-Z]/.test(valor) &&
           /[a-z]/.test(valor) &&
           /[0-9]/.test(valor) &&
           /[^\p{L}\p{N}\s]/u.test(valor);
}

// Validar formulario
function validarFormulario(evento) {

    mensajeError.classList.add('d-none');

    let error = '';

    if (!contrasena.value || !confirmar.value) {
        error = 'Todos los campos son obligatorios.';

    } else if (!validarContrasena(contrasena.value)) {
        error = 'La contraseña no cumple con los requisitos de seguridad.';

    } else if (contrasena.value !== confirmar.value) {
        error = 'Las contraseñas no coinciden.';
    }

    if (error !== '') {
        evento.preventDefault();
        mensajeError.textContent = error;
        mensajeError.classList.remove('d-none');
    }
}

formRestablecer.addEventListener('submit', validarFormulario);