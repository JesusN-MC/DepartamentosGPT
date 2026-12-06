<?php
// Componente de roles
// Roles: 1 = cliente, 2 = arrendador, 3 = administrador
// Esta validacion solo sirve para redirigir. La validacion real
// de cada accion la hace el procedimiento almacenado validar_rol.

require_once __DIR__ . '/../clases/Conexion.php';
require_once __DIR__ . '/alertas.php';
require_once __DIR__ . '/csrf.php';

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

// Consulta en la base si la cuenta sigue activa y actualiza el rol de la sesion.
// Devuelve false si la cuenta esta desactivada o ya no existe.
function actualizar_sesion_desde_base(): bool
{
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $idUsuario = $_SESSION['id'];

        $sql_consultarSesion = 'CALL consultar_sesion_usuario(:id_usuario)';
        $stmt = $conn->prepare($sql_consultarSesion);
        $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
    } catch (PDOException $excepcion) {
        // Si la base falla no se saca al usuario: los procedimientos igual validan el rol
        error_log($excepcion->getMessage());
        return true;
    }

    if (!$usuario || $usuario['estado'] == 0) {
        return false;
    }

    $_SESSION['rol'] = (int) $usuario['rol'];
    return true;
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

    // Cuenta desactivada: se cierra la sesion y se avisa en el login
    if (!actualizar_sesion_desde_base()) {
        unset($_SESSION['id'], $_SESSION['rol'], $_SESSION['nombre'], $_SESSION['correo']);
        guardar_alerta('error', 'Tu cuenta fue desactivada. Contacta al administrador.');
        header('Location: ' . $raiz . 'pages/login.php');
        exit;
    }

    // Todo POST debe traer el token CSRF de la sesion
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valido()) {
        guardar_alerta('error', 'La solicitud no es válida. Recarga la página e intenta de nuevo.');
        header('Location: ' . pagina_inicio((int) $_SESSION['rol'], $raiz));
        exit;
    }

    if ($_SESSION['rol'] < $rol_minimo) {
        header('Location: ' . pagina_inicio((int) $_SESSION['rol'], $raiz));
        exit;
    }
}
