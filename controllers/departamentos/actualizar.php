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

$idDepartamento = (int) ($_POST['id'] ?? 0);

if ($idDepartamento <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ../../pages/departamentos/gestion_departamentos.php');
    exit;
}

$pagina_formulario = '../../pages/departamentos/editar_depa.php?id=' . $idDepartamento;

require_once __DIR__ . '/leer_formulario.php';

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_actualizarDepartamento = 'CALL actualizar_departamento(:id_sesion, :id, :nombre_numero, :edificio, :direccion, :piso, :habitaciones, :banos, :descripcion, :precio_renta, :deposito, :contacto)';
    $stmt = $conn->prepare($sql_actualizarDepartamento);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id', $idDepartamento, PDO::PARAM_INT);
    $stmt->bindParam(':nombre_numero', $datos['nombre_numero'], PDO::PARAM_STR);
    $stmt->bindParam(':edificio', $datos['edificio'], PDO::PARAM_STR);
    $stmt->bindParam(':direccion', $datos['direccion'], PDO::PARAM_STR);
    $stmt->bindParam(':piso', $datos['piso'], PDO::PARAM_STR);
    $stmt->bindParam(':habitaciones', $habitaciones, PDO::PARAM_INT);
    $stmt->bindParam(':banos', $banos, PDO::PARAM_STR);
    $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
    $stmt->bindParam(':precio_renta', $precio_renta, PDO::PARAM_STR);
    $stmt->bindParam(':deposito', $deposito, PDO::PARAM_STR);
    $stmt->bindParam(':contacto', $datos['contacto'], PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();

    $mensaje = 'Se actualizo el departamento ' . $idDepartamento;

    $sql_InsertarLogDepartamento = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogDepartamento = $conn->prepare($sql_InsertarLogDepartamento);
    $stmt_InsertarLogDepartamento->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogDepartamento->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogDepartamento->execute();

    guardar_alerta('success', 'Departamento actualizado.');
    header('Location: ../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento);
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
