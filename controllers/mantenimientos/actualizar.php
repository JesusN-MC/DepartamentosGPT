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

$pagina_formulario = '../../pages/mantenimientos/actualizar_mantenimiento.php?id=' . $idMantenimiento;
$pagina_detalle = '../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento;

$validar_estado = true;
require_once __DIR__ . '/leer_formulario.php';

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_actualizarMantenimiento = 'CALL actualizar_mantenimiento(:id_sesion, :id, :titulo, :descripcion, :fecha_reporte, :fecha_inicio, :fecha_finalizacion, :estado, :responsable, :costo, :observaciones)';
    $stmt = $conn->prepare($sql_actualizarMantenimiento);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id', $idMantenimiento, PDO::PARAM_INT);
    $stmt->bindParam(':titulo', $datos['titulo'], PDO::PARAM_STR);
    $stmt->bindParam(':descripcion', $datos['descripcion'], PDO::PARAM_STR);
    $stmt->bindParam(':fecha_reporte', $fecha_reporte, PDO::PARAM_STR);
    $stmt->bindParam(':fecha_inicio', $fecha_inicio, PDO::PARAM_STR);
    $stmt->bindParam(':fecha_finalizacion', $fecha_finalizacion, PDO::PARAM_STR);
    $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
    $stmt->bindParam(':responsable', $responsable, PDO::PARAM_STR);
    $stmt->bindParam(':costo', $costo, PDO::PARAM_STR);
    $stmt->bindParam(':observaciones', $observaciones, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();

    $mensaje = 'Se actualizo el mantenimiento ' . $idMantenimiento;

    $sql_InsertarLogMantenimiento = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogMantenimiento = $conn->prepare($sql_InsertarLogMantenimiento);
    $stmt_InsertarLogMantenimiento->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogMantenimiento->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogMantenimiento->execute();

    guardar_alerta('success', 'Mantenimiento actualizado.');
    header('Location: ' . $pagina_detalle);
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
