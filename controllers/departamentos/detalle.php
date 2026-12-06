<?php
// Se incluye desde las vistas de detalle y edicion.
// Antes de incluirlo la vista debe definir $pagina_si_no_existe.
// Deja el departamento en $departamento y sus imagenes en $imagenes.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$idDepartamento = (int) ($_GET['id'] ?? 0);
$departamento = null;
$imagenes = [];
$mensaje_error = 'El departamento no existe.';

if ($idDepartamento > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $sql_buscarDepartamento = 'CALL buscar_departamento(:id)';
        $stmt = $conn->prepare($sql_buscarDepartamento);
        $stmt->bindParam(':id', $idDepartamento, PDO::PARAM_INT);
        $stmt->execute();

        $departamento = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($departamento) {
            $sql_consultarImagenes = 'CALL consultar_imagenes_departamento(:id)';
            $stmt_imagenes = $conn->prepare($sql_consultarImagenes);
            $stmt_imagenes->bindParam(':id', $idDepartamento, PDO::PARAM_INT);
            $stmt_imagenes->execute();

            $imagenes = $stmt_imagenes->fetchAll(PDO::FETCH_ASSOC);
            $stmt_imagenes->closeCursor();
        }
    } catch (PDOException $excepcion) {
        $mensaje_error = mensaje_de_excepcion($excepcion);
    }
}

if (!$departamento) {
    guardar_alerta('error', $mensaje_error);
    header('Location: ' . $pagina_si_no_existe);
    exit;
}
