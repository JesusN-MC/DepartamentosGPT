<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/fechas.php';
require_once __DIR__ . '/../../components/estado_contrato.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el contrato en $contrato y sus rentas en $rentas
$pagina_si_no_existe = './gestion_contratos.php';
$cargar_rentas = true;
require_once __DIR__ . '/../../controllers/contratos/detalle.php';

// Carga los mantenimientos del departamento en $mantenimientos
$idDepartamento = (int) $contrato['id_departamento'];
require_once __DIR__ . '/../../controllers/mantenimientos/listar.php';

$inquilino = $contrato['nombre_inquilino'] ?? $contrato['correo_inquilino'];
$iniciales = '';

foreach (array_slice(preg_split('/\s+/', trim($inquilino)), 0, 2) as $palabra) {
    $iniciales .= mb_strtoupper(mb_substr($palabra, 0, 1));
}

// Los pagos solo se registran en contratos vigentes o vencidos
$permite_pagos = in_array($contrato['estado'], ['vigente', 'vencido'], true);
$permite_cambios = !in_array($contrato['estado'], ['cancelado', 'terminado'], true);

// Anio o anios que cubre el calendario de rentas
$anio_inicio = $rentas ? substr($rentas[0]['periodo'], 0, 4) : date('Y', strtotime($contrato['fecha_inicio']));
$anio_fin = $rentas ? substr($rentas[count($rentas) - 1]['periodo'], 0, 4) : $anio_inicio;

// Estados de mantenimiento (clases del badge)
$clases_mantenimiento = [
    'pendiente' => 'badge-warning',
    'programado' => 'badge-info',
    'en_proceso' => 'badge-info',
    'finalizado' => 'badge-success',
    'cancelado' => 'badge-error',
];

$icono_pago = '<svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2" /><path d="M2 10h20" /></svg>';

encabezado('Gestión del contrato ' . $contrato['folio'], '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <div class="mb-5">
            <a href="./gestion_contratos.php" class="btn btn-ghost btn-sm">← Gestión de contratos</a>
        </div>

        <header class="page-heading">
            <div>
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="badge badge-outline"><?= htmlspecialchars($contrato['folio']) ?></span>
                    <span class="<?= clase_estado_contrato($contrato['estado']) ?>"><?= htmlspecialchars(etiqueta_estado_contrato($contrato['estado'])) ?></span>
                </div>
                <h1 class="page-title">Contrato · Departamento <?= htmlspecialchars($contrato['nombre_numero']) ?></h1>
                <p class="page-description"><?= htmlspecialchars($contrato['edificio']) ?> · <?= htmlspecialchars($inquilino) ?> · <?= fecha_abreviada($contrato['fecha_inicio']) ?> — <?= fecha_abreviada($contrato['fecha_salida']) ?></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php if ($contrato['estado'] !== 'cancelado'): ?>
                    <a href="./editar_contrato.php?id=<?= (int) $contrato['id'] ?>" class="btn btn-outline">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m16 4 4 4L8 20H4v-4L16 4Z" />
                            <path d="m14 6 4 4" />
                        </svg>
                        Actualizar contrato
                    </a>
                <?php endif; ?>
                <a href="../mantenimientos/nuevo_mantenimiento.php?id=<?= (int) $contrato['id_departamento'] ?>" class="btn btn-outline">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Registrar mantenimiento
                </a>
                <?php if ($permite_cambios): ?>
                    <a href="./cancelar_contrato.php?id=<?= (int) $contrato['id'] ?>" class="btn btn-outline btn-error">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="m15 9-6 6M9 9l6 6" />
                        </svg>
                        Cancelar contrato
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <section class="stats stats-vertical mb-6 w-full border border-base-300 bg-base-100 shadow-sm sm:stats-horizontal" aria-label="Resumen del contrato">
            <div class="stat">
                <div class="stat-title">Renta mensual</div>
                <div class="stat-value text-2xl">$<?= number_format((float) $contrato['renta_mensual']) ?></div>
                <div class="stat-desc">MXN · vence el día <?= (int) $contrato['dia_pago'] ?></div>
            </div>
            <div class="stat">
                <div class="stat-title">Duración</div>
                <div class="stat-value text-2xl"><?= (int) $contrato['cantidad_meses'] ?> <?= (int) $contrato['cantidad_meses'] === 1 ? 'mes' : 'meses' ?></div>
                <div class="stat-desc"><?= fecha_abreviada($contrato['fecha_inicio']) ?> — <?= fecha_abreviada($contrato['fecha_salida']) ?></div>
            </div>
            <div class="stat">
                <div class="stat-title">Rentas pendientes</div>
                <div class="stat-value text-2xl"><?= (int) $contrato['rentas_pendientes'] ?></div>
                <div class="stat-desc"><?= (int) $contrato['rentas_total'] ?> periodos en total</div>
            </div>
            <div class="stat">
                <div class="stat-title">Depósito</div>
                <div class="stat-value text-2xl">$<?= number_format((float) $contrato['deposito']) ?></div>
                <div class="stat-desc">MXN</div>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(20rem,0.85fr)]">
            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-4 p-4 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="card-title text-lg">Calendario de rentas</h2>
                            <p class="mt-1 text-sm text-base-content/60">Cada periodo se cubre en un solo pago por el total de la renta.</p>
                        </div>
                        <span class="badge badge-ghost"><?= $anio_inicio === $anio_fin ? $anio_inicio : $anio_inicio . ' – ' . $anio_fin ?></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table table-zebra">
                            <thead>
                                <tr>
                                    <th>Periodo</th>
                                    <th>Importe</th>
                                    <th>Estado</th>
                                    <th class="text-right">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$rentas): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-base-content/60">Este contrato no tiene rentas.</td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($rentas as $renta): ?>
                                    <?php
                                    // Estado que se muestra: depende de la renta y de su ultimo pago
                                    $observacion = '';
                                    $enlace = '';

                                    if ($renta['estado'] === 'completado') {
                                        $badge = '<span class="badge badge-soft badge-success">Completada</span>';
                                    } elseif ($renta['estado_contrato'] === 'cancelado' && $renta['estado_pago'] !== 'pendiente') {
                                        $badge = '<span class="badge badge-soft badge-ghost">Cancelada</span>';
                                    } elseif ($renta['estado_pago'] === 'pendiente') {
                                        $badge = '<span class="badge badge-soft badge-info">Pago en revisión</span>';
                                        $enlace = '<a href="../pagos/revision_pago.php?id_pago=' . (int) $renta['id_pago'] . '" class="btn btn-ghost btn-sm whitespace-nowrap">Revisar pago</a>';
                                    } else {
                                        if ($renta['estado_pago'] === 'rechazado') {
                                            $badge = '<span class="badge badge-soft badge-error">Pago rechazado</span>';
                                            $observacion = $renta['observaciones_pago'];
                                        } elseif ($renta['estado'] === 'vencido') {
                                            $badge = '<span class="badge badge-soft badge-error">Vencida</span>';
                                        } else {
                                            $badge = '<span class="badge badge-soft badge-warning">Pendiente</span>';
                                        }

                                        $enlace = '<a href="../pagos/pago_renta_gestion.php?id=' . (int) $contrato['id'] . '&id_renta=' . (int) $renta['id'] . '" class="btn btn-ghost btn-sm whitespace-nowrap">' . $icono_pago . 'Registrar pago</a>';
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="font-medium"><?= nombre_periodo($renta['periodo']) ?></span><span class="ml-2 text-xs text-base-content/50">#<?= (int) $renta['numero_renta'] ?></span>
                                            <div class="text-xs text-base-content/50">Vence el <?= date('d/m/Y', strtotime($renta['fecha_limite'])) ?></div>
                                        </td>
                                        <td class="whitespace-nowrap">$<?= number_format((float) $renta['importe']) ?></td>
                                        <td>
                                            <?= $badge ?>
                                            <?php if ($observacion): ?>
                                                <div class="mt-1 max-w-56 text-xs text-base-content/60">Observación: <?= htmlspecialchars($observacion) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($enlace && ($permite_pagos || $renta['estado_pago'] === 'pendiente')): ?>
                                            <td class="text-right"><?= $enlace ?></td>
                                        <?php else: ?>
                                            <td class="text-right text-sm text-base-content/50">—</td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-4 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="card-title text-lg">Datos del contrato</h2>
                            <p class="text-sm text-base-content/60">Información del acuerdo</p>
                        </div>
                        <div class="avatar placeholder">
                            <div class="w-10 rounded-full bg-base-200 text-base-content"><span><?= htmlspecialchars($iniciales) ?></span></div>
                        </div>
                    </div>
                    <div class="divide-y divide-base-300">
                        <div class="flex justify-between gap-4 py-3">
                            <span class="text-sm text-base-content/60">Inquilino</span>
                            <span class="text-right text-sm font-medium"><?= htmlspecialchars($inquilino) ?></span>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <span class="text-sm text-base-content/60">Departamento</span>
                            <span class="text-right text-sm font-medium"><?= htmlspecialchars($contrato['edificio']) ?> · <?= htmlspecialchars($contrato['nombre_numero']) ?></span>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <span class="text-sm text-base-content/60">Inicio</span>
                            <span class="text-right text-sm font-medium"><?= fecha_larga($contrato['fecha_inicio']) ?></span>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <span class="text-sm text-base-content/60">Término</span>
                            <span class="text-right text-sm font-medium"><?= fecha_larga($contrato['fecha_salida']) ?></span>
                        </div>
                        <div class="flex justify-between gap-4 py-3">
                            <span class="text-sm text-base-content/60">Fecha de firma</span>
                            <span class="text-right text-sm font-medium"><?= fecha_larga($contrato['fecha_firma']) ?></span>
                        </div>
                        <?php if ($contrato['observaciones']): ?>
                            <div class="py-3">
                                <span class="text-sm text-base-content/60">Observaciones</span>
                                <p class="mt-1 whitespace-pre-line text-sm font-medium"><?= htmlspecialchars($contrato['observaciones']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($contrato['ruta_archivo']): ?>
                        <a href="../../<?= htmlspecialchars($contrato['ruta_archivo']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm w-full">Ver documento del contrato</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline btn-sm w-full" disabled>Sin documento adjunto</button>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <section class="card mt-6 border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-5 p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="card-title text-lg">Mantenimientos del departamento</h2>
                        <p class="text-sm text-base-content/60">Administra los reportes asociados a esta estancia.</p>
                    </div>
                    <a href="../mantenimientos/nuevo_mantenimiento.php?id=<?= (int) $contrato['id_departamento'] ?>" class="btn btn-primary btn-sm">Registrar mantenimiento</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="table table-zebra">
                        <thead>
                            <tr><th>Reporte</th><th>Fecha</th><th>Estado</th><th>Responsable</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$mantenimientos): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-base-content/60">Este departamento todavía no tiene mantenimientos.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($mantenimientos as $mantenimiento): ?>
                                <tr>
                                    <td>
                                        <div class="font-medium"><?= htmlspecialchars($mantenimiento['titulo']) ?></div>
                                        <div class="text-sm text-base-content/60"><?= htmlspecialchars($mantenimiento['descripcion']) ?></div>
                                    </td>
                                    <td class="whitespace-nowrap"><?= date('d/m/Y', strtotime($mantenimiento['fecha_reporte'])) ?></td>
                                    <td><span class="badge badge-soft <?= $clases_mantenimiento[$mantenimiento['estado']] ?? 'badge-ghost' ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $mantenimiento['estado']))) ?></span></td>
                                    <td class="<?= $mantenimiento['responsable'] ? '' : 'text-base-content/60' ?>"><?= htmlspecialchars($mantenimiento['responsable'] ?: 'Sin asignar') ?></td>
                                    <td class="text-right">
                                        <div class="tooltip tooltip-left" data-tip="Actualizar mantenimiento">
                                            <a href="../mantenimientos/actualizar_mantenimiento.php?id=<?= (int) $mantenimiento['id'] ?>" class="inline-flex size-10 items-center justify-center rounded-md text-base-content transition-transform hover:scale-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-base-content" aria-label="Actualizar mantenimiento">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="m16 4 4 4L8 20H4v-4L16 4Z" />
                                                    <path d="m14 6 4 4" />
                                                </svg>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</body>

</html>
