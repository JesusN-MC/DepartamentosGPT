<?php
// Se incluye desde la vista publica y deja los departamentos disponibles en $departamentos
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$departamentos = [];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_consultarDisponibles = 'CALL consultar_departamentos_disponibles()';
    $stmt = $conn->prepare($sql_consultarDisponibles);
    $stmt->execute();

    $departamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
