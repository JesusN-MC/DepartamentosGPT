// Agrega el token CSRF a todos los formularios POST de la pagina.
// El token lo imprime components/head.php en <meta name="csrf">.
(function () {
    var meta = document.querySelector('meta[name="csrf"]');

    if (!meta) {
        return;
    }

    document.querySelectorAll('form[method="post" i]').forEach(function (formulario) {
        var campo = document.createElement('input');
        campo.type = 'hidden';
        campo.name = 'csrf';
        campo.value = meta.content;
        formulario.appendChild(campo);
    });
})();
