<?php
// Se incluye desde guardar.php y actualizar.php.
// Lee y valida el formulario. Deja los datos en $datos y el mensaje en $error (vacio si todo esta bien).
// Si $validar_estado es true tambien valida el estado.
$datos = [
    'titulo' => trim($_POST['titulo'] ?? ''),
    'descripcion' => trim($_POST['descripcion'] ?? ''),
    'fecha_reporte' => trim($_POST['fecha_reporte'] ?? ''),
    'fecha_inicio' => trim($_POST['fecha_inicio'] ?? ''),
    'fecha_finalizacion' => trim($_POST['fecha_finalizacion'] ?? ''),
    'estado' => trim($_POST['estado'] ?? ''),
    'responsable' => trim($_POST['responsable'] ?? ''),
    'costo' => trim($_POST['costo'] ?? ''),
    'observaciones' => trim($_POST['observaciones'] ?? ''),
];

// Convierte el valor de un input datetime-local (2026-11-10T09:00) al formato de la base de datos.
// Devuelve null si esta vacio y false si no es una fecha valida.
function leer_fecha(string $valor)
{
    if ($valor === '') {
        return null;
    }

    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $valor);

    return $fecha ? $fecha->format('Y-m-d H:i:s') : false;
}

$fecha_reporte = leer_fecha($datos['fecha_reporte']);
$fecha_inicio = leer_fecha($datos['fecha_inicio']);
$fecha_finalizacion = leer_fecha($datos['fecha_finalizacion']);
$estados_validos = ['pendiente', 'programado', 'en_proceso', 'finalizado', 'cancelado'];

$error = '';

if ($datos['titulo'] === '' || mb_strlen($datos['titulo']) > 150) {
    $error = 'El título es obligatorio (máximo 150 caracteres).';
} elseif ($datos['descripcion'] === '') {
    $error = 'La descripción es obligatoria.';
} elseif (!$fecha_reporte) {
    $error = 'La fecha del reporte no es válida.';
} elseif ($fecha_inicio === false) {
    $error = 'La fecha de inicio no es válida.';
} elseif ($fecha_finalizacion === false) {
    $error = 'La fecha de finalización no es válida.';
} elseif ($fecha_inicio && $fecha_finalizacion && $fecha_finalizacion < $fecha_inicio) {
    $error = 'La fecha de finalización no puede ser anterior a la de inicio.';
} elseif (mb_strlen($datos['responsable']) > 150) {
    $error = 'El responsable no puede tener más de 150 caracteres.';
} elseif ($datos['costo'] !== '' && (!is_numeric($datos['costo']) || $datos['costo'] < 0 || $datos['costo'] > 99999999.99)) {
    $error = 'El costo debe ser un monto válido.';
} elseif (!empty($validar_estado) && !in_array($datos['estado'], $estados_validos, true)) {
    $error = 'El estado no es válido.';
}

// Valores listos para enviar al procedimiento (los opcionales vacios se guardan como NULL)
$costo = $datos['costo'] === '' ? null : number_format((float) $datos['costo'], 2, '.', '');
$responsable = $datos['responsable'] === '' ? null : $datos['responsable'];
$observaciones = $datos['observaciones'] === '' ? null : $datos['observaciones'];
