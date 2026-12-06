// Buscador y filtro de estado de la tabla de gestion de departamentos
document.addEventListener('DOMContentLoaded', () => {

    const buscador = document.getElementById('buscar-departamento');
    const filtroEstado = document.getElementById('filtro-estado');
    const filas = document.querySelectorAll('[data-departamento]');
    const filaVacia = document.getElementById('fila-vacia');

    // Muestra solo las filas que cumplen con el texto y el estado
    function filtrarDepartamentos() {
        const texto = buscador.value.trim().toLowerCase();
        let filasVisibles = 0;

        filas.forEach((fila) => {
            const coincideTexto = fila.dataset.texto.includes(texto);
            const coincideEstado = filtroEstado.value === '' || fila.dataset.estado === filtroEstado.value;
            const esVisible = coincideTexto && coincideEstado;

            fila.classList.toggle('hidden', !esVisible);

            if (esVisible) {
                filasVisibles++;
            }
        });

        filaVacia.classList.toggle('hidden', filasVisibles > 0);
    }

    buscador.addEventListener('input', filtrarDepartamentos);
    filtroEstado.addEventListener('change', filtrarDepartamentos);
});
