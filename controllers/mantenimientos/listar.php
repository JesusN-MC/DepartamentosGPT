<?php
// Se incluye desde el detalle de gestion del departamento.
// Antes de incluirlo debe existir $idDepartamento. Deja los mantenimientos en $mantenimientos.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$mantenimientos = [];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $idUsuarioSesion = $_SESSION['id'];

    $sql_consultarMantenimientos = 'CALL consultar_mantenimientos_departamento(:id_sesion, :id_departamento)';
    $stmt = $conn->prepare($sql_consultarMantenimientos);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_departamento', $idDepartamento, PDO::PARAM_INT);
    $stmt->execute();

    $mantenimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
