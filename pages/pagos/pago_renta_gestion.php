<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/fechas.php';

exigir_rol(2, '../../');

// Carga el contrato en $contrato y sus rentas en $rentas
$pagina_si_no_existe = '../contratos/gestion_contratos.php';
$cargar_rentas = true;
require_once __DIR__ . '/../../controllers/contratos/detalle.php';

$url_detalle = '../contratos/detalle_contrato_gestion.php?id=' . (int) $contrato['id'];

// Los pagos solo se registran en contratos vigentes o vencidos
if (!in_array($contrato['estado'], ['vigente', 'vencido'], true)) {
    guardar_alerta('error', 'Solo se pueden registrar pagos en contratos vigentes o vencidos.');
    header('Location: ' . $url_detalle);
    exit;
}

// Rentas que todavia se pueden pagar: sin pagar y sin un pago pendiente o aprobado
$id_renta_elegida = (int) ($_GET['id_renta'] ?? 0);
$rentas_pagables = [];

foreach ($rentas as $renta) {
    if ($renta['estado'] === 'completado' || in_array($renta['estado_pago'], ['pendiente', 'aprobado'], true)) {
        continue;
    }

    $rentas_pagables[] = $renta;
}

if (!$rentas_pagables) {
    guardar_alerta('info', 'Este contrato no tiene rentas por registrar.');
    header('Location: ' . $url_detalle);
    exit;
}

encabezado('Registrar pago de renta', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex h-[90vh] flex-col bg-base-200">
        <form action="../../controllers/pagos/registrar_gestion.php" method="post" enctype="multipart/form-data" class="flex flex-1 flex-col">
            <input type="hidden" name="id_contrato" value="<?= (int) $contrato['id'] ?>">
            <input type="hidden" name="monto" value="<?= number_format((float) $contrato['renta_mensual'], 2, '.', '') ?>">
            <div class="carousel carousel-horizontal carousel-start w-full scroll-smooth">
                <section id="pago-gestion-paso-1" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <a href="<?= htmlspecialchars($url_detalle) ?>" class="link link-hover text-sm">← Detalle del contrato</a>
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Qué renta vas a registrar?</h1>
                                <p class="max-w-xl text-base leading-7 text-base-content/60">Contrato <?= htmlspecialchars($contrato['folio']) ?>. Registra el pago total de $<?= number_format((float) $contrato['renta_mensual']) ?> MXN; no se permiten pagos parciales.</p>
                            </div>
                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="periodo">Periodo de renta</label>
                                <select id="periodo" class="select select-lg w-full" name="id_renta" required>
                                    <option value="">Selecciona un periodo</option>
                                    <?php foreach ($rentas_pagables as $renta): ?>
                                        <?php
                                        if ($renta['estado_pago'] === 'rechazado') {
                                            $situacion = 'Rechazada';
                                        } elseif ($renta['estado'] === 'vencido') {
                                            $situacion = 'Vencida';
                                        } else {
                                            $situacion = 'Pendiente';
                                        }
                                        ?>
                                        <option value="<?= (int) $renta['id'] ?>" <?= (int) $renta['id'] === $id_renta_elegida ? 'selected' : '' ?>><?= nombre_periodo($renta['periodo']) ?> <?= substr($renta['periodo'], 0, 4) ?> · <?= $situacion ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </fieldset>
                            <div class="flex w-full max-w-xl flex-col gap-3">
                                <div class="aura aura-silver"><a href="#pago-gestion-paso-2" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="<?= htmlspecialchars($url_detalle) ?>" class="btn btn-secondary btn-lg w-full">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="pago-gestion-paso-2" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuándo se recibió el pago?</h1>
                                <p class="max-w-xl text-base leading-7 text-base-content/60">Indica la fecha en que se recibió el importe completo.</p>
                            </div>
                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="fecha-pago">Fecha de pago</label>
                                <input id="fecha-pago" class="input input-lg w-full" type="date" name="fecha_pago" max="<?= date('Y-m-d') ?>" required>
                            </fieldset>
                            <div class="flex w-full max-w-xl flex-col gap-3">
                                <div class="aura aura-silver"><a href="#pago-gestion-paso-3" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#pago-gestion-paso-1" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="pago-gestion-paso-3" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cómo se recibió el pago?</h1>
                                <p class="max-w-xl text-base leading-7 text-base-content/60">Selecciona efectivo o transferencia.</p>
                            </div>
                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="metodo-pago">Método de pago</label>
                                <select id="metodo-pago" class="select select-lg w-full" name="metodo_pago" required>
                                    <option value="">Selecciona un método</option>
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                </select>
                            </fieldset>
                            <div class="flex w-full max-w-xl flex-col gap-3">
                                <div class="aura aura-silver"><a href="#pago-gestion-paso-4" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#pago-gestion-paso-2" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="pago-gestion-paso-4" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuál es la referencia?</h1>
                                <p class="max-w-xl text-base leading-7 text-base-content/60">Es opcional y solo se usa para pagos por transferencia.</p>
                            </div>
                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="referencia">Referencia (opcional)</label>
                                <input id="referencia" class="input input-lg w-full" name="referencia" maxlength="100" placeholder="Ingresa la referencia">
                            </fieldset>
                            <div class="flex w-full max-w-xl flex-col gap-3">
                                <div class="aura aura-silver"><a href="#pago-gestion-paso-5" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#pago-gestion-paso-3" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="pago-gestion-paso-5" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">Adjunta el comprobante</h1>
                                <p class="max-w-xl text-base leading-7 text-base-content/60">Es opcional para efectivo y debe adjuntarse si el pago fue por transferencia.</p>
                            </div>
                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="comprobante">Comprobante (opcional)</label>
                                <input id="comprobante" class="file-input file-input-lg w-full" type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png">
                            </fieldset>
                            <div class="flex w-full max-w-xl flex-col gap-3">
                                <div class="aura aura-silver"><button type="submit" class="btn btn-primary btn-lg w-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="20" height="14" x="2" y="5" rx="2" />
                                        <path d="M2 10h20" />
                                    </svg>
                                    Registrar pago
                                </button></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#pago-gestion-paso-4" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </main>
</body>

</html>
