<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';

// Solo el administrador (rol 3) puede entrar a esta pagina
exigir_rol(3, '../../');

// Carga la lista de usuarios en $usuarios
require_once __DIR__ . '/../../controllers/usuarios/listar.php';

$idUsuarioSesion = (int) $_SESSION['id'];

// Iconos de las acciones
$iconos = [
    'ascender' => '<path d="M12 19V5" /><path d="m5 12 7-7 7 7" />',
    'descender' => '<path d="M12 5v14" /><path d="m19 12-7 7-7-7" />',
    'desactivar' => '<circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" />',
    'activar' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="10" cy="7" r="4" /><path d="m16 11 2 2 4-4" />',
    'eliminar' => '<path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="m19 6-1 14H6L5 6" /><path d="M10 11v5" /><path d="M14 11v5" />',
];

// Imprime el boton de una accion que se envia a un controlador
function boton_accion(string $controlador, int $idUsuario, string $accion, string $ayuda, string $clase_color, string $icono): void
{
    echo '
    <div class="tooltip tooltip-left" data-tip="' . htmlspecialchars($ayuda) . '">
        <form action="../../controllers/usuarios/' . $controlador . '.php" method="post">
            <input type="hidden" name="id" value="' . $idUsuario . '">
            <input type="hidden" name="accion" value="' . $accion . '">
            <button type="submit" class="inline-flex size-10 items-center justify-center ' . $clase_color . ' transition-transform hover:scale-105" aria-label="' . htmlspecialchars($ayuda) . '">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icono . '</svg>
            </button>
        </form>
    </div>
    ';
}

encabezado('Gestión de usuarios', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <section class="page-heading">
            <div>
                <h1 class="page-title">Gestión de usuarios</h1>
                <p class="page-description">Consulta las cuentas y administra su acceso.</p>
            </div>
        </section>

        <div class="surface-card filter-bar">
            <label class="input min-w-56 flex-1 items-center gap-2">
                <span class="sr-only">Buscar usuario</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input type="search" id="buscar-usuario" class="grow" placeholder="Nombre o correo">
            </label>
            <select id="filtro-rol" class="select w-44" aria-label="Filtrar por rol">
                <option value="">Todos los roles</option>
                <option value="1"><?= nombre_rol(1) ?></option>
                <option value="2"><?= nombre_rol(2) ?></option>
                <option value="3"><?= nombre_rol(3) ?></option>
            </select>
            <select id="filtro-estado" class="select w-44" aria-label="Filtrar por estado de cuenta">
                <option value="">Todos los estados</option>
                <option value="1">Activos</option>
                <option value="0">Desactivados</option>
            </select>
        </div>

        <div class="surface-card data-table-wrap">
            <table class="table table-zebra">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Registro</th>
                        <th>Acceso</th>
                        <th class="text-right">Administrar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr id="fila-vacia" class="<?= $usuarios ? 'hidden' : '' ?>">
                        <td colspan="5" class="text-center text-base-content/60">No se encontraron usuarios.</td>
                    </tr>

                    <?php foreach ($usuarios as $usuario): ?>
                        <?php
                        $idUsuario = (int) $usuario['id'];
                        $rolUsuario = (int) $usuario['rol'];
                        $estadoUsuario = (int) $usuario['estado'];
                        $nombreUsuario = $usuario['nombre'] ?? '';
                        $textoBusqueda = mb_strtolower($nombreUsuario . ' ' . $usuario['correo']);
                        ?>
                        <tr data-usuario
                            data-texto="<?= htmlspecialchars($textoBusqueda) ?>"
                            data-rol="<?= $rolUsuario ?>"
                            data-estado="<?= $estadoUsuario ?>">
                            <td>
                                <div class="font-semibold"><?= htmlspecialchars($nombreUsuario) ?></div>
                                <div class="text-sm text-base-content/60"><?= htmlspecialchars($usuario['correo']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-soft"><?= nombre_rol($rolUsuario) ?></span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($usuario['fecha_registro'])) ?></td>
                            <td>
                                <?php if ($estadoUsuario === 1): ?>
                                    <span class="badge badge-soft badge-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge badge-soft">Desactivado</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flex flex-wrap justify-end gap-2">
                                    <?php if ($idUsuario === $idUsuarioSesion): ?>
                                        <span class="text-sm text-base-content/50">Tu cuenta</span>
                                    <?php else: ?>
                                        <?php
                                        if ($rolUsuario < 3) {
                                            boton_accion('cambiar_rol', $idUsuario, 'ascender', 'Ascender a ' . nombre_rol($rolUsuario + 1), 'text-primary', $iconos['ascender']);
                                        }
                                        if ($rolUsuario > 1) {
                                            boton_accion('cambiar_rol', $idUsuario, 'descender', 'Descender a ' . nombre_rol($rolUsuario - 1), 'text-base-content', $iconos['descender']);
                                        }
                                        if ($estadoUsuario === 1) {
                                            boton_accion('cambiar_estado', $idUsuario, 'desactivar', 'Desactivar acceso', 'text-warning', $iconos['desactivar']);
                                        } else {
                                            boton_accion('cambiar_estado', $idUsuario, 'activar', 'Reactivar acceso', 'text-success', $iconos['activar']);
                                        }
                                        ?>
                                        <div class="tooltip tooltip-left" data-tip="Eliminar usuario">
                                            <button type="button"
                                                class="inline-flex size-10 items-center justify-center text-error transition-transform hover:scale-105"
                                                aria-label="Eliminar usuario"
                                                data-eliminar
                                                data-id="<?= $idUsuario ?>"
                                                data-nombre="<?= htmlspecialchars($nombreUsuario !== '' ? $nombreUsuario : $usuario['correo']) ?>">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iconos['eliminar'] ?></svg>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Modal de confirmación para eliminar -->
    <dialog id="modal-eliminar" class="modal">
        <div class="modal-box">
            <h3 class="text-lg font-bold">Eliminar usuario</h3>
            <p class="py-4">
                ¿Seguro que quieres eliminar a <strong id="eliminar-nombre"></strong>?
                Esta acción no se puede deshacer.
            </p>
            <form action="../../controllers/usuarios/eliminar.php" method="post" class="modal-action">
                <input type="hidden" name="id" id="eliminar-id">
                <button type="button" class="btn" onclick="this.closest('dialog').close()">Cancelar</button>
                <button type="submit" class="btn btn-error">Eliminar</button>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>cerrar</button></form>
    </dialog>

    <script src="../../assets/js/tabla_usuarios.js"></script>
</body>

</html>
