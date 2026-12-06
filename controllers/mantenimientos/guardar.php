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

$idDepartamento = (int) ($_POST['id_departamento'] ?? 0);

if ($idDepartamento <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ../../pages/departamentos/gestion_departamentos.php');
    exit;
}

$pagina_formulario = '../../pages/mantenimientos/nuevo_mantenimiento.php?id=' . $idDepartamento;
$pagina_detalle = '../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento;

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

    $sql_insertarMantenimiento = 'CALL insertar_mantenimiento(:id_sesion, :id_departamento, :titulo, :descripcion, :fecha_reporte, :fecha_inicio, :fecha_finalizacion, :responsable, :costo, :observaciones)';
    $stmt = $conn->prepare($sql_insertarMantenimiento);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_departamento', $idDepartamento, PDO::PARAM_INT);
    $stmt->bindParam(':titulo', $datos['titulo'], PDO::PARAM_STR);
    $stmt->bindParam(':descripcion', $datos['descripcion'], PDO::PARAM_STR);
    $stmt->bindParam(':fecha_reporte', $fecha_reporte, PDO::PARAM_STR);
    $stmt->bindParam(':fecha_inicio', $fecha_inicio, PDO::PARAM_STR);
    $stmt->bindParam(':fecha_finalizacion', $fecha_finalizacion, PDO::PARAM_STR);
    $stmt->bindParam(':responsable', $responsable, PDO::PARAM_STR);
    $stmt->bindParam(':costo', $costo, PDO::PARAM_STR);
    $stmt->bindParam(':observaciones', $observaciones, PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    $mensaje = 'Se registro el mantenimiento ' . $resultado['nuevo_id'] . ' del departamento ' . $idDepartamento;

    $sql_InsertarLogMantenimiento = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogMantenimiento = $conn->prepare($sql_InsertarLogMantenimiento);
    $stmt_InsertarLogMantenimiento->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogMantenimiento->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogMantenimiento->execute();

    guardar_alerta('success', 'Mantenimiento registrado.');
    header('Location: ' . $pagina_detalle);
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
