<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea administrador.
exigir_rol(1, '../../');

$pagina_usuarios = '../../pages/usuarios/gestion_usuarios.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_usuarios);
    exit;
}

$idUsuario = (int) ($_POST['id'] ?? 0);
$accion = $_POST['accion'] ?? '';

// Validaciones sencillas
if ($idUsuario <= 0 || ($accion !== 'ascender' && $accion !== 'descender')) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_usuarios);
    exit;
}

$cambio = ($accion === 'ascender') ? 1 : -1;
$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_cambiarRol = 'CALL cambiar_rol_usuario(:id_sesion, :id_usuario, :cambio)';
    $stmt = $conn->prepare($sql_cambiarRol);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
    $stmt->bindParam(':cambio', $cambio, PDO::PARAM_INT);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    $nombre_rol = nombre_rol((int) $resultado['rol_nuevo']);
    $mensaje = 'El usuario ' . $idUsuario . ' ahora tiene el rol ' . $nombre_rol;

    $sql_InsertarLogRol = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogRol = $conn->prepare($sql_InsertarLogRol);
    $stmt_InsertarLogRol->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogRol->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogRol->execute();

    guardar_alerta('success', 'Rol actualizado a ' . $nombre_rol . '.');
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}

header('Location: ' . $pagina_usuarios);
exit;
