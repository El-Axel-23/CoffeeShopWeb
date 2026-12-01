<?php

// Validar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Content-Type: application/json; charset=UTF-8');
    header('Allow: POST');

    http_response_code(405);

    echo json_encode([
        'ok' => false,
        'error' => 'Método no permitido'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Reutilizar las operaciones del carrito
require_once __DIR__ . '/carrito.php';