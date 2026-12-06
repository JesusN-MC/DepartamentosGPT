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

// Validaciones sencillas
if ($idUsuario <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_usuarios);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_eliminarUsuario = 'CALL eliminar_usuario(:id_sesion, :id_usuario)';
    $stmt = $conn->prepare($sql_eliminarUsuario);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->closeCursor();

    $mensaje = 'El usuario ' . $idUsuario . ' fue eliminado';

    $sql_InsertarLogEliminar = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogEliminar = $conn->prepare($sql_InsertarLogEliminar);
    $stmt_InsertarLogEliminar->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogEliminar->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogEliminar->execute();

    guardar_alerta('success', 'Usuario eliminado.');
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}

header('Location: ' . $pagina_usuarios);
exit;
