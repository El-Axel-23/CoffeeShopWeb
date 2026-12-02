<?php

// Construir URL para regresar al listado de productos conservando filtros y paginacion.
function urlAdmin($archivo = 'index.php', $q = '', $cat = 0, $pagina = 1, $extra = []) {
    $parametros = [
        'q' => (string) $q,
        'cat' => max(0, (int) $cat),
        'pagina' => max(1, (int) $pagina)
    ];

    foreach ($extra as $clave => $valor) {
        $parametros[$clave] = $valor;
    }

    return $archivo . '?' . http_build_query($parametros);
}
