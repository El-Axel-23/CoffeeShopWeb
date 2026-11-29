const listaFavoritos = document.getElementById('listaFavoritos');

// Confirmar antes de eliminar un favorito
function confirmarEliminar(evento) {

    if (evento.target.classList.contains('form-eliminar-favorito') &&
        !confirm('¿Deseas quitar este producto de tus favoritos?')) {

        evento.preventDefault();
    }
}

if (listaFavoritos) {
    listaFavoritos.addEventListener('submit', confirmarEliminar);
}