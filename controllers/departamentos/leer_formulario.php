<?php
// Se incluye desde guardar.php y actualizar.php.
// Lee y valida el formulario. Deja los datos en $datos y el mensaje en $error (vacio si todo esta bien).
$datos = [
    'nombre_numero' => trim($_POST['nombre_numero'] ?? ''),
    'edificio' => trim($_POST['edificio'] ?? ''),
    'direccion' => trim($_POST['direccion'] ?? ''),
    'piso' => trim($_POST['piso'] ?? ''),
    'habitaciones' => trim($_POST['habitaciones'] ?? ''),
    'banos' => trim($_POST['banos'] ?? ''),
    'descripcion' => trim($_POST['descripcion'] ?? ''),
    'precio_renta' => trim($_POST['precio_renta'] ?? ''),
    'deposito' => trim($_POST['deposito'] ?? ''),
    'contacto' => trim($_POST['contacto'] ?? ''),
];

$error = '';

if ($datos['nombre_numero'] === '' || mb_strlen($datos['nombre_numero']) > 50) {
    $error = 'El número del departamento es obligatorio (máximo 50 caracteres).';
} elseif ($datos['edificio'] === '' || mb_strlen($datos['edificio']) > 100) {
    $error = 'El edificio es obligatorio (máximo 100 caracteres).';
} elseif ($datos['direccion'] === '' || mb_strlen($datos['direccion']) > 255) {
    $error = 'La dirección es obligatoria (máximo 255 caracteres).';
} elseif ($datos['piso'] === '' || mb_strlen($datos['piso']) > 20) {
    $error = 'El piso es obligatorio (máximo 20 caracteres).';
} elseif (!ctype_digit($datos['habitaciones']) || (int) $datos['habitaciones'] > 255) {
    $error = 'Las habitaciones deben ser un número entre 0 y 255.';
} elseif (!is_numeric($datos['banos']) || $datos['banos'] < 0 || $datos['banos'] > 99.9) {
    $error = 'Los baños deben ser un número entre 0 y 99.9.';
} elseif (!is_numeric($datos['precio_renta']) || $datos['precio_renta'] <= 0 || $datos['precio_renta'] > 99999999.99) {
    $error = 'La renta debe ser un monto mayor a 0.';
} elseif (!is_numeric($datos['deposito']) || $datos['deposito'] < 0 || $datos['deposito'] > 99999999.99) {
    $error = 'El depósito debe ser un monto válido.';
} elseif ($datos['contacto'] === '' || mb_strlen($datos['contacto']) > 100) {
    $error = 'El contacto es obligatorio (máximo 100 caracteres).';
}

// Valores listos para enviar al procedimiento
$habitaciones = (int) $datos['habitaciones'];
$banos = number_format((float) $datos['banos'], 1, '.', '');
$precio_renta = number_format((float) $datos['precio_renta'], 2, '.', '');
$deposito = number_format((float) $datos['deposito'], 2, '.', '');
$descripcion = $datos['descripcion'] === '' ? null : $datos['descripcion'];
