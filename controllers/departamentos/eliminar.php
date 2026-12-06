<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea arrendador o administrador.
exigir_rol(1, '../../');

$pagina_gestion = '../../pages/departamentos/gestion_departamentos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_gestion);
    exit;
}

$idDepartamento = (int) ($_POST['id'] ?? 0);

if ($idDepartamento <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_gestion);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    // Antes de eliminar se consultan las imagenes para borrar sus archivos
    $sql_consultarImagenes = 'CALL consultar_imagenes_departamento(:id)';
    $stmt_imagenes = $conn->prepare($sql_consultarImagenes);
    $stmt_imagenes->bindParam(':id', $idDepartamento, PDO::PARAM_INT);
    $stmt_imagenes->execute();
    $imagenes = $stmt_imagenes->fetchAll(PDO::FETCH_ASSOC);
    $stmt_imagenes->closeCursor();

    $sql_eliminarDepartamento = 'CALL eliminar_departamento(:id_sesion, :id)';
    $stmt = $conn->prepare($sql_eliminarDepartamento);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id', $idDepartamento, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->closeCursor();

    foreach ($imagenes as $imagen) {
        $archivo = __DIR__ . '/../../' . $imagen['ruta'];

        if (is_file($archivo)) {
            unlink($archivo);
        }
    }

    $mensaje = 'Se elimino el departamento ' . $idDepartamento;

    $sql_InsertarLogDepartamento = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogDepartamento = $conn->prepare($sql_InsertarLogDepartamento);
    $stmt_InsertarLogDepartamento->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogDepartamento->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogDepartamento->execute();

    guardar_alerta('success', 'Departamento eliminado.');
    header('Location: ' . $pagina_gestion);
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento);
    exit;
}
