<?php
// Se incluye desde registrar.php y registrar_gestion.php, despues de leer_formulario.php.
// Antes de incluirlo hay que definir $comprobante_obligatorio (true o false).
// Valida y guarda el comprobante (PDF, JPG o PNG de maximo 2 MB).
// Los comprobantes son datos sensibles: se guardan en storage/pagos/ (fuera de assets, con .htaccess
// que niega el acceso directo) y solo se entregan con controllers/pagos/ver_comprobante.php.
// Solo trabaja si $error esta vacio. Deja la ruta guardada en $ruta (NULL si no se subio archivo)
// y, para poder borrarlo si la base de datos rechaza el pago, $carpeta y $nombre_archivo.
$archivo = $_FILES['comprobante'] ?? null;
$extensiones_por_tipo = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];
$extension = '';
$ruta = null;
$carpeta = __DIR__ . '/../../storage/pagos/';
$nombre_archivo = '';

if ($error === '') {
    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        if ($comprobante_obligatorio) {
            $error = 'Adjunta el comprobante del pago.';
        }
    } elseif ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE || $archivo['size'] > 2 * 1024 * 1024) {
        $error = 'El comprobante pesa más de 2 MB.';
    } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se pudo subir el comprobante. Inténtalo de nuevo.';
    } else {
        $tipo = mime_content_type($archivo['tmp_name']);

        if (!isset($extensiones_por_tipo[$tipo])) {
            $error = 'El comprobante debe ser un PDF, JPG o PNG.';
        } else {
            $extension = $extensiones_por_tipo[$tipo];
        }
    }
}

// Guardar el archivo con un nombre aleatorio
if ($error === '' && $extension !== '') {
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }

    $nombre_archivo = bin2hex(random_bytes(16)) . '.' . $extension;

    if (move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre_archivo)) {
        $ruta = 'storage/pagos/' . $nombre_archivo;
    } else {
        $error = 'No se pudo guardar el comprobante en el servidor.';
    }
}
