<?php
// Se incluye desde registrar.php y registrar_gestion.php.
// Antes de incluirlo hay que definir $metodos_validos (los metodos que acepta esa accion).
// Si solo hay un metodo, se usa ese y el formulario no necesita enviarlo.
// Lee y valida el formulario. Deja los datos en $datos y el mensaje en $error (vacio si todo esta bien).
$datos = [
    'id_renta' => (int) ($_POST['id_renta'] ?? 0),
    'fecha_pago' => trim($_POST['fecha_pago'] ?? ''),
    'monto' => trim($_POST['monto'] ?? ''),
    'metodo_pago' => trim($_POST['metodo_pago'] ?? ''),
    'referencia' => trim($_POST['referencia'] ?? ''),
];

if (count($metodos_validos) === 1) {
    $datos['metodo_pago'] = $metodos_validos[0];
}

// Devuelve true si el texto es una fecha valida con formato AAAA-MM-DD
if (!function_exists('es_fecha_valida')) {
    function es_fecha_valida(string $valor): bool
    {
        $fecha = DateTime::createFromFormat('Y-m-d', $valor);

        return $fecha && $fecha->format('Y-m-d') === $valor;
    }
}

$error = '';

if ($datos['id_renta'] <= 0) {
    $error = 'Selecciona la renta que vas a pagar.';
} elseif (!es_fecha_valida($datos['fecha_pago']) || $datos['fecha_pago'] > date('Y-m-d')) {
    $error = 'La fecha de pago no es válida ni puede ser futura.';
} elseif (!is_numeric($datos['monto']) || $datos['monto'] <= 0 || $datos['monto'] > 99999999.99) {
    $error = 'El monto no es válido.';
} elseif (!in_array($datos['metodo_pago'], $metodos_validos, true)) {
    $error = 'Selecciona un método de pago válido.';
} elseif (mb_strlen($datos['referencia']) > 100) {
    $error = 'La referencia puede tener máximo 100 caracteres.';
}
