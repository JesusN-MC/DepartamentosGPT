<?php
// Se incluye desde la vista de actualizar mantenimiento.
// Antes de incluirlo la vista debe definir $pagina_si_no_existe.
// Deja el mantenimiento en $mantenimiento y su departamento en $departamento.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$idMantenimiento = (int) ($_GET['id'] ?? 0);
$mantenimiento = null;
$departamento = null;
$mensaje_error = 'El mantenimiento no existe.';

if ($idMantenimiento > 0) {
    try {
        //preparar la conexion
        $bd = new Conexion();
        $conn = $bd->conectar();

        $idUsuarioSesion = $_SESSION['id'];

        $sql_buscarMantenimiento = 'CALL buscar_mantenimiento(:id_sesion, :id)';
        $stmt = $conn->prepare($sql_buscarMantenimiento);
        $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
        $stmt->bindParam(':id', $idMantenimiento, PDO::PARAM_INT);
        $stmt->execute();

        $mantenimiento = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($mantenimiento) {
            $idDepartamentoMantenimiento = $mantenimiento['id_departamento'];

            $sql_buscarDepartamento = 'CALL buscar_departamento(:id)';
            $stmt_departamento = $conn->prepare($sql_buscarDepartamento);
            $stmt_departamento->bindParam(':id', $idDepartamentoMantenimiento, PDO::PARAM_INT);
            $stmt_departamento->execute();

            $departamento = $stmt_departamento->fetch(PDO::FETCH_ASSOC);
            $stmt_departamento->closeCursor();
        }
    } catch (PDOException $excepcion) {
        $mensaje_error = mensaje_de_excepcion($excepcion);
    }
}

if (!$mantenimiento || !$departamento) {
    guardar_alerta('error', $mensaje_error);
    header('Location: ' . $pagina_si_no_existe);
    exit;
}
