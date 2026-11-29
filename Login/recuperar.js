// Elementos del formulario
const formRecuperar = document.getElementById("formRecuperar");
const correo = document.getElementById("correo");
const errorCorreo = document.getElementById("errorCorreo");
const mensajeError = document.getElementById("mensajeError");
const mensajeExito = document.getElementById("mensajeExito");

// Eventos
formRecuperar.addEventListener("submit", validarFormulario);
correo.addEventListener("input", limpiarErrorCorreo);

// Validar formulario
function validarFormulario(evento) {

    limpiarErrorCorreo();
    correo.value = correo.value.trim();

    if (!correo.value) {
        mostrarError("Ingresa tu correo electrónico.");
    } else if (correo.value.length > 120 || !correo.validity.valid) {
        mostrarError("Ingresa un correo electrónico válido.");
    } else {
        return;
    }

    evento.preventDefault();
    correo.focus();
}

// Mostrar error
function mostrarError(mensaje) {
    correo.classList.add("is-invalid");
    correo.setAttribute("aria-invalid", "true");
    errorCorreo.textContent = mensaje;
    errorCorreo.classList.add("d-block");
}

// Limpiar errores
function limpiarErrorCorreo() {
    correo.classList.remove("is-invalid");
    correo.removeAttribute("aria-invalid");
    errorCorreo.textContent = "";
    errorCorreo.classList.remove("d-block");
    mensajeError.classList.add("d-none");
    mensajeExito.classList.add("d-none");
}