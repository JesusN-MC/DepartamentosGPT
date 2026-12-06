<?php
// Se incluye desde la vista de nuevo contrato.
// Deja los departamentos en $departamentos y los posibles inquilinos en $inquilinos.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$departamentos = [];
$inquilinos = [];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $idUsuarioSesion = $_SESSION['id'];

    $sql_consultarDepartamentos = 'CALL consultar_departamentos(:id_sesion)';
    $stmt = $conn->prepare($sql_consultarDepartamentos);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->execute();
    $departamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    $sql_consultarInquilinos = 'CALL consultar_inquilinos(:id_sesion)';
    $stmt_inquilinos = $conn->prepare($sql_consultarInquilinos);
    $stmt_inquilinos->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_inquilinos->execute();
    $inquilinos = $stmt_inquilinos->fetchAll(PDO::FETCH_ASSOC);
    $stmt_inquilinos->closeCursor();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
