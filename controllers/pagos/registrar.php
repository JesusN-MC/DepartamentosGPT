<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que la renta sea del usuario.
exigir_rol(1, '../../');

$pagina_contratos = '../../pages/contratos/mis_contratos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_contratos);
    exit;
}

$idRenta = (int) ($_POST['id_renta'] ?? 0);

if ($idRenta <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_contratos);
    exit;
}

$pagina_formulario = '../../pages/pagos/pago_renta.php?id_renta=' . $idRenta;

// El cliente solo puede pagar por transferencia, con referencia y comprobante
$metodos_validos = ['transferencia'];
$comprobante_obligatorio = true;

require_once __DIR__ . '/leer_formulario.php';

if ($error === '' && $datos['referencia'] === '') {
    $error = 'Escribe la referencia de la transferencia.';
}

require_once __DIR__ . '/subir_comprobante.php';

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];
$monto = number_format((float) $datos['monto'], 2, '.', '');

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_registrarPago = 'CALL registrar_pago(:id_sesion, :id_renta, :fecha_pago, :monto, :referencia, :comprobante)';
    $stmt = $conn->prepare($sql_registrarPago);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_renta', $datos['id_renta'], PDO::PARAM_INT);
    $stmt->bindParam(':fecha_pago', $datos['fecha_pago'], PDO::PARAM_STR);
    $stmt->bindParam(':monto', $monto, PDO::PARAM_STR);
    $stmt->bindParam(':referencia', $datos['referencia'], PDO::PARAM_STR);
    $stmt->bindParam(':comprobante', $ruta, PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Registrar la accion en el log
    $mensaje = 'Se registro el pago ' . $resultado['nuevo_id'] . ' de la renta ' . $datos['id_renta'];

    $sql_InsertarLogPago = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogPago = $conn->prepare($sql_InsertarLogPago);
    $stmt_InsertarLogPago->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogPago->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogPago->execute();

    guardar_alerta('success', 'Pago registrado. El arrendador lo revisará.');
    header('Location: ../../pages/contratos/detalle_contrato.php?id=' . (int) $resultado['id_contrato']);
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
