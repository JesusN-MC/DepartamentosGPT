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

$idContrato = (int) ($_POST['id_contrato'] ?? 0);

if ($idContrato <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_gestion);
    exit;
}

$pagina_formulario = '../../pages/pagos/pago_renta_gestion.php?id=' . $idContrato . '&id_renta=' . (int) ($_POST['id_renta'] ?? 0);
$pagina_detalle = '../../pages/contratos/detalle_contrato_gestion.php?id=' . $idContrato;

// La gestion registra efectivo o transferencia. La transferencia lleva comprobante.
$metodos_validos = ['efectivo', 'transferencia'];

require_once __DIR__ . '/leer_formulario.php';

$comprobante_obligatorio = $datos['metodo_pago'] === 'transferencia';

require_once __DIR__ . '/subir_comprobante.php';

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];
$monto = number_format((float) $datos['monto'], 2, '.', '');
$referencia = $datos['referencia'] === '' ? null : $datos['referencia'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_registrarPagoGestion = 'CALL registrar_pago_gestion(:id_sesion, :id_renta, :fecha_pago, :monto, :metodo_pago, :referencia, :comprobante)';
    $stmt = $conn->prepare($sql_registrarPagoGestion);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_renta', $datos['id_renta'], PDO::PARAM_INT);
    $stmt->bindParam(':fecha_pago', $datos['fecha_pago'], PDO::PARAM_STR);
    $stmt->bindParam(':monto', $monto, PDO::PARAM_STR);
    $stmt->bindParam(':metodo_pago', $datos['metodo_pago'], PDO::PARAM_STR);
    $stmt->bindParam(':referencia', $referencia, PDO::PARAM_STR);
    $stmt->bindParam(':comprobante', $ruta, PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Registrar la accion en el log
    $mensaje = 'Se registro y aprobo el pago ' . $resultado['nuevo_id'] . ' de la renta ' . $datos['id_renta'];

    $sql_InsertarLogPago = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogPago = $conn->prepare($sql_InsertarLogPago);
    $stmt_InsertarLogPago->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogPago->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogPago->execute();

    guardar_alerta('success', 'Pago registrado y aprobado.');
    header('Location: ' . $pagina_detalle);
    exit;
} catch (PDOException $excepcion) {
    // Si la base rechazo el pago, se borra el comprobante que ya se habia guardado
    if ($nombre_archivo !== '' && is_file($carpeta . $nombre_archivo)) {
        unlink($carpeta . $nombre_archivo);
    }

    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
