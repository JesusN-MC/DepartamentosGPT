// Formulario de contrato: valores por defecto y fecha de salida calculada.
// - Al elegir un departamento, la renta y el deposito se llenan con los del departamento
//   (si la persona no los ha modificado). Un boton permite volver al precio del departamento.
// - El dia de pago por defecto es el dia de la fecha de inicio.
// - La fecha de salida se calcula con la fecha de inicio y la duracion (igual que la base de datos).
document.addEventListener('DOMContentLoaded', () => {

    const formulario = document.querySelector('[data-formulario-contrato]');

    if (!formulario) {
        return;
    }

    const esEdicion = formulario.dataset.modo === 'editar';

    const campoDepartamento = document.getElementById('id_departamento');
    const selectorDepartamento = campoDepartamento.closest('[data-selector]');
    const fechaInicio = document.getElementById('fecha_inicio');
    const cantidadMeses = document.getElementById('cantidad_meses');
    const textoFechaSalida = document.getElementById('fecha-salida-calculada');
    const diaPago = document.getElementById('dia_pago');

    // Campos de monto y el dato del departamento que usan por defecto
    const montos = [
        { campo: document.getElementById('renta_mensual'), dato: 'renta' },
        { campo: document.getElementById('deposito'), dato: 'deposito' },
    ];

    // Un campo "editado" ya no se sobrescribe con los valores por defecto
    // Al editar un contrato, los valores guardados cuentan como editados
    function marcarEditado(campo) {
        campo.dataset.editado = campo.value === '' ? '' : '1';
    }

    montos.forEach(({ campo }) => {
        campo.dataset.editado = esEdicion ? '1' : '';
        campo.addEventListener('input', () => {
            marcarEditado(campo);
            actualizarMontos();
        });
    });

    diaPago.dataset.editado = esEdicion ? '1' : '';
    diaPago.addEventListener('input', () => marcarEditado(diaPago));

    // Opcion del departamento elegido (con sus precios en data-renta y data-deposito)
    function departamentoElegido() {
        return [...selectorDepartamento.querySelectorAll('[data-opcion]')]
            .find((opcion) => opcion.dataset.valor === campoDepartamento.value);
    }

    function formatoMoneda(numero) {
        return Number(numero).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Llena los montos con los del departamento y actualiza el texto de ayuda
    function actualizarMontos() {
        const departamento = departamentoElegido();

        montos.forEach(({ campo, dato }) => {
            const ayuda = formulario.querySelector('[data-ayuda-precio="' + campo.id + '"]');
            const textoAyuda = ayuda.querySelector('[data-texto-ayuda]');
            const botonUsar = ayuda.querySelector('[data-usar-precio]');

            if (!departamento) {
                textoAyuda.textContent = 'Selecciona un departamento para ver su precio.';
                botonUsar.classList.add('hidden');
                return;
            }

            const precio = departamento.dataset[dato];

            if (campo.dataset.editado !== '1') {
                campo.value = precio;
            }

            textoAyuda.textContent = 'Precio del departamento: $' + formatoMoneda(precio) + ' MXN';
            botonUsar.classList.toggle('hidden', campo.value !== '' && Number(campo.value) === Number(precio));
        });
    }

    montos.forEach(({ campo, dato }) => {
        const botonUsar = formulario.querySelector('[data-ayuda-precio="' + campo.id + '"] [data-usar-precio]');

        botonUsar.addEventListener('click', () => {
            const departamento = departamentoElegido();

            if (departamento) {
                campo.value = departamento.dataset[dato];
                campo.dataset.editado = '';
                actualizarMontos();
            }
        });
    });

    selectorDepartamento.addEventListener('selector:cambio', actualizarMontos);

    // Fecha de salida: inicio + meses - 1 dia (si el mes final es mas corto se usa su ultimo dia)
    function calcularFechaSalida(valorInicio, meses) {
        const [anio, mes, dia] = valorInicio.split('-').map(Number);
        const indiceMes = (mes - 1) + meses;
        const anioFinal = anio + Math.floor(indiceMes / 12);
        const mesFinal = indiceMes % 12;
        const diasDelMes = new Date(anioFinal, mesFinal + 1, 0).getDate();
        const fecha = new Date(anioFinal, mesFinal, Math.min(dia, diasDelMes));

        fecha.setDate(fecha.getDate() - 1);

        return fecha;
    }

    function actualizarFechas() {
        const meses = parseInt(cantidadMeses.value, 10);

        if (fechaInicio.value === '' || isNaN(meses) || meses < 1) {
            textoFechaSalida.textContent = '—';
        } else {
            textoFechaSalida.textContent = calcularFechaSalida(fechaInicio.value, meses)
                .toLocaleDateString('es-MX', { day: 'numeric', month: 'long', year: 'numeric' });
        }

        // El dia de pago por defecto es el dia de la fecha de inicio
        if (diaPago.dataset.editado !== '1' && fechaInicio.value !== '') {
            diaPago.value = parseInt(fechaInicio.value.split('-')[2], 10);
        }
    }

    fechaInicio.addEventListener('input', actualizarFechas);
    cantidadMeses.addEventListener('input', actualizarFechas);

    actualizarMontos();
    actualizarFechas();
});
