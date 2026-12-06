<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea arrendador o administrador.
exigir_rol(1, '../../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../pages/departamentos/gestion_departamentos.php');
    exit;
}

$idMantenimiento = (int) ($_POST['id'] ?? 0);
$idDepartamento = (int) ($_POST['id_departamento'] ?? 0);

if ($idMantenimiento <= 0 || $idDepartamento <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ../../pages/departamentos/gestion_departamentos.php');
    exit;
}

$pagina_detalle = '../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento;
$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_eliminarMantenimiento = 'CALL eliminar_mantenimiento(:id_sesion, :id)';
    $stmt = $conn->prepare($sql_eliminarMantenimiento);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id', $idMantenimiento, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->closeCursor();

    $mensaje = 'Se elimino el mantenimiento ' . $idMantenimiento;

    $sql_InsertarLogMantenimiento = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogMantenimiento = $conn->prepare($sql_InsertarLogMantenimiento);
    $stmt_InsertarLogMantenimiento->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogMantenimiento->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogMantenimiento->execute();

    guardar_alerta('success', 'Mantenimiento eliminado.');
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}

header('Location: ' . $pagina_detalle);
exit;
