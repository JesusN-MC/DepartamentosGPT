<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el departamento en $departamento y sus imagenes en $imagenes
$pagina_si_no_existe = './gestion_departamentos.php';
require_once __DIR__ . '/../../controllers/departamentos/detalle.php';

// Carga los mantenimientos del departamento en $mantenimientos
require_once __DIR__ . '/../../controllers/mantenimientos/listar.php';

$icono_eliminar = '<path d="M3 6h18" /><path d="M8 6V4h8v2" /><path d="m19 6-1 14H6L5 6" /><path d="M10 11v5" /><path d="M14 11v5" />';

encabezado('Gestionar departamento', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <div class="page-heading">
            <div>
                <a href="./gestion_departamentos.php" class="link link-hover text-sm">← Gestión de departamentos</a>
                <h1 class="page-title mt-2">Gestionar <?= htmlspecialchars($departamento['edificio']) ?> · <?= htmlspecialchars($departamento['nombre_numero']) ?></h1>
                <p class="page-description"><?= htmlspecialchars($departamento['direccion']) ?></p>
            </div>
            <span class="badge badge-soft badge-info"><?= htmlspecialchars($departamento['estado']) ?></span>
        </div>

        <section class="surface-card section-card">
            <div class="section-heading">
                <div>
                    <h2 class="section-title">Datos del departamento</h2>
                    <p class="section-description">Información registrada para este inmueble.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="./editar_depa.php?id=<?= (int) $departamento['id'] ?>" class="btn btn-primary btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m16 4 4 4L8 20H4v-4L16 4Z" />
                            <path d="m14 6 4 4" />
                        </svg>
                        Editar datos
                    </a>
                    <div class="tooltip tooltip-left" data-tip="Eliminar departamento">
                        <button type="button" class="inline-flex size-10 items-center justify-center rounded-md text-error transition-transform hover:scale-110" aria-label="Eliminar departamento" data-eliminar-departamento>
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icono_eliminar ?></svg>
                        </button>
                    </div>
                </div>
            </div>
            <dl class="detail-grid">
                <div class="detail-item"><dt>Número o clave</dt><dd><?= htmlspecialchars($departamento['nombre_numero']) ?></dd></div>
                <div class="detail-item"><dt>Edificio</dt><dd><?= htmlspecialchars($departamento['edificio']) ?></dd></div>
                <div class="detail-item"><dt>Dirección</dt><dd><?= htmlspecialchars($departamento['direccion']) ?></dd></div>
                <div class="detail-item"><dt>Piso</dt><dd><?= htmlspecialchars($departamento['piso']) ?></dd></div>
                <div class="detail-item"><dt>Habitaciones</dt><dd><?= (int) $departamento['habitaciones'] ?></dd></div>
                <div class="detail-item"><dt>Baños</dt><dd><?= htmlspecialchars((string) $departamento['banos']) ?></dd></div>
                <div class="detail-item"><dt>Precio de renta</dt><dd>$<?= number_format((float) $departamento['precio_renta'], 2) ?></dd></div>
                <div class="detail-item"><dt>Depósito</dt><dd>$<?= number_format((float) $departamento['deposito'], 2) ?></dd></div>
                <div class="detail-item"><dt>Contacto</dt><dd><?= htmlspecialchars($departamento['contacto']) ?></dd></div>
                <div class="detail-item"><dt>Estado</dt><dd><?= htmlspecialchars($departamento['estado']) ?></dd></div>
                <div class="detail-item"><dt>Fecha de registro</dt><dd><?= date('d/m/Y', strtotime($departamento['fecha_registro'])) ?></dd></div>
                <div class="detail-item sm:col-span-2 lg:col-span-3"><dt>Descripción</dt><dd><?= htmlspecialchars($departamento['descripcion'] ?? 'Sin descripción') ?></dd></div>
            </dl>
        </section>

        <section class="surface-card section-card">
            <div class="section-heading">
                <div>
                    <h2 class="section-title">Imágenes del departamento</h2>
                    <p class="section-description">Imágenes registradas para este inmueble.</p>
                </div>
                <a href="./agregar_imagen_depa.php?id=<?= (int) $departamento['id'] ?>" class="btn btn-primary btn-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="18" height="18" x="3" y="3" rx="2" />
                        <circle cx="9" cy="9" r="2" />
                        <path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L9 18" />
                        <path d="M12 12v6M9 15h6" />
                    </svg>
                    Agregar imagen
                </a>
            </div>
            <div class="data-table-wrap">
                <table class="table table-zebra">
                    <thead><tr><th>ID</th><th>Vista previa</th><th>Fecha de registro</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$imagenes): ?>
                            <tr>
                                <td colspan="4" class="text-center text-base-content/60">Este departamento todavía no tiene imágenes.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($imagenes as $imagen): ?>
                            <tr>
                                <td><?= (int) $imagen['id'] ?></td>
                                <td>
                                    <img src="../../<?= htmlspecialchars($imagen['ruta']) ?>" alt="Imagen del departamento <?= htmlspecialchars($departamento['nombre_numero']) ?>" class="h-16 w-24 rounded-md border border-base-300 object-cover" loading="lazy">
                                </td>
                                <td><?= date('d/m/Y', strtotime($imagen['fecha_registro'])) ?></td>
                                <td class="text-right">
                                    <div class="tooltip tooltip-left" data-tip="Eliminar imagen">
                                        <button type="button" class="inline-flex size-10 items-center justify-center rounded-md text-error transition-transform hover:scale-110" aria-label="Eliminar imagen" data-eliminar-imagen data-id="<?= (int) $imagen['id'] ?>">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icono_eliminar ?></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="surface-card section-card">
            <div class="section-heading">
                <div>
                    <h2 class="section-title">Mantenimientos</h2>
                    <p class="section-description">Consulta los reportes y accede a sus formularios en pantallas independientes.</p>
                </div>
                <a href="../mantenimientos/nuevo_mantenimiento.php?id=<?= (int) $departamento['id'] ?>" class="btn btn-primary btn-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Registrar mantenimiento
                </a>
            </div>

            <div class="data-table-wrap">
                <table class="table table-zebra">
                    <thead>
                        <tr><th>Reporte</th><th>Fechas</th><th>Responsable y costo</th><th>Estado</th><th>Registro / usuario</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$mantenimientos): ?>
                            <tr>
                                <td colspan="6" class="text-center text-base-content/60">Este departamento todavía no tiene mantenimientos.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($mantenimientos as $mantenimiento): ?>
                            <tr>
                                <td>
                                    <div class="font-semibold"><?= htmlspecialchars($mantenimiento['titulo']) ?></div>
                                    <div class="text-sm text-base-content/60"><?= htmlspecialchars($mantenimiento['descripcion']) ?></div>
                                </td>
                                <td class="text-sm">
                                    Reporte: <?= date('d/m/Y H:i', strtotime($mantenimiento['fecha_reporte'])) ?><br>
                                    Inicio: <?= $mantenimiento['fecha_inicio'] ? date('d/m/Y H:i', strtotime($mantenimiento['fecha_inicio'])) : 'Sin programar' ?><br>
                                    Fin: <?= $mantenimiento['fecha_finalizacion'] ? date('d/m/Y H:i', strtotime($mantenimiento['fecha_finalizacion'])) : 'Pendiente' ?>
                                </td>
                                <td><?= htmlspecialchars($mantenimiento['responsable'] ?: 'Sin asignar') ?><br>$<?= number_format((float) $mantenimiento['costo'], 2) ?></td>
                                <td><span class="badge badge-soft badge-info"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $mantenimiento['estado']))) ?></span></td>
                                <td class="text-sm"><?= date('d/m/Y', strtotime($mantenimiento['fecha_registro'])) ?><br>Usuario ID <?= (int) $mantenimiento['id_usuario_registro'] ?></td>
                                <td>
                                    <div class="flex justify-end gap-2">
                                        <div class="tooltip tooltip-left" data-tip="Actualizar mantenimiento">
                                            <a href="../mantenimientos/actualizar_mantenimiento.php?id=<?= (int) $mantenimiento['id'] ?>" class="inline-flex size-10 items-center justify-center rounded-md text-base-content transition-transform hover:scale-110" aria-label="Actualizar mantenimiento">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="m16 4 4 4L8 20H4v-4L16 4Z" />
                                                    <path d="m14 6 4 4" />
                                                </svg>
                                            </a>
                                        </div>
                                        <div class="tooltip tooltip-left" data-tip="Eliminar mantenimiento">
                                            <button type="button" class="inline-flex size-10 items-center justify-center rounded-md text-error transition-transform hover:scale-110" aria-label="Eliminar mantenimiento" data-eliminar-mantenimiento data-id="<?= (int) $mantenimiento['id'] ?>">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icono_eliminar ?></svg>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Modal de confirmación para eliminar el departamento -->
    <dialog id="modal-eliminar-departamento" class="modal">
        <div class="modal-box">
            <h3 class="text-lg font-bold">Eliminar departamento</h3>
            <p class="py-4">
                ¿Seguro que quieres eliminar <strong><?= htmlspecialchars($departamento['edificio']) ?> · <?= htmlspecialchars($departamento['nombre_numero']) ?></strong>
                y todas sus imágenes? Esta acción no se puede deshacer.
            </p>
            <form action="../../controllers/departamentos/eliminar.php" method="post" class="modal-action">
                <input type="hidden" name="id" value="<?= (int) $departamento['id'] ?>">
                <button type="button" class="btn" onclick="this.closest('dialog').close()">Cancelar</button>
                <button type="submit" class="btn btn-error">Eliminar</button>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>cerrar</button></form>
    </dialog>

    <!-- Modal de confirmación para eliminar una imagen -->
    <dialog id="modal-eliminar-imagen" class="modal">
        <div class="modal-box">
            <h3 class="text-lg font-bold">Eliminar imagen</h3>
            <p class="py-4">¿Seguro que quieres eliminar esta imagen? Esta acción no se puede deshacer.</p>
            <form action="../../controllers/departamentos/eliminar_imagen.php" method="post" class="modal-action">
                <input type="hidden" name="id" id="eliminar-imagen-id">
                <input type="hidden" name="id_departamento" value="<?= (int) $departamento['id'] ?>">
                <button type="button" class="btn" onclick="this.closest('dialog').close()">Cancelar</button>
                <button type="submit" class="btn btn-error">Eliminar</button>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>cerrar</button></form>
    </dialog>

    <!-- Modal de confirmación para eliminar un mantenimiento -->
    <dialog id="modal-eliminar-mantenimiento" class="modal">
        <div class="modal-box">
            <h3 class="text-lg font-bold">Eliminar mantenimiento</h3>
            <p class="py-4">¿Seguro que quieres eliminar este mantenimiento? Esta acción no se puede deshacer.</p>
            <form action="../../controllers/mantenimientos/eliminar.php" method="post" class="modal-action">
                <input type="hidden" name="id" id="eliminar-mantenimiento-id">
                <input type="hidden" name="id_departamento" value="<?= (int) $departamento['id'] ?>">
                <button type="button" class="btn" onclick="this.closest('dialog').close()">Cancelar</button>
                <button type="submit" class="btn btn-error">Eliminar</button>
            </form>
        </div>
        <form method="dialog" class="modal-backdrop"><button>cerrar</button></form>
    </dialog>

    <script src="../../assets/js/detalle_departamento.js"></script>
</body>

</html>
