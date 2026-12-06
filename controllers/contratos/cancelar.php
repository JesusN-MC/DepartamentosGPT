<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea arrendador o administrador.
exigir_rol(1, '../../');

$pagina_gestion = '../../pages/contratos/gestion_contratos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_gestion);
    exit;
}

$idContrato = (int) ($_POST['id'] ?? 0);
$motivo = trim($_POST['observaciones'] ?? '');

if ($idContrato <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_gestion);
    exit;
}

$pagina_formulario = '../../pages/contratos/cancelar_contrato.php?id=' . $idContrato;
$pagina_detalle = '../../pages/contratos/detalle_contrato_gestion.php?id=' . $idContrato;

if ($motivo === '' || mb_strlen($motivo) > 1000) {
    guardar_alerta('error', 'Escribe el motivo de la cancelación (máximo 1000 caracteres).');
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_cancelarContrato = 'CALL cancelar_contrato(:id_sesion, :id, :observaciones)';
    $stmt = $conn->prepare($sql_cancelarContrato);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id', $idContrato, PDO::PARAM_INT);
    $stmt->bindParam(':observaciones', $motivo, PDO::PARAM_STR);
    $stmt->execute();

    $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Registrar la accion en el log
    $mensaje = 'Se cancelo el contrato ' . $idContrato;

    $sql_InsertarLogContrato = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogContrato = $conn->prepare($sql_InsertarLogContrato);
    $stmt_InsertarLogContrato->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogContrato->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogContrato->execute();

    guardar_alerta('success', 'Contrato cancelado. Sus rentas y pagos se conservan.');
    header('Location: ' . $pagina_detalle);
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
