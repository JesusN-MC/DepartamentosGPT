<?php
// Se incluye desde las vistas de detalle, edicion y cancelacion de un contrato.
// Antes de incluirlo la vista debe definir $pagina_si_no_existe.
// Si la vista necesita las rentas, debe definir tambien $cargar_rentas = true.
// Deja el contrato en $contrato y sus rentas en $rentas.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$idContrato = (int) ($_GET['id'] ?? 0);
$contrato = null;
$rentas = [];
$mensaje_error = 'El contrato no existe.';

if ($idContrato > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $idUsuarioSesion = $_SESSION['id'];

        $sql_buscarContrato = 'CALL buscar_contrato(:id_sesion, :id)';
        $stmt = $conn->prepare($sql_buscarContrato);
        $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
        $stmt->bindParam(':id', $idContrato, PDO::PARAM_INT);
        $stmt->execute();

        $contrato = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($contrato && !empty($cargar_rentas)) {
            $sql_consultarRentas = 'CALL consultar_rentas_contrato(:id_sesion, :id_contrato)';
            $stmt_rentas = $conn->prepare($sql_consultarRentas);
            $stmt_rentas->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
            $stmt_rentas->bindParam(':id_contrato', $idContrato, PDO::PARAM_INT);
            $stmt_rentas->execute();

            $rentas = $stmt_rentas->fetchAll(PDO::FETCH_ASSOC);
            $stmt_rentas->closeCursor();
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
