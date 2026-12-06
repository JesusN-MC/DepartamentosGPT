<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/fechas.php';
require_once __DIR__ . '/../../components/estado_contrato.php';

// Cualquier usuario con sesion; los procedimientos solo devuelven sus contratos
exigir_rol(1, '../../');

// Carga el contrato en $contrato, sus rentas en $rentas y los mantenimientos en $mantenimientos
$pagina_si_no_existe = './mis_contratos.php';
require_once __DIR__ . '/../../controllers/contratos/detalle_mio.php';

$inquilino = $contrato['nombre_inquilino'] ?? $contrato['correo_inquilino'];
$iniciales = '';

foreach (array_slice(preg_split('/\s+/', trim($inquilino)), 0, 2) as $palabra) {
    $iniciales .= mb_strtoupper(mb_substr($palabra, 0, 1));
}

// Los pagos solo se registran en contratos vigentes o vencidos
$permite_pagos = in_array($contrato['estado'], ['vigente', 'vencido'], true);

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

encabezado('Contrato ' . $contrato['folio'], '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-1', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <div class="mb-5">
            <a href="./mis_contratos.php" class="btn btn-ghost btn-sm">← Mis contratos</a>
        </div>

        <header class="page-heading">
            <div>
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <span class="badge badge-outline"><?= htmlspecialchars($contrato['folio']) ?></span>
                    <span class="<?= clase_estado_contrato($contrato['estado']) ?>"><?= htmlspecialchars(etiqueta_estado_contrato($contrato['estado'])) ?></span>
                </div>
                <h1 class="page-title">Departamento <?= htmlspecialchars($contrato['nombre_numero']) ?></h1>
                <p class="page-description"><?= htmlspecialchars($contrato['edificio']) ?> · <?= htmlspecialchars($inquilino) ?> · <?= fecha_abreviada($contrato['fecha_inicio']) ?> — <?= fecha_abreviada($contrato['fecha_salida']) ?></p>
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
                            <p class="mt-1 text-sm text-base-content/60">Una renta por mes. Cada pago debe cubrir el importe completo.</p>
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
                                    // Estado que se muestra: depende de la renta, de su ultimo pago y del contrato
                                    $enlace_pago = '';
                                    $texto_pago = 'Pagar renta';
                                    $icono = '<svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2" /><path d="M2 10h20" /></svg>';

                                    if ($renta['estado'] === 'completado') {
                                        $badge = '<span class="badge badge-soft badge-success">Completada</span>';
                                    } elseif ($renta['estado_contrato'] === 'cancelado' && $renta['estado_pago'] !== 'pendiente') {
                                        $badge = '<span class="badge badge-soft badge-ghost">Cancelada</span>';
                                    } elseif ($renta['estado_pago'] === 'pendiente') {
                                        $badge = '<span class="badge badge-soft badge-warning">En revisión</span>';
                                    } else {
                                        if ($renta['estado_pago'] === 'rechazado') {
                                            $badge = '<span class="badge badge-soft badge-error">Rechazada</span>';
                                            $texto_pago = 'Volver a intentar pago';
                                            $icono = '<svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 15-6.7L21 8" /><path d="M21 3v5h-5" /><path d="M21 12a9 9 0 0 1-15 6.7L3 16" /><path d="M3 21v-5h5" /></svg>';
                                        } elseif ($renta['estado'] === 'vencido') {
                                            $badge = '<span class="badge badge-soft badge-error">Vencida</span>';
                                        } else {
                                            $badge = '<span class="badge badge-ghost">Pendiente</span>';
                                        }

                                        if ($permite_pagos) {
                                            $enlace_pago = '../pagos/pago_renta.php?id_renta=' . (int) $renta['id'];
                                        }
                                    }
                                    ?>
                                    <tr>
                                        <td><span class="font-medium"><?= nombre_periodo($renta['periodo']) ?></span><span class="ml-2 text-xs text-base-content/50">#<?= (int) $renta['numero_renta'] ?></span></td>
                                        <td class="whitespace-nowrap">$<?= number_format((float) $renta['importe']) ?></td>
                                        <td>
                                            <?= $badge ?>
                                            <?php if ($renta['estado_pago'] === 'rechazado' && $renta['observaciones_pago'] && $renta['estado'] !== 'completado'): ?>
                                                <div class="mt-1 max-w-56 text-xs text-base-content/60">Observación: <?= htmlspecialchars($renta['observaciones_pago']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($enlace_pago): ?>
                                            <td class="text-right"><div class="tooltip tooltip-left" data-tip="<?= $texto_pago ?>"><a href="<?= $enlace_pago ?>" class="inline-flex size-10 items-center justify-center text-primary transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" aria-label="<?= $texto_pago ?> de <?= nombre_periodo($renta['periodo']) ?>"><?= $icono ?></a></div></td>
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

            <div class="grid gap-6">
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
                        </div>
                        <?php if ($contrato['ruta_archivo']): ?>
                        <a href="../../<?= htmlspecialchars($contrato['ruta_archivo']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm w-full">
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                <path d="M14 2v6h6" />
                                <path d="M8 13h8M8 17h8" />
                            </svg>
                            Ver documento del contrato
                        </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline btn-sm w-full" disabled>Sin documento adjunto</button>
                        <?php endif; ?>
                    </div>
                </section>

            </div>
        </div>

        <section class="card mt-6 border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-5 p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="card-title text-lg">Mantenimientos del departamento</h2>
                        <p class="text-sm text-base-content/60">Consulta los reportes registrados durante tu estancia.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="table table-zebra">
                        <thead>
                            <tr><th>Reporte</th><th>Fecha</th><th>Estado</th><th>Responsable</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!$mantenimientos): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-base-content/60">Todavía no hay mantenimientos registrados durante tu estancia.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($mantenimientos as $mantenimiento): ?>
                                <tr>
                                    <td>
                                        <div class="font-medium"><?= htmlspecialchars($mantenimiento['titulo']) ?></div>
                                        <div class="text-sm text-base-content/60"><?= htmlspecialchars($mantenimiento['descripcion']) ?></div>
                                    </td>
                                    <td class="whitespace-nowrap"><?= fecha_abreviada($mantenimiento['fecha_reporte']) ?></td>
                                    <td><span class="badge badge-soft <?= $clases_mantenimiento[$mantenimiento['estado']] ?? 'badge-ghost' ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $mantenimiento['estado']))) ?></span></td>
                                    <td class="<?= $mantenimiento['responsable'] ? '' : 'text-base-content/60' ?>"><?= htmlspecialchars($mantenimiento['responsable'] ?: 'Sin asignar') ?></td>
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
