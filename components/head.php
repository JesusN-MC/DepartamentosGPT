<?php
// Componente head
// $titulo: titulo de la pagina (sin el nombre del proyecto)
// $raiz: ruta para llegar a la carpeta principal del proyecto desde la pagina
// $con_google: true solo en las paginas que muestran el boton de Google
require_once __DIR__ . '/csrf.php';

function encabezado(string $titulo, string $raiz = '../', bool $con_google = false): void
{
    // La sesion debe iniciarse antes de imprimir HTML
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    echo '<!DOCTYPE html>
<html lang="es" data-theme="shadcn" class="scroll-pt-20">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>' . htmlspecialchars($titulo) . ' - DepartamentosGPT</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    ';

    if ($con_google) {
        echo '<!-- Servicio de Google OAuth -->
    <script src="https://accounts.google.com/gsi/client" async></script>
    ';
    }

    echo '<!-- DaisyUI 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="' . $raiz . 'assets/css/style.css?v=20261115-3">
    <!-- Token CSRF: lo copia a los formularios POST assets/js/csrf.js -->
    <meta name="csrf" content="' . token_csrf() . '">
    <script src="' . $raiz . 'assets/js/csrf.js" defer></script>
</head>
';
}
