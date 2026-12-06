<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea arrendador o administrador.
exigir_rol(1, '../../');

$pagina_gestion = '../../pages/contratos/gestion_contratos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_gestion);
    exit;
}

$idContrato = (int) ($_POST['id'] ?? 0);

if ($idContrato <= 0) {
    guardar_alerta('error', 'La solicitud no es válida.');
    header('Location: ' . $pagina_gestion);
    exit;
}

$pagina_formulario = '../../pages/contratos/editar_contrato.php?id=' . $idContrato;
$pagina_detalle = '../../pages/contratos/detalle_contrato_gestion.php?id=' . $idContrato;

// Al editar tambien se aceptan contratos vencidos o terminados (cancelar tiene su propia accion)
$estados_validos = ['borrador', 'pendiente_firma', 'vigente', 'vencido', 'terminado'];

require_once __DIR__ . '/leer_formulario.php';
require_once __DIR__ . '/subir_archivo.php';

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

    // Si no se subio un archivo nuevo $ruta es NULL y la base conserva el actual
    $sql_actualizarContrato = 'CALL actualizar_contrato(:id_sesion, :id, :id_departamento, :id_inquilino, :fecha_inicio, :cantidad_meses, :renta_mensual, :dia_pago, :deposito, :fecha_firma, :estado, :observaciones, :ruta_archivo)';
    $stmt = $conn->prepare($sql_actualizarContrato);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id', $idContrato, PDO::PARAM_INT);
    $stmt->bindParam(':id_departamento', $datos['id_departamento'], PDO::PARAM_INT);
    $stmt->bindParam(':id_inquilino', $datos['id_inquilino'], PDO::PARAM_INT);
    $stmt->bindParam(':fecha_inicio', $datos['fecha_inicio'], PDO::PARAM_STR);
    $stmt->bindParam(':cantidad_meses', $cantidad_meses, PDO::PARAM_INT);
    $stmt->bindParam(':renta_mensual', $renta_mensual, PDO::PARAM_STR);
    $stmt->bindParam(':dia_pago', $dia_pago, PDO::PARAM_INT);
    $stmt->bindParam(':deposito', $deposito, PDO::PARAM_STR);
    $stmt->bindParam(':fecha_firma', $fecha_firma, PDO::PARAM_STR);
    $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);
    $stmt->bindParam(':observaciones', $observaciones, PDO::PARAM_STR);
    $stmt->bindParam(':ruta_archivo', $ruta, PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Si el archivo se reemplazo, se borra el anterior
    if ($resultado['ruta_anterior']) {
        $archivo_anterior = __DIR__ . '/../../' . $resultado['ruta_anterior'];

        if (is_file($archivo_anterior)) {
            unlink($archivo_anterior);
        }
    }

    // Registrar la accion en el log
    $mensaje = 'Se actualizo el contrato ' . $idContrato;

    $sql_InsertarLogContrato = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogContrato = $conn->prepare($sql_InsertarLogContrato);
    $stmt_InsertarLogContrato->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogContrato->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogContrato->execute();

    guardar_alerta('success', 'Contrato actualizado.');
    header('Location: ' . $pagina_detalle);
    exit;
} catch (PDOException $excepcion) {
    // Si la base de datos lo rechazo, se borra el archivo nuevo que ya se habia guardado
    if ($ruta !== null) {
        unlink($carpeta . $nombre_archivo);
    }

    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
