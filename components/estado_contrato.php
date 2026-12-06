<?php
// Componente de estados de contrato
// Estados: borrador, pendiente_firma, vigente, vencido, terminado, cancelado

function etiqueta_estado_contrato(string $estado): string
{
    $etiquetas = [
        'borrador' => 'Borrador',
        'pendiente_firma' => 'Pendiente de firma',
        'vigente' => 'Vigente',
        'vencido' => 'Vencido',
        'terminado' => 'Terminado',
        'cancelado' => 'Cancelado',
    ];

    return $etiquetas[$estado] ?? ucfirst(str_replace('_', ' ', $estado));
}

// Clases de DaisyUI para el badge del estado
function clase_estado_contrato(string $estado): string
{
    $clases = [
        'borrador' => 'badge-ghost',
        'pendiente_firma' => 'badge-warning',
        'vigente' => 'badge-success',
        'vencido' => 'badge-error',
        'terminado' => 'badge-info',
        'cancelado' => 'badge-error',
    ];

    return 'badge badge-soft ' . ($clases[$estado] ?? 'badge-ghost');
}
