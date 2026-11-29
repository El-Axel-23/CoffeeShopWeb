// Elementos del formulario
const formLogin = document.getElementById("formLogin");
const correo = document.getElementById("correo");
const contrasena = document.getElementById("contrasena");
const errorCorreo = document.getElementById("errorCorreo");
const errorContrasena = document.getElementById("errorContrasena");
const mensajeError = document.getElementById("mensajeError");
const btnMostrarContrasena = document.getElementById("btnMostrarContrasena");
const iconoOjo = document.getElementById("iconoOjo");

// Eventos
formLogin.addEventListener("submit", validarFormulario);
btnMostrarContrasena.addEventListener("click", mostrarContrasena);

correo.addEventListener("input", function () {
    limpiarError(correo, errorCorreo);
});

contrasena.addEventListener("input", function () {
    limpiarError(contrasena, errorContrasena);
});

// Validar formulario
function validarFormulario(evento) {

    limpiarError(correo, errorCorreo);
    limpiarError(contrasena, errorContrasena);

    correo.value = correo.value.trim();

    if (!correo.value) {
        mostrarError(correo, errorCorreo, "Ingresa tu correo electrónico.");
    } else if (!correo.validity.valid) {
        mostrarError(correo, errorCorreo, "Ingresa un correo válido.");
    }

    if (!contrasena.value.trim()) {
        mostrarError(contrasena, errorContrasena, "Ingresa tu contraseña.");
    }

    const campoInvalido = formLogin.querySelector(".is-invalid");

    if (campoInvalido) {
        evento.preventDefault();
        campoInvalido.focus();
    }
}

// Mostrar error
function mostrarError(campo, elemento, mensaje) {
    campo.classList.add("is-invalid");
    campo.setAttribute("aria-invalid", "true");
    elemento.textContent = mensaje;
    elemento.classList.add("d-block");
}

// Limpiar error
function limpiarError(campo, elemento) {
    campo.classList.remove("is-invalid");
    campo.removeAttribute("aria-invalid");
    elemento.textContent = "";
    elemento.classList.remove("d-block");
    mensajeError.classList.add("d-none");
}

// Mostrar y ocultar contraseña
function mostrarContrasena() {

    const mostrar = contrasena.type === "password";

    contrasena.type = mostrar ? "text" : "password";

    iconoOjo.classList.toggle("bi-eye", mostrar);
    iconoOjo.classList.toggle("bi-eye-slash", !mostrar);

    btnMostrarContrasena.setAttribute(
        "aria-label",
        mostrar ? "Ocultar contraseña" : "Mostrar contraseña"
    );
}