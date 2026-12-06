<?php
// Componente del formulario de contrato (pasos con carrusel)
// Lo usan nuevo_contrato.php y editar_contrato.php. Necesita selector_buscador.php.
// Scripts que debe cargar la pagina: selector_buscador.js y formulario_contrato.js
// $accion: controlador que recibe el formulario
// $url_cancelar: pagina a la que regresa el boton Cancelar
// $contrato: datos actuales (arreglo vacio para uno nuevo)
// $departamentos: lista de consultar_departamentos_contrato (incluye precio_renta y deposito)
// $inquilinos: lista de consultar_inquilinos
// $estados: estados que se pueden elegir, en formato ['borrador' => 'Borrador', ...]
// $folio: folio del contrato (el siguiente al crear; el actual al editar). No se puede modificar
// $texto_boton: texto del boton del ultimo paso
function formulario_contrato(string $accion, string $url_cancelar, array $contrato, array $departamentos, array $inquilinos, array $estados, string $folio, string $texto_boton): void
{
    require_once __DIR__ . '/selector_buscador.php';

    $es_edicion = isset($contrato['id']);

    // Valores iniciales (un contrato nuevo empieza hoy, a 12 meses y como borrador)
    $inicial = [
        'id_departamento' => (string) ($contrato['id_departamento'] ?? ''),
        'id_inquilino' => (string) ($contrato['id_inquilino'] ?? ''),
        'fecha_inicio' => $contrato['fecha_inicio'] ?? date('Y-m-d'),
        'cantidad_meses' => (string) ($contrato['cantidad_meses'] ?? '12'),
        'renta_mensual' => isset($contrato['renta_mensual']) ? number_format((float) $contrato['renta_mensual'], 2, '.', '') : '',
        'dia_pago' => (string) ($contrato['dia_pago'] ?? ''),
        'deposito' => isset($contrato['deposito']) ? number_format((float) $contrato['deposito'], 2, '.', '') : '',
        'fecha_firma' => $contrato['fecha_firma'] ?? '',
        'estado' => $contrato['estado'] ?? 'borrador',
        'observaciones' => $contrato['observaciones'] ?? '',
    ];

    $valor = [];

    foreach ($inicial as $campo => $dato) {
        $valor[$campo] = htmlspecialchars((string) $dato);
    }

    // Opciones de los selectores con buscador
    $opciones_departamentos = [];

    foreach ($departamentos as $departamento) {
        $opciones_departamentos[] = [
            'valor' => $departamento['id'],
            'texto' => $departamento['edificio'] . ' · ' . $departamento['nombre_numero'],
            'detalle' => $departamento['estado'] . ' · Renta $' . number_format((float) $departamento['precio_renta'], 2),
            'datos' => [
                'renta' => number_format((float) $departamento['precio_renta'], 2, '.', ''),
                'deposito' => number_format((float) $departamento['deposito'], 2, '.', ''),
            ],
        ];
    }

    $opciones_inquilinos = [];

    foreach ($inquilinos as $inquilino) {
        $opciones_inquilinos[] = [
            'valor' => $inquilino['id'],
            'texto' => $inquilino['nombre'] ?? $inquilino['correo'],
            'detalle' => $inquilino['nombre'] ? $inquilino['correo'] : '',
        ];
    }

    // Opciones del select de estado
    $opciones_estado = '';

    foreach ($estados as $clave => $etiqueta) {
        $opciones_estado .= '<option value="' . $clave . '"' . ($clave === $inicial['estado'] ? ' selected' : '') . '>' . htmlspecialchars($etiqueta) . '</option>';
    }

    // Documento actual (solo al editar)
    $documento_actual = '';

    if (!empty($contrato['ruta_archivo'])) {
        $documento_actual = '<p class="text-sm text-base-content/60">Documento actual: <a class="link" href="../../' . htmlspecialchars($contrato['ruta_archivo']) . '" target="_blank" rel="noopener">ver documento</a>. Si adjuntas uno nuevo, lo reemplaza.</p>';
    }

    // Ayuda de los montos: muestra el precio del departamento y deja volver a usarlo
    $ayuda_precio = function (string $campo): string {
        return '<div class="flex items-center justify-between gap-2" data-ayuda-precio="' . $campo . '">
                    <span class="text-sm text-base-content/60" data-texto-ayuda>Selecciona un departamento para ver su precio.</span>
                    <button type="button" class="btn btn-ghost btn-sm hidden" data-usar-precio>Usar este precio</button>
                </div>';
    };

    // Cada paso tiene un titulo, una ayuda y el campo que se llena
    $pasos = [
        [
            'titulo' => '¿Qué departamento se rentará?',
            'ayuda' => 'Busca por edificio o número. La renta y el depósito se llenan con los del departamento.',
            'extra' => '<span class="badge badge-outline">Folio ' . htmlspecialchars($folio) . '</span>',
            'campo' => selector_buscador('id_departamento', 'id_departamento', 'Departamento', $opciones_departamentos, $inicial['id_departamento'], 'Busca un departamento', 'No se encontraron departamentos.'),
        ],
        [
            'titulo' => '¿Quién será el inquilino?',
            'ayuda' => 'Busca por nombre o correo al cliente que firmará el contrato.',
            'campo' => selector_buscador('id_inquilino', 'id_inquilino', 'Inquilino', $opciones_inquilinos, $inicial['id_inquilino'], 'Busca un inquilino', 'No se encontraron inquilinos.'),
        ],
        [
            'titulo' => '¿Cuándo inicia el contrato?',
            'ayuda' => 'Indica la fecha de inicio acordada.',
            'campo' => '<label class="label" for="fecha_inicio">Fecha de inicio</label>
                <input id="fecha_inicio" class="input input-lg w-full" type="date" name="fecha_inicio" value="' . $valor['fecha_inicio'] . '" required>',
        ],
        [
            'titulo' => '¿Cuántos meses durará?',
            'ayuda' => 'Indica la duración total acordada. La fecha de salida se calcula sola.',
            'campo' => '<label class="label" for="cantidad_meses">Duración (meses)</label>
                <input id="cantidad_meses" class="input input-lg w-full" type="number" name="cantidad_meses" min="1" max="120" step="1" value="' . $valor['cantidad_meses'] . '" required>
                <p class="text-sm text-base-content/60">El contrato terminará el <span id="fecha-salida-calculada" class="font-medium text-base-content">—</span>.</p>',
        ],
        [
            'titulo' => '¿Cuál será la renta mensual?',
            'ayuda' => 'Por defecto es la renta del departamento. Cámbiala solo si se acordó otro monto.',
            'campo' => '<label class="label" for="renta_mensual">Renta mensual</label>
                <label class="input input-lg w-full">
                    <span class="label">$</span>
                    <input id="renta_mensual" type="number" name="renta_mensual" min="0" step="0.01" placeholder="Precio del departamento" value="' . $valor['renta_mensual'] . '">
                    <span class="label">MXN</span>
                </label>
                ' . $ayuda_precio('renta_mensual'),
        ],
        [
            'titulo' => '¿Qué día vence la renta?',
            'ayuda' => 'Por defecto es el día de la fecha de inicio. Elige el día del mes para realizar el pago.',
            'campo' => '<label class="label" for="dia_pago">Día de pago</label>
                <input id="dia_pago" class="input input-lg w-full" type="number" name="dia_pago" min="1" max="31" step="1" value="' . $valor['dia_pago'] . '" required>',
        ],
        [
            'titulo' => '¿Cuál será el depósito?',
            'ayuda' => 'Por defecto es el depósito del departamento. Cámbialo solo si se acordó otro monto.',
            'campo' => '<label class="label" for="deposito">Depósito</label>
                <label class="input input-lg w-full">
                    <span class="label">$</span>
                    <input id="deposito" type="number" name="deposito" min="0" step="0.01" placeholder="Depósito del departamento" value="' . $valor['deposito'] . '">
                    <span class="label">MXN</span>
                </label>
                ' . $ayuda_precio('deposito'),
        ],
        [
            'titulo' => '¿Cuándo se firmó el contrato?',
            'ayuda' => 'La fecha de firma es opcional.',
            'campo' => '<label class="label" for="fecha_firma">Fecha de firma (opcional)</label>
                <input id="fecha_firma" class="input input-lg w-full" type="date" name="fecha_firma" value="' . $valor['fecha_firma'] . '">',
        ],
        [
            'titulo' => '¿Cuál es el estado del contrato?',
            'ayuda' => $es_edicion ? 'Para cancelar el contrato usa la opción Cancelar contrato del detalle.' : 'Selecciona el estado inicial del registro.',
            'campo' => '<label class="label" for="estado">Estado</label>
                <select id="estado" class="select select-lg w-full" name="estado" required>' . $opciones_estado . '</select>',
        ],
        [
            'titulo' => '¿Qué documento deseas adjuntar?',
            'ayuda' => 'Adjunta el contrato firmado si ya está disponible. Este campo es opcional.',
            'campo' => '<label class="label" for="archivo_contrato">Documento del contrato (opcional)</label>
                <input id="archivo_contrato" class="file-input file-input-lg w-full" type="file" name="archivo_contrato" accept=".pdf,.doc,.docx">
                ' . $documento_actual,
        ],
        [
            'titulo' => '¿Deseas agregar observaciones?',
            'ayuda' => 'Este campo es opcional.',
            'campo' => '<label class="label" for="observaciones">Observaciones</label>
                <textarea id="observaciones" class="textarea textarea-lg w-full" name="observaciones" rows="4">' . $valor['observaciones'] . '</textarea>',
        ],
    ];

    $total_pasos = count($pasos);

    echo '<form action="' . $accion . '" method="post" enctype="multipart/form-data" class="flex flex-1 flex-col" data-formulario-contrato data-modo="' . ($es_edicion ? 'editar' : 'nuevo') . '">';

    // Al editar se envia el ID del contrato
    if ($es_edicion) {
        echo '<input type="hidden" name="id" value="' . (int) $contrato['id'] . '">';
    }

    echo '<div class="carousel carousel-horizontal carousel-start w-full overflow-x-hidden scroll-smooth">';

    foreach ($pasos as $indice => $paso) {
        $numero = $indice + 1;

        // Primer paso: Cancelar. Demas pasos: Regresar
        if ($numero === 1) {
            $boton_atras = '<a href="' . $url_cancelar . '" class="btn btn-secondary btn-lg w-full">Cancelar</a>';
        } else {
            $boton_atras = '<a href="#contrato-paso-' . ($numero - 1) . '" class="btn btn-secondary btn-lg w-full">Regresar</a>';
        }

        // Ultimo paso: guardar. Demas pasos: continuar
        if ($numero === $total_pasos) {
            $boton_adelante = '<button type="submit" class="btn btn-primary btn-lg w-full">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12l4 4L19 6" />
                    </svg>
                    ' . $texto_boton . '
                </button>';
        } else {
            $boton_adelante = '<a href="#contrato-paso-' . ($numero + 1) . '" class="btn btn-primary btn-lg w-full">Continuar</a>';
        }

        $enlace_detalle = '';

        if ($es_edicion && $numero === 1) {
            $enlace_detalle = '<a href="' . $url_cancelar . '" class="link link-hover block text-sm">← Detalle del contrato</a>';
        }

        echo '
        <section id="contrato-paso-' . $numero . '" class="carousel-item w-full shrink-0">
            <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                    <div class="space-y-4">
                        ' . $enlace_detalle . '
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge badge-ghost">Paso ' . $numero . ' de ' . $total_pasos . '</span>
                            ' . ($paso['extra'] ?? '') . '
                        </div>
                        <h1 class="text-4xl tracking-tight sm:text-6xl">' . $paso['titulo'] . '</h1>
                        <p class="text-base leading-7 text-base-content/60">' . $paso['ayuda'] . '</p>
                    </div>

                    <fieldset class="fieldset w-full gap-2">
                        ' . $paso['campo'] . '
                    </fieldset>

                    <div class="flex w-full flex-col gap-3">
                        <div class="aura aura-silver">' . $boton_adelante . '</div>
                        <div class="divider my-1 text-sm text-base-content/50">O</div>
                        ' . $boton_atras . '
                    </div>
                </div>
            </div>
        </section>
        ';
    }

    echo '</div></form>';
}
