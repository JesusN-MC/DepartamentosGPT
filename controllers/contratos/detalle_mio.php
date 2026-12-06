<?php
// Se incluye desde el detalle del contrato del cliente.
// Antes de incluirlo la vista debe definir $pagina_si_no_existe.
// Deja el contrato en $contrato, sus rentas en $rentas y los mantenimientos de su departamento en $mantenimientos.
// Un cliente solo encuentra sus propios contratos (lo validan los procedimientos).
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$idContrato = (int) ($_GET['id'] ?? 0);
$contrato = null;
$rentas = [];
$mantenimientos = [];
$mensaje_error = 'El contrato no existe.';

if ($idContrato > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $idUsuarioSesion = $_SESSION['id'];

        $sql_buscarMiContrato = 'CALL buscar_mi_contrato(:id_sesion, :id)';
        $stmt = $conn->prepare($sql_buscarMiContrato);
        $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
        $stmt->bindParam(':id', $idContrato, PDO::PARAM_INT);
        $stmt->execute();

        $contrato = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($contrato) {
            $sql_consultarMisRentas = 'CALL consultar_mis_rentas(:id_sesion, :id_contrato)';
            $stmt_rentas = $conn->prepare($sql_consultarMisRentas);
            $stmt_rentas->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
            $stmt_rentas->bindParam(':id_contrato', $idContrato, PDO::PARAM_INT);
            $stmt_rentas->execute();

            $rentas = $stmt_rentas->fetchAll(PDO::FETCH_ASSOC);
            $stmt_rentas->closeCursor();

            $sql_consultarMisMantenimientos = 'CALL consultar_mis_mantenimientos(:id_sesion, :id_contrato)';
            $stmt_mantenimientos = $conn->prepare($sql_consultarMisMantenimientos);
            $stmt_mantenimientos->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
            $stmt_mantenimientos->bindParam(':id_contrato', $idContrato, PDO::PARAM_INT);
            $stmt_mantenimientos->execute();

            $mantenimientos = $stmt_mantenimientos->fetchAll(PDO::FETCH_ASSOC);
            $stmt_mantenimientos->closeCursor();
        }
    } catch (PDOException $excepcion) {
        $mensaje_error = mensaje_de_excepcion($excepcion);
    }
}

if (!$contrato) {
    guardar_alerta('error', $mensaje_error);
    header('Location: ' . $pagina_si_no_existe);
    exit;
}
