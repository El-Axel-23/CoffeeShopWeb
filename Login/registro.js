// Elementos del formulario
const formRegistro = document.getElementById('formRegistro');
const nombre = document.getElementById('nombre_completo');
const correo = document.getElementById('correo');
const contrasena = document.getElementById('contrasena');
const confirmarContrasena = document.getElementById('confirmar_contrasena');
const terminos = document.getElementById('acepto_terminos');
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
document.getElementById('btnMostrarContrasena').addEventListener('click', function () {
    cambiarVisibilidad(contrasena, document.getElementById('iconoContrasena'), this);
});

document.getElementById('btnMostrarConfirmacion').addEventListener('click', function () {
    cambiarVisibilidad(confirmarContrasena, document.getElementById('iconoConfirmacion'), this);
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

    nombre.value = nombre.value.trim();
    correo.value = correo.value.trim();

    let error = '';

    if (!nombre.value || !correo.value || !contrasena.value || !confirmarContrasena.value) {
        error = 'Todos los campos son obligatorios.';

    } else if (nombre.value.length > 120) {
        error = 'El nombre supera la longitud permitida.';

    } else if (!correo.validity.valid || correo.value.length > 120) {
        error = 'Ingresa un correo electrónico válido.';

    } else if (!validarContrasena(contrasena.value)) {
        error = 'La contraseña debe tener mínimo 8 caracteres, una mayúscula, una minúscula, un número, un símbolo y máximo 72 bytes.';

    } else if (contrasena.value !== confirmarContrasena.value) {
        error = 'Las contraseñas no coinciden.';

    } else if (!terminos.checked) {
        error = 'Debes aceptar los términos y condiciones.';
    }

    if (error !== '') {
        evento.preventDefault();
        mensajeError.textContent = error;
        mensajeError.classList.remove('d-none');
        mensajeError.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

formRegistro.addEventListener('submit', validarFormulario);