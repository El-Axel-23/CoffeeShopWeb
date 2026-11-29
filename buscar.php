<?php

require_once __DIR__ . '/Login/sesion.php';
require_once __DIR__ . '/config/conexion.php';

header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');

// Validar sesión si el usuario está autenticado
if (isset($_SESSION['id_usuario'])) {
    verificarSesion('Login/login.php');
}

// Obtener el texto de búsqueda
$q = trim((string) filter_input(INPUT_GET, 'q'));

// Obtener la categoría seleccionada
$cat = max(0, (int) filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT));

// Mostrar los productos encontrados
include __DIR__ . '/includes/catalogo.php';