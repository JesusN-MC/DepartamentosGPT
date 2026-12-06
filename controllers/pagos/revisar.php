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

$idPago = (int) ($_POST['id_pago'] ?? 0);
$estado = trim($_POST['estado'] ?? '');
$observaciones = trim($_POST['observaciones'] ?? '');

if ($idPago <= 0 || !in_array($estado, ['aprobado', 'rechazado'], true)) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_gestion);
    exit;
}

$pagina_formulario = '../../pages/pagos/revision_pago.php?id_pago=' . $idPago;

if ($estado === 'rechazado' && $observaciones === '') {
    guardar_alerta('error', 'Escribe qué debe corregir el inquilino para rechazar el pago.');
    header('Location: ' . $pagina_formulario);
    exit;
}

if (mb_strlen($observaciones) > 1000) {
    guardar_alerta('error', 'Las observaciones pueden tener máximo 1000 caracteres.');
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];
$observaciones_guardar = $observaciones === '' ? null : $observaciones;

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_revisarPago = 'CALL revisar_pago(:id_sesion, :id_pago, :estado, :observaciones)';
    $stmt = $conn->prepare($sql_revisarPago);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_pago', $idPago, PDO::PARAM_INT);
    $stmt->bindParam(':estado', $estado, PDO::PARAM_STR);
    $stmt->bindParam(':observaciones', $observaciones_guardar, PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Registrar la accion en el log
    $mensaje = 'Se ' . ($estado === 'aprobado' ? 'aprobo' : 'rechazo') . ' el pago ' . $idPago;

    $sql_InsertarLogPago = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogPago = $conn->prepare($sql_InsertarLogPago);
    $stmt_InsertarLogPago->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogPago->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogPago->execute();

    guardar_alerta('success', $estado === 'aprobado' ? 'Pago aprobado. La renta quedó completada.' : 'Pago rechazado.');
    header('Location: ../../pages/contratos/detalle_contrato_gestion.php?id=' . (int) $resultado['id_contrato']);
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
