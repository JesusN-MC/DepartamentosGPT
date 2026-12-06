<?php
// Componente de selector con buscador (reemplaza al select normal)
// Lo usa el formulario de contratos. Necesita assets/js/selector_buscador.js.
// $id: id del campo (el input oculto con el valor lleva este id)
// $nombre: name que recibe el controlador
// $etiqueta: texto del label
// $opciones: lista de ['valor' => ..., 'texto' => ..., 'detalle' => ..., 'datos' => ['renta' => ...]]
//            'detalle' es un texto secundario opcional y 'datos' se imprime como data-<clave> en la opcion
// $seleccionado: valor que aparece elegido (vacio si ninguno)
// $placeholder: texto del buscador cuando esta vacio
// $texto_vacio: mensaje cuando la busqueda no encuentra nada
function selector_buscador(string $id, string $nombre, string $etiqueta, array $opciones, string $seleccionado, string $placeholder, string $texto_vacio): string
{
    $texto_seleccionado = '';
    $lista = '';

    foreach ($opciones as $opcion) {
        $valor = (string) $opcion['valor'];
        $texto = (string) $opcion['texto'];
        $detalle = (string) ($opcion['detalle'] ?? '');

        if ($valor === $seleccionado) {
            $texto_seleccionado = $texto;
        }

        $datos = '';
        foreach (($opcion['datos'] ?? []) as $clave => $dato) {
            $datos .= ' data-' . $clave . '="' . htmlspecialchars((string) $dato) . '"';
        }

        $busqueda = htmlspecialchars(mb_strtolower($texto . ' ' . $detalle));

        $lista .= '
                <li data-opcion data-valor="' . htmlspecialchars($valor) . '" data-texto="' . htmlspecialchars($texto) . '" data-busqueda="' . $busqueda . '"' . $datos . '>
                    <button type="button" class="flex w-full flex-col items-start gap-0 text-left">
                        <span>' . htmlspecialchars($texto) . '</span>'
            . ($detalle !== '' ? '
                        <span class="text-xs text-base-content/60">' . htmlspecialchars($detalle) . '</span>' : '') . '
                    </button>
                </li>';
    }

    return '<label class="label" for="' . $id . '-buscar">' . htmlspecialchars($etiqueta) . '</label>
            <div class="relative w-full" data-selector>
                <input type="hidden" id="' . $id . '" name="' . $nombre . '" value="' . htmlspecialchars($seleccionado) . '">
                <input type="search" id="' . $id . '-buscar" class="input input-lg w-full" placeholder="' . htmlspecialchars($placeholder) . '" value="' . htmlspecialchars($texto_seleccionado) . '" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="' . $id . '-lista" required>
                <ul id="' . $id . '-lista" class="menu absolute z-20 mt-1 hidden max-h-64 w-full flex-nowrap overflow-y-auto rounded-box border border-base-300 bg-base-100 p-1 shadow-lg" role="listbox">' . $lista . '
                    <li data-sin-resultados class="hidden px-3 py-2 text-sm text-base-content/60">' . htmlspecialchars($texto_vacio) . '</li>
                </ul>
            </div>';
}
