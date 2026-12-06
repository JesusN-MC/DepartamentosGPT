<?php
// Entrega un comprobante de pago. Los comprobantes no son publicos:
// buscar_pago solo devuelve el pago a un arrendador, a un administrador
// o al inquilino dueño del contrato.
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

exigir_rol(1, '../../');

$idPago = (int) ($_GET['id_pago'] ?? 0);
$idUsuarioSesion = $_SESSION['id'];
$pago = null;

if ($idPago > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $sql_buscarPago = 'CALL buscar_pago(:id_sesion, :id_pago)';
        $stmt = $conn->prepare($sql_buscarPago);
        $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
        $stmt->bindParam(':id_pago', $idPago, PDO::PARAM_INT);
        $stmt->execute();

        $pago = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
    } catch (PDOException $excepcion) {
        error_log($excepcion->getMessage());
    }
}

$carpeta_comprobantes = realpath(__DIR__ . '/../../storage/pagos');
$archivo = ($pago && $pago['comprobante']) ? realpath(__DIR__ . '/../../' . $pago['comprobante']) : false;

// El archivo debe existir y estar dentro de storage/pagos
if (!$pago || !$carpeta_comprobantes || !$archivo || strpos($archivo, $carpeta_comprobantes . DIRECTORY_SEPARATOR) !== 0) {
    http_response_code(404);
    exit('El comprobante no está disponible.');
}

header('Content-Type: ' . mime_content_type($archivo));
header('Content-Length: ' . filesize($archivo));
header('Content-Disposition: inline; filename="comprobante-' . $idPago . '.' . pathinfo($archivo, PATHINFO_EXTENSION) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($archivo);
