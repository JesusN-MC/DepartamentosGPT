<?php
// Componente de roles
// Roles: 1 = cliente, 2 = arrendador, 3 = administrador
// Esta validacion solo sirve para redirigir. La validacion real
// de cada accion la hace el procedimiento almacenado validar_rol.

function nombre_rol(int $rol): string
{
    $nombres_rol = [
        1 => 'Cliente',
        2 => 'Arrendador',
        3 => 'Administrador',
    ];

    return $nombres_rol[$rol] ?? 'Desconocido';
}

// Pagina a la que debe ir cada rol despues de iniciar sesion
function pagina_inicio(int $rol, string $raiz = '../'): string
{
    if ($rol == 1) {
        return $raiz . 'pages/departamentos.php';
    }

    return $raiz . 'pages/dashboard.php';
}

// Debe llamarse antes de imprimir cualquier HTML
// $rol_minimo: 1 = cualquier usuario con sesion, 2 = arrendador o administrador, 3 = solo administrador
// $raiz: ruta para llegar a la carpeta principal del proyecto desde el archivo que la llama
function exigir_rol(int $rol_minimo, string $raiz = '../'): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['id'])) {
        header('Location: ' . $raiz . 'pages/login.php');
        exit;
    }

    if ($_SESSION['rol'] < $rol_minimo) {
        header('Location: ' . pagina_inicio((int) $_SESSION['rol'], $raiz));
        exit;
    }
}
