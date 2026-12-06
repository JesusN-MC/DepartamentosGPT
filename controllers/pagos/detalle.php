<?php
// Se incluye desde la vista de revision de un pago.
// Antes de incluirlo la vista debe definir $pagina_si_no_existe.
// Deja el pago en $pago.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$idPago = (int) ($_GET['id_pago'] ?? 0);
$pago = null;
$mensaje_error = 'El pago no existe.';

if ($idPago > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $idUsuarioSesion = $_SESSION['id'];

        $sql_buscarPago = 'CALL buscar_pago(:id_sesion, :id_pago)';
        $stmt = $conn->prepare($sql_buscarPago);
        $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
        $stmt->bindParam(':id_pago', $idPago, PDO::PARAM_INT);
        $stmt->execute();

        $pago = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
    } catch (PDOException $excepcion) {
        $mensaje_error = mensaje_de_excepcion($excepcion);
    }
}

if (!$pago) {
    guardar_alerta('error', $mensaje_error);
    header('Location: ' . $pagina_si_no_existe);
    exit;
}
