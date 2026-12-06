<?php
// Se incluye desde las vistas de nuevo y editar contrato.
// Deja los departamentos en $departamentos, los posibles inquilinos en $inquilinos
// y el folio que tendra el siguiente contrato en $siguiente_folio.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$departamentos = [];
$inquilinos = [];
$siguiente_folio = '';

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $idUsuarioSesion = $_SESSION['id'];

    $sql_consultarDepartamentos = 'CALL consultar_departamentos_contrato(:id_sesion)';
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

    $sql_consultarFolio = 'CALL consultar_siguiente_folio(:id_sesion)';
    $stmt_folio = $conn->prepare($sql_consultarFolio);
    $stmt_folio->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_folio->execute();
    $fila_folio = $stmt_folio->fetch(PDO::FETCH_ASSOC);
    $stmt_folio->closeCursor();

    $siguiente_folio = $fila_folio['folio'] ?? '';
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
