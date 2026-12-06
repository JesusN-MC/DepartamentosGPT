<?php
// Se incluye desde la vista de gestion y deja todos los departamentos en $departamentos
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$departamentos = [];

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
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
