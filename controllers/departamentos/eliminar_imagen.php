<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea arrendador o administrador.
exigir_rol(1, '../../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../pages/departamentos/gestion_departamentos.php');
    exit;
}

$idImagen = (int) ($_POST['id'] ?? 0);
$idDepartamento = (int) ($_POST['id_departamento'] ?? 0);

if ($idImagen <= 0 || $idDepartamento <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ../../pages/departamentos/gestion_departamentos.php');
    exit;
}

$pagina_detalle = '../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento;
$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_eliminarImagen = 'CALL eliminar_imagen(:id_sesion, :id_imagen)';
    $stmt = $conn->prepare($sql_eliminarImagen);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_imagen', $idImagen, PDO::PARAM_INT);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Borrar el archivo de la carpeta de imagenes
    $archivo = __DIR__ . '/../../' . $resultado['ruta'];

    if (is_file($archivo)) {
        unlink($archivo);
    }

    $mensaje = 'Se elimino la imagen ' . $idImagen . ' del departamento ' . $idDepartamento;

    $sql_InsertarLogImagen = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogImagen = $conn->prepare($sql_InsertarLogImagen);
    $stmt_InsertarLogImagen->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogImagen->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogImagen->execute();

    guardar_alerta('success', 'Imagen eliminada.');
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}

header('Location: ' . $pagina_detalle);
exit;
