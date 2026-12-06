<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida que sea arrendador o administrador.
exigir_rol(1, '../../');

$pagina_formulario = '../../pages/contratos/nuevo_contrato.php';
$pagina_gestion = '../../pages/contratos/gestion_contratos.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_formulario);
    exit;
}

require_once __DIR__ . '/leer_formulario.php';

// Archivo opcional del contrato (PDF, DOC o DOCX de maximo 2 MB)
$archivo = $_FILES['archivo_contrato'] ?? null;
$tipos_permitidos = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/CDFV2', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
];
$extension = '';

if ($error === '' && $archivo && $archivo['error'] !== UPLOAD_ERR_NO_FILE) {
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE || $archivo['size'] > 2 * 1024 * 1024) {
        $error = 'El archivo pesa más de 2 MB.';
    } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se pudo subir el archivo. Inténtalo de nuevo.';
    } elseif (!isset($tipos_permitidos[$extension]) || !in_array(mime_content_type($archivo['tmp_name']), $tipos_permitidos[$extension], true)) {
        $error = 'Solo se permiten archivos PDF, DOC o DOCX.';
    }
}

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

// Guardar el archivo con un nombre aleatorio
$ruta = null;

if ($extension !== '') {
    $carpeta = __DIR__ . '/../../assets/uploads/contratos/';

    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    $nombre_archivo = bin2hex(random_bytes(16)) . '.' . $extension;
    $ruta = 'assets/uploads/contratos/' . $nombre_archivo;

    if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre_archivo)) {
        guardar_alerta('error', 'No se pudo guardar el archivo en el servidor.');
        header('Location: ' . $pagina_formulario);
        exit;
    }
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_insertarContrato = 'CALL insertar_contrato(:id_sesion, :folio, :id_departamento, :id_inquilino, :fecha_inicio, :cantidad_meses, :fecha_salida, :renta_mensual, :dia_pago, :deposito, :fecha_firma, :estado, :observaciones, :ruta_archivo)';
    $stmt = $conn->prepare($sql_insertarContrato);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':folio', $datos['folio'], PDO::PARAM_STR);
    $stmt->bindParam(':id_departamento', $datos['id_departamento'], PDO::PARAM_INT);
    $stmt->bindParam(':id_inquilino', $datos['id_inquilino'], PDO::PARAM_INT);
    $stmt->bindParam(':fecha_inicio', $datos['fecha_inicio'], PDO::PARAM_STR);
    $stmt->bindParam(':cantidad_meses', $cantidad_meses, PDO::PARAM_INT);
    $stmt->bindParam(':fecha_salida', $fecha_salida, PDO::PARAM_STR);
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

    $mensaje = 'Se registro el contrato ' . $resultado['nuevo_id'];

    $sql_InsertarLogContrato = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogContrato = $conn->prepare($sql_InsertarLogContrato);
    $stmt_InsertarLogContrato->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogContrato->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogContrato->execute();

    guardar_alerta('success', 'Contrato registrado con sus rentas.');
    header('Location: ' . $pagina_gestion);
    exit;
} catch (PDOException $excepcion) {
    // Si la base de datos lo rechazo, se borra el archivo que ya se habia guardado
    if ($ruta !== null) {
        unlink($carpeta . $nombre_archivo);
    }

    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
