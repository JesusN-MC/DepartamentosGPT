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
if ($idUsuario <= 0 || ($accion !== 'activar' && $accion !== 'desactivar')) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_usuarios);
    exit;
}

$estado = ($accion === 'activar') ? 1 : 0;
$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_cambiarEstado = 'CALL cambiar_estado_usuario(:id_sesion, :id_usuario, :estado)';
    $stmt = $conn->prepare($sql_cambiarEstado);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $idUsuario, PDO::PARAM_INT);
    $stmt->bindParam(':estado', $estado, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->closeCursor();

    $mensaje = 'El usuario ' . $idUsuario . ($estado == 1 ? ' fue reactivado' : ' fue desactivado');

    $sql_InsertarLogEstado = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogEstado = $conn->prepare($sql_InsertarLogEstado);
    $stmt_InsertarLogEstado->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogEstado->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogEstado->execute();

    guardar_alerta('success', $estado == 1 ? 'Acceso reactivado.' : 'Acceso desactivado.');
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}

header('Location: ' . $pagina_usuarios);
exit;
