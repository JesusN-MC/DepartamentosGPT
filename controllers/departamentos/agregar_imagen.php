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

$pagina_formulario = '../../pages/departamentos/agregar_imagen_depa.php?id=' . $idDepartamento;
$pagina_detalle = '../../pages/departamentos/detalle_depa_gestion.php?id=' . $idDepartamento;

// Validaciones sencillas del archivo (maximo 2 MB, que es el limite normal de PHP)
$archivo = $_FILES['imagen'] ?? null;
$tipos_permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$error = '';

if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
    $error = 'Selecciona una imagen.';
} elseif ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE || $archivo['size'] > 2 * 1024 * 1024) {
    $error = 'La imagen pesa más de 2 MB.';
} elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
    $error = 'No se pudo subir la imagen. Inténtalo de nuevo.';
} else {
    $tipo = mime_content_type($archivo['tmp_name']);

    if (!isset($tipos_permitidos[$tipo])) {
        $error = 'Solo se permiten imágenes JPG, PNG o WEBP.';
    }
}

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

// Guardar el archivo con un nombre aleatorio
$carpeta = __DIR__ . '/../../assets/uploads/departamentos/';

if (!is_dir($carpeta)) {
    mkdir($carpeta, 0755, true);
}

$nombre_archivo = bin2hex(random_bytes(16)) . '.' . $tipos_permitidos[$tipo];
$ruta = 'assets/uploads/departamentos/' . $nombre_archivo;

if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre_archivo)) {
    guardar_alerta('error', 'No se pudo guardar la imagen en el servidor.');
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_insertarImagen = 'CALL insertar_imagen(:id_sesion, :id_departamento, :ruta)';
    $stmt = $conn->prepare($sql_insertarImagen);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':id_departamento', $idDepartamento, PDO::PARAM_INT);
    $stmt->bindParam(':ruta', $ruta, PDO::PARAM_STR);
    $stmt->execute();
    $stmt->closeCursor();

    $mensaje = 'Se agrego una imagen al departamento ' . $idDepartamento;

    $sql_InsertarLogImagen = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogImagen = $conn->prepare($sql_InsertarLogImagen);
    $stmt_InsertarLogImagen->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogImagen->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogImagen->execute();

    guardar_alerta('success', 'Imagen agregada.');
    header('Location: ' . $pagina_detalle);
    exit;
} catch (PDOException $excepcion) {
    // Si la base de datos la rechazo, se borra el archivo que ya se habia guardado
    unlink($carpeta . $nombre_archivo);

    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
