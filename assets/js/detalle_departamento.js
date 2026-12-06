// Modales de confirmacion de la pagina de gestion de un departamento (departamento, imagenes y mantenimientos)
document.addEventListener('DOMContentLoaded', () => {

    const modalDepartamento = document.getElementById('modal-eliminar-departamento');
    const modalImagen = document.getElementById('modal-eliminar-imagen');
    const modalMantenimiento = document.getElementById('modal-eliminar-mantenimiento');

    document.querySelector('[data-eliminar-departamento]').addEventListener('click', () => {
        modalDepartamento.showModal();
    });

    document.querySelectorAll('[data-eliminar-imagen]').forEach((boton) => {
        boton.addEventListener('click', () => {
            document.getElementById('eliminar-imagen-id').value = boton.dataset.id;
            modalImagen.showModal();
        });
    });

    document.querySelectorAll('[data-eliminar-mantenimiento]').forEach((boton) => {
        boton.addEventListener('click', () => {
            document.getElementById('eliminar-mantenimiento-id').value = boton.dataset.id;
            modalMantenimiento.showModal();
        });
    });
});
