<?php
// Se incluye desde guardar.php (y despues desde actualizar.php).
// Lee y valida el formulario. Deja los datos en $datos y el mensaje en $error (vacio si todo esta bien).
$datos = [
    'folio' => trim($_POST['folio'] ?? ''),
    'id_departamento' => (int) ($_POST['id_departamento'] ?? 0),
    'id_inquilino' => (int) ($_POST['id_inquilino'] ?? 0),
    'fecha_inicio' => trim($_POST['fecha_inicio'] ?? ''),
    'cantidad_meses' => trim($_POST['cantidad_meses'] ?? ''),
    'fecha_salida' => trim($_POST['fecha_salida'] ?? ''),
    'renta_mensual' => trim($_POST['renta_mensual'] ?? ''),
    'dia_pago' => trim($_POST['dia_pago'] ?? ''),
    'deposito' => trim($_POST['deposito'] ?? ''),
    'fecha_firma' => trim($_POST['fecha_firma'] ?? ''),
    'estado' => trim($_POST['estado'] ?? ''),
    'observaciones' => trim($_POST['observaciones'] ?? ''),
];

// Devuelve true si el texto es una fecha valida con formato AAAA-MM-DD
function es_fecha_valida(string $valor): bool
{
    $fecha = DateTime::createFromFormat('Y-m-d', $valor);

    return $fecha && $fecha->format('Y-m-d') === $valor;
}

$estados_validos = ['borrador', 'pendiente_firma', 'vigente', 'vencido', 'terminado', 'cancelado'];
$error = '';

if ($datos['folio'] === '' || mb_strlen($datos['folio']) > 30) {
    $error = 'El folio es obligatorio (máximo 30 caracteres).';
} elseif ($datos['id_departamento'] <= 0) {
    $error = 'Selecciona un departamento.';
} elseif ($datos['id_inquilino'] <= 0) {
    $error = 'Selecciona un inquilino.';
} elseif (!es_fecha_valida($datos['fecha_inicio'])) {
    $error = 'La fecha de inicio no es válida.';
} elseif (!ctype_digit($datos['cantidad_meses']) || (int) $datos['cantidad_meses'] < 1 || (int) $datos['cantidad_meses'] > 120) {
    $error = 'La duración debe ser de 1 a 120 meses.';
} elseif ($datos['fecha_salida'] !== '' && (!es_fecha_valida($datos['fecha_salida']) || $datos['fecha_salida'] < $datos['fecha_inicio'])) {
    $error = 'La fecha de salida no es válida o es anterior al inicio.';
} elseif (!is_numeric($datos['renta_mensual']) || $datos['renta_mensual'] <= 0 || $datos['renta_mensual'] > 99999999.99) {
    $error = 'La renta mensual debe ser un monto mayor a 0.';
} elseif (!ctype_digit($datos['dia_pago']) || (int) $datos['dia_pago'] < 1 || (int) $datos['dia_pago'] > 31) {
    $error = 'El día de pago debe estar entre 1 y 31.';
} elseif (!is_numeric($datos['deposito']) || $datos['deposito'] < 0 || $datos['deposito'] > 99999999.99) {
    $error = 'El depósito debe ser un monto válido.';
} elseif ($datos['fecha_firma'] !== '' && !es_fecha_valida($datos['fecha_firma'])) {
    $error = 'La fecha de firma no es válida.';
} elseif (!in_array($datos['estado'], $estados_validos, true)) {
    $error = 'El estado no es válido.';
}

// Valores listos para enviar al procedimiento (los opcionales vacios se guardan como NULL)
$cantidad_meses = (int) $datos['cantidad_meses'];
$dia_pago = (int) $datos['dia_pago'];
$renta_mensual = number_format((float) $datos['renta_mensual'], 2, '.', '');
$deposito = number_format((float) $datos['deposito'], 2, '.', '');
$fecha_salida = $datos['fecha_salida'] === '' ? null : $datos['fecha_salida'];
$fecha_firma = $datos['fecha_firma'] === '' ? null : $datos['fecha_firma'];
$observaciones = $datos['observaciones'] === '' ? null : $datos['observaciones'];
