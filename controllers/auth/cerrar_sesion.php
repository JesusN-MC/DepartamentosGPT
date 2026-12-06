<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';

// Registrar el cierre de sesion solo si hay un usuario con sesion
if (isset($_SESSION['id'])) {
    $idUsuario = $_SESSION['id'];
    $mensaje = 'El usuario cerro sesion correctamente';

    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_CerrarSesion_InsertarLog = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_CerrarSesion_InsertarLog = $conn->prepare($sql_CerrarSesion_InsertarLog);
    $stmt_CerrarSesion_InsertarLog->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_CerrarSesion_InsertarLog->bindParam(':fk_usuario', $idUsuario, PDO::PARAM_INT);
    $stmt_CerrarSesion_InsertarLog->execute();
}

session_unset();
session_destroy();

header('Location: ../../pages/login.php');
exit;
