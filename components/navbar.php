<?php
// Componente navbar
// $pantalla: auth-l, auth-r, r-1 (cliente) o r-2 (arrendador y administrador)
// $raiz: ruta para llegar a la carpeta principal del proyecto desde la pagina

function boton_cerrar_sesion(string $raiz): string
{
    return '
    <button type="button" class="tooltip tooltip-left btn btn-ghost btn-square"
        data-tip="Cerrar sesión" aria-label="Cerrar sesión" title="Cerrar sesión"
        onclick="logout_modal.showModal()">
        <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
            aria-hidden="true">
            <path d="M10 17l5-5-5-5" />
            <path d="M15 12H3" />
            <path d="M12 3h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6" />
        </svg>
    </button>
    <dialog id="logout_modal" class="modal">
        <div class="modal-box">
            <h3 class="text-lg font-bold">Cerrar sesión</h3>
            <p class="py-4">¿Realmente quieres cerrar la sesión?</p>
            <div class="modal-action">
                <form method="dialog">
                    <button class="btn">Cancelar</button>
                </form>
                <form action="' . $raiz . 'controllers/auth/cerrar_sesion.php" method="post">
                    <button type="submit" class="btn btn-primary">Sí, cerrar sesión</button>
                </form>
            </div>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button aria-label="Cerrar"></button>
        </form>
    </dialog>
    ';
}

function enlace_navbar(string $raiz, string $archivo, string $texto, array $paginas): string
{
    $pagina_actual = basename($_SERVER['PHP_SELF'] ?? '');
    $clase_activa = in_array($pagina_actual, $paginas, true) ? 'is-active' : '';

    return '<a href="' . $raiz . 'pages/' . $archivo . '" class="app-nav-link ' . $clase_activa . '">' . $texto . '</a>';
}

function layout(string $pantalla, string $raiz = '../'): void
{
    $inicio = '
    <div class="app-navbar navbar bg-base-100 shadow-sm min-h-[72px]">
        <div class="navbar-start">
            <a class="btn btn-ghost text-xl" href="' . $raiz . 'index.php">DepartamentosGPT</a>
        </div>
    ';

    if ($pantalla === 'auth-r') {
        echo $inicio . '
            <div class="navbar-center hidden lg:flex"></div>
            <div class="navbar-end">
                <a class="btn btn-primary" href="' . $raiz . 'pages/login.php">Acceder</a>
            </div>
        </div>
        ';
    }

    if ($pantalla === 'auth-l') {
        echo $inicio . '
            <div class="navbar-center hidden lg:flex"></div>
            <div class="navbar-end">
                <a class="btn btn-primary" href="' . $raiz . 'pages/registro.php">Registrarse</a>
            </div>
        </div>
        ';
    }

    if ($pantalla === 'r-1') {
        echo $inicio . '
            <nav class="app-nav" aria-label="Navegación principal">
                ' . enlace_navbar($raiz, 'departamentos.php', 'Departamentos', ['departamentos.php', 'detalle_depa.php']) . '
                ' . enlace_navbar($raiz, 'contratos/mis_contratos.php', 'Contratos', ['mis_contratos.php', 'detalle_contrato.php', 'pago_renta.php']) . '
            </nav>
            <div class="navbar-end">' . boton_cerrar_sesion($raiz) . '</div>
        </div>
        ';
    }

    if ($pantalla === 'r-2') {
        $paginas_contratos = ['gestion_contratos.php', 'nuevo_contrato.php', 'editar_contrato.php', 'detalle_contrato_gestion.php', 'pago_renta_gestion.php', 'revision_pago.php', 'cancelar_contrato.php'];

        // El enlace de usuarios solo lo ve el administrador
        $enlace_usuarios = '';
        if (($_SESSION['rol'] ?? 0) == 3) {
            $enlace_usuarios = enlace_navbar($raiz, 'usuarios/gestion_usuarios.php', 'Usuarios', ['gestion_usuarios.php']);
        }

        echo $inicio . '
            <nav class="app-nav" aria-label="Navegación principal">
                ' . enlace_navbar($raiz, 'dashboard.php', 'Dashboard', ['dashboard.php']) . '
                ' . enlace_navbar($raiz, 'departamentos/gestion_departamentos.php', 'Departamentos', ['gestion_departamentos.php', 'nuevo_depa.php', 'detalle_depa_gestion.php']) . '
                ' . enlace_navbar($raiz, 'contratos/gestion_contratos.php', 'Contratos', $paginas_contratos) . '
                ' . $enlace_usuarios . '
            </nav>
            <div class="navbar-end">' . boton_cerrar_sesion($raiz) . '</div>
        </div>
        ';
    }
}
