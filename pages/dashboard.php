<?php
require_once __DIR__ . '/../components/rol.php';
require_once __DIR__ . '/../components/head.php';
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/alertas.php';
require_once __DIR__ . '/../components/fechas.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2);

// Carga las cifras en $resumen y las listas del dashboard
require_once __DIR__ . '/../controllers/dashboard/resumen.php';

$porcentaje_ocupacion = $resumen['departamentos_total'] > 0
    ? round($resumen['departamentos_en_renta'] * 100 / $resumen['departamentos_total'])
    : 0;

// 'Ana Torres' -> 'AT'
function iniciales_de(string $nombre): string
{
    $iniciales = '';

    foreach (array_slice(preg_split('/\s+/', trim($nombre)), 0, 2) as $palabra) {
        $iniciales .= mb_strtoupper(mb_substr($palabra, 0, 1));
    }

    return $iniciales;
}

encabezado('Dashboard', '../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../');
    mostrar_alerta();
    ?>

    <main class="mx-auto w-full max-w-7xl flex-1 space-y-6 p-4 sm:space-y-8 sm:p-6 lg:p-8">
        <section class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Resumen general</h1>
                <p class="mt-1 text-base-content/60">Actividad de inmuebles, rentas y operación.</p>
            </div>
            <a href="./departamentos/nuevo_depa.php" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <path d="M12 5v14M5 12h14"></path>
                </svg>
                Nuevo departamento
            </a>
        </section>

        <section class="grid gap-5 xl:grid-cols-3">
            <article class="card border border-base-300 bg-base-100 shadow-sm xl:col-span-2">
                <div class="card-body gap-5 p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="card-title">Ocupación de inmuebles</h2>
                            <p class="text-sm text-base-content/60">Distribución por estado del departamento</p>
                        </div>
                        <div class="tooltip tooltip-left" data-tip="Ver departamentos">
                            <a href="./departamentos/gestion_departamentos.php" class="inline-flex size-10 items-center justify-center text-base-content transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-base-content" aria-label="Ver departamentos">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-box border border-base-300 bg-base-200/30 p-4">
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <span class="font-medium">En renta</span>
                                <span class="text-sm text-base-content/70"><?= $resumen['departamentos_en_renta'] ?> de <?= $resumen['departamentos_total'] ?> · <?= $porcentaje_ocupacion ?>%</span>
                            </div>
                            <progress class="progress progress-primary w-full" value="<?= (int) $resumen['departamentos_en_renta'] ?>" max="<?= max(1, (int) $resumen['departamentos_total']) ?>"
                                aria-label="<?= (int) $resumen['departamentos_en_renta'] ?> de <?= (int) $resumen['departamentos_total'] ?> departamentos en renta"></progress>
                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div class="rounded-box border border-base-300 bg-base-100 p-3">
                                    <div class="text-xs text-base-content/60">Disponibles</div>
                                    <div class="mt-1 text-xl font-semibold"><?= (int) $resumen['departamentos_disponibles'] ?></div>
                                </div>
                                <div class="rounded-box border border-base-300 bg-base-100 p-3">
                                    <div class="text-xs text-base-content/60">En mantenimiento</div>
                                    <div class="mt-1 text-xl font-semibold"><?= (int) $resumen['departamentos_en_mantenimiento'] ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-box border border-base-300 bg-base-200/30 p-4">
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <span class="font-medium">Rentas aprobadas este mes</span>
                                <span class="text-sm text-base-content/70"><?= (int) $resumen['rentas_mes_aprobadas'] ?> de <?= (int) $resumen['rentas_mes_total'] ?></span>
                            </div>
                            <progress class="progress progress-primary w-full" value="<?= (int) $resumen['rentas_mes_aprobadas'] ?>" max="<?= max(1, (int) $resumen['rentas_mes_total']) ?>"
                                aria-label="<?= (int) $resumen['rentas_mes_aprobadas'] ?> de <?= (int) $resumen['rentas_mes_total'] ?> rentas aprobadas"></progress>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <div class="tooltip" data-tip="Aprobadas">
                                    <span class="badge badge-soft badge-success" aria-label="<?= (int) $resumen['rentas_mes_aprobadas'] ?> aprobadas"><svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" aria-hidden="true">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0" />
                                        <path d="M9 12l2 2l4 -4" />
                                    </svg><?= (int) $resumen['rentas_mes_aprobadas'] ?></span>
                                </div>
                                <div class="tooltip" data-tip="Pendientes">
                                    <span class="badge badge-soft badge-warning" aria-label="<?= (int) $resumen['rentas_mes_pendientes'] ?> pendientes"><svg xmlns="http://www.w3.org/2000/svg"
                                        class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        aria-hidden="true">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" />
                                        <path d="M12 8v4" />
                                        <path d="M12 16h.01" />
                                    </svg><?= (int) $resumen['rentas_mes_pendientes'] ?></span>
                                </div>
                                <div class="tooltip" data-tip="Rechazadas">
                                    <span class="badge badge-soft badge-error" aria-label="<?= (int) $resumen['rentas_mes_rechazadas'] ?> rechazadas"><svg xmlns="http://www.w3.org/2000/svg"
                                        class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        aria-hidden="true">
                                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                        <path d="M12 9v4" />
                                        <path
                                            d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0" />
                                        <path d="M12 16h.01" />
                                    </svg><?= (int) $resumen['rentas_mes_rechazadas'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>

            <article class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-5 p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="card-title">Próximos vencimientos</h2>
                            <p class="text-sm text-base-content/60">Contratos vigentes que terminan en los próximos 30 días</p>
                        </div>
                        <span class="badge badge-soft badge-warning"><?= (int) $resumen['vencimientos_proximos'] ?> en 30 días</span>
                    </div>

                    <ul class="list">
                        <?php if (!$vencimientos): ?>
                            <li class="list-row items-center px-0">
                                <div class="list-col-grow text-sm text-base-content/60">No hay contratos por vencer.</div>
                            </li>
                        <?php endif; ?>

                        <?php foreach ($vencimientos as $vencimiento): ?>
                            <li class="list-row items-center px-0">
                                <div class="avatar avatar-placeholder">
                                    <div class="w-10 rounded-full bg-base-200 text-base-content">
                                        <span><?= htmlspecialchars(iniciales_de($vencimiento['inquilino'])) ?></span>
                                    </div>
                                </div>
                                <div class="list-col-grow">
                                    <div class="font-medium"><?= htmlspecialchars($vencimiento['inquilino']) ?></div>
                                    <div class="text-sm text-base-content/60"><?= htmlspecialchars($vencimiento['departamento']) ?></div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-medium"><?= date('j', strtotime($vencimiento['fecha_salida'])) ?> <?= mb_strtolower(mb_substr(nombre_mes((int) date('n', strtotime($vencimiento['fecha_salida']))), 0, 3)) ?></div>
                                    <div class="text-xs text-base-content/60"><?= date('Y', strtotime($vencimiento['fecha_salida'])) ?></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="card-actions justify-end">
                        <div class="tooltip tooltip-left" data-tip="Ver contratos">
                            <a href="./contratos/gestion_contratos.php" class="inline-flex size-10 items-center justify-center text-base-content transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-base-content" aria-label="Ver contratos">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <section id="pagos" class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body p-0">
                <div class="flex flex-wrap items-center justify-between gap-3 p-5 sm:px-6 sm:pt-6">
                    <div>
                        <h2 class="card-title">Pagos recientes</h2>
                        <p class="text-sm text-base-content/60">Últimos pagos registrados</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="table table-zebra">
                        <thead>
                            <tr>
                                <th>Inquilino</th>
                                <th>Departamento</th>
                                <th>Periodo</th>
                                <th>Monto</th>
                                <th>Estado del pago</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$pagos_recientes): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-base-content/60">Todavía no hay pagos registrados.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($pagos_recientes as $pago): ?>
                                <?php
                                $clases_pago = ['aprobado' => 'badge-success', 'pendiente' => 'badge-warning', 'rechazado' => 'badge-error'];
                                $etiqueta_pago = ['aprobado' => 'Aprobado', 'pendiente' => 'Pendiente', 'rechazado' => 'Rechazado'];
                                $badge_pago = '<span class="badge badge-soft ' . $clases_pago[$pago['estado']] . '">' . $etiqueta_pago[$pago['estado']] . '</span>';
                                ?>
                                <tr>
                                    <td class="font-medium"><?= htmlspecialchars($pago['inquilino']) ?></td>
                                    <td><?= htmlspecialchars($pago['departamento']) ?></td>
                                    <td><?= mb_substr(nombre_periodo($pago['periodo']), 0, 3) ?> <?= substr($pago['periodo'], 0, 4) ?></td>
                                    <td>$<?= number_format((float) $pago['monto']) ?> MXN</td>
                                    <td>
                                        <?php if ($pago['estado'] === 'pendiente'): ?>
                                            <a href="./pagos/revision_pago.php?id_pago=<?= (int) $pago['id'] ?>" title="Revisar pago"><?= $badge_pago ?></a>
                                        <?php else: ?>
                                            <?= $badge_pago ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="mantenimiento" class="grid gap-6 lg:grid-cols-2">
            <article class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-4 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="card-title">Mantenimiento</h2>
                            <p class="text-sm text-base-content/60">Reportes que requieren seguimiento</p>
                        </div>
                    </div>

                    <ul class="list">
                        <?php if (!$mantenimientos_abiertos): ?>
                            <li class="list-row items-center px-0">
                                <div class="list-col-grow text-sm text-base-content/60">No hay reportes abiertos.</div>
                            </li>
                        <?php endif; ?>

                        <?php foreach ($mantenimientos_abiertos as $mantenimiento): ?>
                            <li class="list-row items-center px-0">
                                <div class="list-col-grow">
                                    <div class="font-medium"><?= htmlspecialchars($mantenimiento['titulo']) ?></div>
                                    <div class="text-sm text-base-content/60"><?= htmlspecialchars($mantenimiento['departamento']) ?></div>
                                </div>
                                <span class="badge badge-soft <?= $mantenimiento['estado'] === 'pendiente' ? 'badge-warning' : 'badge-info' ?>"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $mantenimiento['estado']))) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </article>

            <article id="contratos" class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-4 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="card-title">Actividad de contratos</h2>
                            <p class="text-sm text-base-content/60">Resumen por estado</p>
                        </div>
                    </div>

                    <div class="divide-y divide-base-300">
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <div class="font-medium">Vigentes</div>
                                <div class="text-sm text-base-content/60">Contratos activos de renta</div>
                            </div>
                            <span class="badge badge-soft badge-success"><?= (int) $resumen['contratos_vigentes'] ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <div class="font-medium">Pendientes de firma</div>
                                <div class="text-sm text-base-content/60">Requieren completar el proceso</div>
                            </div>
                            <span class="badge badge-soft badge-warning"><?= (int) $resumen['contratos_pendientes_firma'] ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <div class="font-medium">Vencidos</div>
                                <div class="text-sm text-base-content/60">Pasó su fecha de salida con rentas sin pagar</div>
                            </div>
                            <span class="badge badge-soft badge-error"><?= (int) $resumen['contratos_vencidos'] ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <div class="font-medium">Borradores</div>
                                <div class="text-sm text-base-content/60">Aún no formalizados</div>
                            </div>
                            <span class="badge badge-soft"><?= (int) $resumen['contratos_borradores'] ?></span>
                        </div>
                    </div>
                </div>
            </article>
        </section>
    </main>

    <footer class="app-footer footer footer-center p-4 text-sm">
        <aside>
            <p>DepartamentosGPT · Panel de administración</p>
        </aside>
    </footer>
</body>

</html>