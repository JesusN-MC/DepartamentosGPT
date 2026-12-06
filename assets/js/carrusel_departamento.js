// Flechas del carrusel de imagenes: mueven una imagen completa
document.addEventListener('DOMContentLoaded', () => {

    const carrusel = document.getElementById('carrusel');
    const botonAnterior = document.getElementById('prev');
    const botonSiguiente = document.getElementById('next');

    // Si solo hay una imagen las flechas no existen
    if (!botonAnterior || !botonSiguiente) {
        return;
    }

    botonAnterior.addEventListener('click', () => {
        carrusel.scrollBy({ left: -carrusel.clientWidth, behavior: 'smooth' });
    });

    botonSiguiente.addEventListener('click', () => {
        carrusel.scrollBy({ left: carrusel.clientWidth, behavior: 'smooth' });
    });
});
