// Selector con buscador: un campo de texto que filtra una lista de opciones.
// El valor elegido se guarda en un input oculto (el que recibe el controlador).
// Cada vez que se elige una opcion avisa con el evento "selector:cambio".
document.addEventListener('DOMContentLoaded', () => {

    // Quita acentos y mayusculas para que "Cafe" encuentre "Café"
    function normalizar(texto) {
        return texto.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    document.querySelectorAll('[data-selector]').forEach((selector) => {
        const campoValor = selector.querySelector('input[type="hidden"]');
        const buscador = selector.querySelector('input[type="search"]');
        const lista = selector.querySelector('ul');
        const opciones = selector.querySelectorAll('[data-opcion]');
        const sinResultados = selector.querySelector('[data-sin-resultados]');

        // Sin una opcion elegida el formulario no se puede enviar
        function validarSeleccion() {
            buscador.setCustomValidity(campoValor.value === '' ? 'Selecciona una opción de la lista.' : '');
        }

        function abrirLista() {
            lista.classList.remove('hidden');
            buscador.setAttribute('aria-expanded', 'true');
        }

        function cerrarLista() {
            lista.classList.add('hidden');
            buscador.setAttribute('aria-expanded', 'false');

            // Si no se eligio nada, se regresa al texto de la opcion elegida antes
            const elegida = [...opciones].find((opcion) => opcion.dataset.valor === campoValor.value);
            buscador.value = elegida ? elegida.dataset.texto : '';
        }

        // Muestra solo las opciones que contienen el texto buscado
        function filtrar() {
            const texto = normalizar(buscador.value.trim());
            let visibles = 0;

            opciones.forEach((opcion) => {
                const coincide = normalizar(opcion.dataset.busqueda).includes(texto);
                opcion.classList.toggle('hidden', !coincide);

                if (coincide) {
                    visibles++;
                }
            });

            sinResultados.classList.toggle('hidden', visibles > 0);
        }

        function elegir(opcion) {
            campoValor.value = opcion.dataset.valor;
            buscador.value = opcion.dataset.texto;
            validarSeleccion();
            lista.classList.add('hidden');
            buscador.setAttribute('aria-expanded', 'false');

            selector.dispatchEvent(new CustomEvent('selector:cambio', { bubbles: true, detail: { opcion } }));
        }

        function opcionesVisibles() {
            return [...opciones].filter((opcion) => !opcion.classList.contains('hidden'));
        }

        buscador.addEventListener('focus', () => {
            buscador.select();
            filtrar();
            abrirLista();
        });

        buscador.addEventListener('input', () => {
            // Al escribir se borra la opcion elegida hasta que se elija otra
            campoValor.value = '';
            validarSeleccion();
            filtrar();
            abrirLista();
        });

        buscador.addEventListener('keydown', (evento) => {
            const visibles = opcionesVisibles();

            if (evento.key === 'Enter') {
                // Enter no envia el formulario: elige la primera coincidencia
                evento.preventDefault();

                if (visibles.length > 0 && campoValor.value === '') {
                    elegir(visibles[0]);
                }
            } else if (evento.key === 'ArrowDown' && visibles.length > 0) {
                evento.preventDefault();
                abrirLista();
                visibles[0].querySelector('button').focus();
            } else if (evento.key === 'Escape') {
                cerrarLista();
            }
        });

        opciones.forEach((opcion) => {
            const boton = opcion.querySelector('button');

            boton.addEventListener('click', () => elegir(opcion));

            boton.addEventListener('keydown', (evento) => {
                const visibles = opcionesVisibles();
                const posicion = visibles.indexOf(opcion);

                if (evento.key === 'ArrowDown' && posicion < visibles.length - 1) {
                    evento.preventDefault();
                    visibles[posicion + 1].querySelector('button').focus();
                } else if (evento.key === 'ArrowUp') {
                    evento.preventDefault();

                    if (posicion > 0) {
                        visibles[posicion - 1].querySelector('button').focus();
                    } else {
                        buscador.focus();
                    }
                } else if (evento.key === 'Escape') {
                    buscador.focus();
                    cerrarLista();
                }
            });
        });

        // Se cierra al hacer clic o enfocar cualquier cosa fuera del selector
        document.addEventListener('click', (evento) => {
            if (!selector.contains(evento.target) && !lista.classList.contains('hidden')) {
                cerrarLista();
            }
        });

        selector.addEventListener('focusout', (evento) => {
            if (evento.relatedTarget && !selector.contains(evento.relatedTarget) && !lista.classList.contains('hidden')) {
                cerrarLista();
            }
        });

        validarSeleccion();
    });
});
