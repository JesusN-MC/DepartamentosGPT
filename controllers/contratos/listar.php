<?php
// Se incluye desde la vista de gestion y deja todos los contratos en $contratos
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$contratos = [];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $idUsuarioSesion = $_SESSION['id'];

    $sql_consultarContratos = 'CALL consultar_contratos(:id_sesion)';
    $stmt = $conn->prepare($sql_consultarContratos);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->execute();

    $contratos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
