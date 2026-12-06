<?php
// Se incluye desde guardar.php y actualizar.php, despues de leer_formulario.php.
// Valida y guarda el archivo opcional del contrato (PDF, DOC o DOCX de maximo 2 MB).
// Solo trabaja si $error esta vacio. Deja la ruta guardada en $ruta (NULL si no se subio archivo)
// y, para poder borrarlo si la base de datos rechaza el contrato, $carpeta y $nombre_archivo.
$archivo = $_FILES['archivo_contrato'] ?? null;
$tipos_permitidos = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/CDFV2', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
];
$extension = '';
$ruta = null;
$carpeta = __DIR__ . '/../../assets/uploads/contratos/';
$nombre_archivo = '';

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

// Guardar el archivo con un nombre aleatorio
if ($error === '' && $extension !== '') {
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    $nombre_archivo = bin2hex(random_bytes(16)) . '.' . $extension;

    if (move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre_archivo)) {
        $ruta = 'assets/uploads/contratos/' . $nombre_archivo;
    } else {
        $error = 'No se pudo guardar el archivo en el servidor.';
    }
}
