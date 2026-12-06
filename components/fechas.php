<?php
// Componente de fechas
// Convierte las fechas de la base de datos (AAAA-MM-DD) y los periodos (AAAA-MM) a texto en español.

function nombre_mes(int $mes): string
{
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];

    return $meses[$mes] ?? '';
}

// '2026-03' -> 'Marzo'
function nombre_periodo(string $periodo): string
{
    return nombre_mes((int) substr($periodo, 5, 2));
}

// '2026-03-01' -> '1 de marzo de 2026'
function fecha_larga(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin definir';
    }

    $marca = strtotime($fecha);

    return date('j', $marca) . ' de ' . mb_strtolower(nombre_mes((int) date('n', $marca))) . ' de ' . date('Y', $marca);
}

// '2026-03-01' -> '1 mar 2026'
function fecha_abreviada(?string $fecha): string
{
    if (!$fecha) {
        return 'Sin definir';
    }

    $marca = strtotime($fecha);

    return date('j', $marca) . ' ' . mb_strtolower(mb_substr(nombre_mes((int) date('n', $marca)), 0, 3)) . ' ' . date('Y', $marca);
}
