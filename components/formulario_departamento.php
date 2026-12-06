<?php
// Componente del formulario de departamento (pasos con carrusel)
// Lo usan nuevo_depa.php y editar_depa.php.
// $accion: controlador que recibe el formulario
// $url_cancelar: pagina a la que regresa el boton Cancelar
// $departamento: datos actuales (arreglo vacio para uno nuevo)
// $texto_boton: texto del boton del ultimo paso
function formulario_departamento(string $accion, string $url_cancelar, array $departamento, string $texto_boton): void
{
    // Valores seguros para imprimir dentro del HTML
    $campos = ['nombre_numero', 'edificio', 'direccion', 'piso', 'habitaciones', 'banos', 'descripcion', 'precio_renta', 'deposito', 'contacto'];
    $valor = [];

    foreach ($campos as $campo) {
        $valor[$campo] = htmlspecialchars((string) ($departamento[$campo] ?? ''));
    }

    // Cada paso tiene un titulo, una ayuda y el campo que se llena
    $pasos = [
        [
            'titulo' => '¿Cuál es el número del departamento?',
            'ayuda' => 'Puede ser un número o clave, por ejemplo 301 o 1A.',
            'campo' => '<label class="label" for="nombre_numero">Número del departamento</label>
                <input type="text" id="nombre_numero" name="nombre_numero" maxlength="50" class="input input-lg w-full" placeholder="301" value="' . $valor['nombre_numero'] . '" required>',
        ],
        [
            'titulo' => '¿En qué edificio está?',
            'ayuda' => 'Escribe el nombre o número del edificio.',
            'campo' => '<label class="label" for="edificio">Edificio</label>
                <input type="text" id="edificio" name="edificio" maxlength="100" class="input input-lg w-full" placeholder="Edificio 1" value="' . $valor['edificio'] . '" required>',
        ],
        [
            'titulo' => '¿Cuál es la dirección?',
            'ayuda' => 'Incluye calle, número, colonia y ciudad.',
            'campo' => '<label class="label" for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" maxlength="255" autocomplete="street-address" class="input input-lg w-full" placeholder="Av. Principal 123, Col. Centro, Escuinapa, Sinaloa" value="' . $valor['direccion'] . '" required>',
        ],
        [
            'titulo' => '¿En qué piso está?',
            'ayuda' => 'Puedes escribir un número o texto, por ejemplo 3 o PB.',
            'campo' => '<label class="label" for="piso">Piso</label>
                <input type="text" id="piso" name="piso" maxlength="20" class="input input-lg w-full" placeholder="3" value="' . $valor['piso'] . '" required>',
        ],
        [
            'titulo' => '¿Cuántas habitaciones tiene?',
            'ayuda' => 'Escribe solo el número de habitaciones.',
            'campo' => '<label class="label" for="habitaciones">Habitaciones</label>
                <input type="number" id="habitaciones" name="habitaciones" min="0" max="255" step="1" class="input input-lg w-full" placeholder="2" value="' . $valor['habitaciones'] . '" required>',
        ],
        [
            'titulo' => '¿Cuántos baños tiene?',
            'ayuda' => 'Usa .5 para medios baños, por ejemplo 1.5.',
            'campo' => '<label class="label" for="banos">Baños</label>
                <input type="number" id="banos" name="banos" min="0" max="99.9" step="0.5" class="input input-lg w-full" placeholder="1.5" value="' . $valor['banos'] . '" required>',
        ],
        [
            'titulo' => '¿Quieres agregar una descripción?',
            'ayuda' => 'Es opcional. Puedes dejarla vacía y continuar.',
            'campo' => '<label class="label" for="descripcion">Descripción (opcional)</label>
                <textarea id="descripcion" name="descripcion" rows="4" class="textarea textarea-lg w-full" placeholder="Una breve descripción del departamento">' . $valor['descripcion'] . '</textarea>',
        ],
        [
            'titulo' => '¿Cuánto cuesta la renta?',
            'ayuda' => 'Indica el precio mensual en pesos mexicanos.',
            'campo' => '<label class="label" for="precio_renta">Precio de renta</label>
                <label class="input input-lg w-full">
                    <span class="label">$</span>
                    <input type="number" id="precio_renta" name="precio_renta" min="0" step="0.01" placeholder="850.00" value="' . $valor['precio_renta'] . '" required>
                    <span class="label">MXN</span>
                </label>',
        ],
        [
            'titulo' => '¿Cuál es el depósito?',
            'ayuda' => 'Indica el depósito requerido en pesos mexicanos.',
            'campo' => '<label class="label" for="deposito">Depósito</label>
                <label class="input input-lg w-full">
                    <span class="label">$</span>
                    <input type="number" id="deposito" name="deposito" min="0" step="0.01" placeholder="500.00" value="' . $valor['deposito'] . '" required>
                    <span class="label">MXN</span>
                </label>',
        ],
        [
            'titulo' => '¿Cuál es el contacto?',
            'ayuda' => 'Agrega el teléfono o medio de contacto asociado al departamento.',
            'campo' => '<label class="label" for="contacto">Contacto</label>
                <input type="text" id="contacto" name="contacto" maxlength="100" class="input input-lg w-full" placeholder="Teléfono o medio de contacto" value="' . $valor['contacto'] . '" required>',
        ],
    ];

    $total_pasos = count($pasos);

    // El formulario de edicion muestra el numero de paso y un enlace para volver al detalle (como el diseno original)
    $es_edicion = isset($departamento['id']);

    echo '<form action="' . $accion . '" method="post" class="flex flex-1 flex-col">';

    // Al editar se envia el ID del departamento
    if (isset($departamento['id'])) {
        echo '<input type="hidden" name="id" value="' . (int) $departamento['id'] . '">';
    }

    echo '<div class="carousel carousel-horizontal carousel-start w-full overflow-x-hidden scroll-smooth">';

    foreach ($pasos as $indice => $paso) {
        $numero = $indice + 1;

        // Primer paso: Cancelar. Demas pasos: Regresar
        if ($numero === 1) {
            $boton_atras = '<a href="' . $url_cancelar . '" class="btn btn-secondary btn-lg w-full">Cancelar</a>';
        } else {
            $boton_atras = '<a href="#paso-' . ($numero - 1) . '" class="btn btn-secondary btn-lg w-full">Regresar</a>';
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
            $boton_adelante = '<a href="#paso-' . ($numero + 1) . '" class="btn btn-primary btn-lg w-full">Continuar</a>';
        }

        $enlace_detalle = '';
        $etiqueta_paso = '';

        if ($es_edicion) {
            $etiqueta_paso = '<span class="badge badge-ghost">Paso ' . $numero . ' de ' . $total_pasos . '</span>';

            if ($numero === 1) {
                $enlace_detalle = '<a href="' . $url_cancelar . '" class="link link-hover text-sm">← Detalle del departamento</a>';
            }
        }

        echo '
        <section id="paso-' . $numero . '" class="carousel-item w-full shrink-0">
            <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                    <div class="space-y-4">
                        ' . $enlace_detalle . $etiqueta_paso . '
                        <h1 class="text-4xl tracking-tight sm:text-6xl">' . $paso['titulo'] . '</h1>
                        <p class="max-w-xl text-base leading-7 text-base-content/60">' . $paso['ayuda'] . '</p>
                    </div>

                    <fieldset class="fieldset w-full max-w-xl gap-2">
                        ' . $paso['campo'] . '
                    </fieldset>

                    <div class="flex w-full max-w-xl flex-col gap-3">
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
