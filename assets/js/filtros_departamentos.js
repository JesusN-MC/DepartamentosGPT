// Buscador y filtros de la lista publica de departamentos
document.addEventListener('DOMContentLoaded', () => {

    const buscador = document.getElementById('buscar-departamento');
    const filtroPrecio = document.getElementById('filtro-precio');
    const filtroHabitaciones = document.getElementById('filtro-habitaciones');
    const filtroBanos = document.getElementById('filtro-banos');
    const tarjetas = document.querySelectorAll('[data-departamento]');
    const mensajeSinResultados = document.getElementById('sin-resultados');

    // El valor del filtro de precio tiene el formato "minimo-maximo" (el maximo puede ir vacio)
    function coincidePrecio(precio) {
        if (filtroPrecio.value === '') {
            return true;
        }

        const [minimo, maximo] = filtroPrecio.value.split('-');

        return precio >= Number(minimo) && (maximo === '' || precio <= Number(maximo));
    }

    // El valor 3 significa "3 o mas"
    function coincideHabitaciones(habitaciones) {
        if (filtroHabitaciones.value === '') {
            return true;
        }

        if (filtroHabitaciones.value === '3') {
            return habitaciones >= 3;
        }

        return habitaciones === Number(filtroHabitaciones.value);
    }

    // 1 baño = menos de 2, 2 baños = de 2 a menos de 3, 3 = 3 o mas
    function coincideBanos(banos) {
        if (filtroBanos.value === '') {
            return true;
        }

        const seleccion = Number(filtroBanos.value);

        if (seleccion === 3) {
            return banos >= 3;
        }

        return banos >= seleccion && banos < seleccion + 1;
    }

    function filtrarDepartamentos() {
        const texto = buscador.value.trim().toLowerCase();
        let tarjetasVisibles = 0;

        tarjetas.forEach((tarjeta) => {
            const esVisible = tarjeta.dataset.texto.includes(texto)
                && coincidePrecio(Number(tarjeta.dataset.precio))
                && coincideHabitaciones(Number(tarjeta.dataset.habitaciones))
                && coincideBanos(Number(tarjeta.dataset.banos));

            tarjeta.classList.toggle('hidden', !esVisible);

            if (esVisible) {
                tarjetasVisibles++;
            }
        });

        mensajeSinResultados.classList.toggle('hidden', tarjetasVisibles > 0);
    }

    buscador.addEventListener('input', filtrarDepartamentos);
    filtroPrecio.addEventListener('change', filtrarDepartamentos);
    filtroHabitaciones.addEventListener('change', filtrarDepartamentos);
    filtroBanos.addEventListener('change', filtrarDepartamentos);
});
