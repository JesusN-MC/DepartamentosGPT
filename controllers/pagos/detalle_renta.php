<?php
// Se incluye desde la vista del pago del cliente.
// Antes de incluirlo la vista debe definir $pagina_si_no_existe.
// Deja la renta (con su contrato y su ultimo pago) en $renta.
// Un cliente solo encuentra rentas de sus propios contratos (lo valida el procedimiento).
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$idRenta = (int) ($_GET['id_renta'] ?? 0);
$renta = null;
$mensaje_error = 'La renta no existe.';

if ($idRenta > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $idUsuarioSesion = $_SESSION['id'];

        $sql_buscarRenta = 'CALL buscar_renta(:id_sesion, :id_renta)';
        $stmt = $conn->prepare($sql_buscarRenta);
        $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
        $stmt->bindParam(':id_renta', $idRenta, PDO::PARAM_INT);
        $stmt->execute();

        $renta = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
    } catch (PDOException $excepcion) {
        $mensaje_error = mensaje_de_excepcion($excepcion);
    }
}

if (!$renta) {
    guardar_alerta('error', $mensaje_error);
    header('Location: ' . $pagina_si_no_existe);
    exit;
}
