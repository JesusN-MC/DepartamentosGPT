// Buscador, filtros y modal de eliminar de la tabla de usuarios
document.addEventListener('DOMContentLoaded', () => {

    const buscador = document.getElementById('buscar-usuario');
    const filtroRol = document.getElementById('filtro-rol');
    const filtroEstado = document.getElementById('filtro-estado');
    const filas = document.querySelectorAll('[data-usuario]');
    const filaVacia = document.getElementById('fila-vacia');

    // Muestra solo las filas que cumplen con el texto y los filtros
    function filtrarUsuarios() {
        const texto = buscador.value.trim().toLowerCase();
        let filasVisibles = 0;

        filas.forEach((fila) => {
            const coincideTexto = fila.dataset.texto.includes(texto);
            const coincideRol = filtroRol.value === '' || fila.dataset.rol === filtroRol.value;
            const coincideEstado = filtroEstado.value === '' || fila.dataset.estado === filtroEstado.value;
            const esVisible = coincideTexto && coincideRol && coincideEstado;

            fila.classList.toggle('hidden', !esVisible);

            if (esVisible) {
                filasVisibles++;
            }
        });

        filaVacia.classList.toggle('hidden', filasVisibles > 0);
    }

    buscador.addEventListener('input', filtrarUsuarios);
    filtroRol.addEventListener('change', filtrarUsuarios);
    filtroEstado.addEventListener('change', filtrarUsuarios);

    // Modal de confirmacion para eliminar
    const modalEliminar = document.getElementById('modal-eliminar');

    document.querySelectorAll('[data-eliminar]').forEach((boton) => {
        boton.addEventListener('click', () => {
            document.getElementById('eliminar-id').value = boton.dataset.id;
            document.getElementById('eliminar-nombre').textContent = boton.dataset.nombre;
            modalEliminar.showModal();
        });
    });
});
