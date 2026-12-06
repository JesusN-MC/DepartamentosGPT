<?php
// Componente CSRF (proteccion basica)
// Un token por sesion. head.php lo pone en la pagina, assets/js/csrf.js lo copia
// a cada formulario POST y exigir_rol() (components/rol.php) lo valida.

// Devuelve el token de la sesion (lo crea si todavia no existe)
function token_csrf(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

// Revisa que el POST traiga el mismo token que tiene la sesion
function csrf_valido(): bool
{
    $enviado = $_POST['csrf'] ?? '';

    return is_string($enviado)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $enviado);
}
