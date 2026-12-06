<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/fechas.php';

exigir_rol(1, '../../');

// Carga la renta en $renta (solo de contratos del usuario de la sesion)
$pagina_si_no_existe = '../contratos/mis_contratos.php';
require_once __DIR__ . '/../../controllers/pagos/detalle_renta.php';

$url_detalle = '../contratos/detalle_contrato.php?id=' . (int) $renta['id_contrato'];

// Solo se puede pagar una renta sin pagar, sin pago pendiente o aprobado y de un contrato vigente o vencido
if (!in_array($renta['estado_contrato'], ['vigente', 'vencido'], true)) {
    guardar_alerta('error', 'Solo se pueden registrar pagos en contratos vigentes o vencidos.');
    header('Location: ' . $url_detalle);
    exit;
}

if ($renta['estado'] === 'completado' || in_array($renta['estado_pago'], ['pendiente', 'aprobado'], true)) {
    guardar_alerta('info', 'Esta renta ya está pagada o tiene un pago en revisión.');
    header('Location: ' . $url_detalle);
    exit;
}

encabezado('Registrar pago de renta', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-1', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[calc(100vh-4.5rem)] flex-col bg-base-200">
        <div class="mx-auto flex w-full max-w-5xl flex-1 flex-col px-6 pb-8">
            <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                <div class="space-y-4">
                    <a href="<?= htmlspecialchars($url_detalle) ?>" class="link link-hover text-sm">← Detalle del contrato</a>
                    <div class="pt-2">
                        <span class="badge badge-ghost mb-4">Pago por transferencia</span>
                        <h1 class="text-4xl tracking-tight sm:text-5xl">Registrar nuevo pago</h1>
                    </div>
                    <p class="text-base leading-7 text-base-content/60">
                        <?php if ($renta['estado_pago'] === 'rechazado'): ?>
                            El pago anterior fue rechazado<?= $renta['observaciones_pago'] ? ': ' . htmlspecialchars($renta['observaciones_pago']) : '.' ?> Registra un pago nuevo por el importe completo de la renta.
                        <?php else: ?>
                            Registra el pago de la renta de <?= mb_strtolower(nombre_periodo($renta['periodo'])) ?> por el importe completo.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="rounded-box border border-base-300 bg-base-100 p-4">
                    <div class="text-sm text-base-content/60">Importe total de la renta</div>
                    <div class="mt-1 text-2xl font-semibold">$<?= number_format((float) $renta['importe'], 2) ?> <span class="text-sm font-normal text-base-content/60">MXN</span></div>
                </div>

                <form action="../../controllers/pagos/registrar.php" method="post" enctype="multipart/form-data" class="flex flex-1 flex-col">
                    <input type="hidden" name="id_renta" value="<?= (int) $renta['id'] ?>">
                    <input type="hidden" name="monto" value="<?= number_format((float) $renta['importe'], 2, '.', '') ?>">
                    <div class="carousel carousel-horizontal carousel-start w-full scroll-smooth">
                        <section id="pago-paso-1" class="carousel-item w-full shrink-0">
                            <div class="mx-auto flex w-full max-w-[460px] flex-col justify-center gap-8 py-8">
                                <div class="space-y-4">
                                    <h2 class="text-3xl tracking-tight sm:text-4xl">¿Qué día realizaste la transferencia?</h2>
                                    <p class="text-base leading-7 text-base-content/60">Selecciona la fecha del nuevo pago.</p>
                                </div>
                                <fieldset class="fieldset w-full max-w-xl gap-2">
                                    <label class="label" for="payment-date">Fecha de pago</label>
                                    <input id="payment-date" class="input input-lg w-full" type="date" name="fecha_pago" max="<?= date('Y-m-d') ?>" required>
                                </fieldset>
                                <div class="flex w-full max-w-xl flex-col gap-3">
                                    <div class="aura aura-silver"><a href="#pago-paso-2" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                    <div class="divider my-1 text-sm text-base-content/50">O</div>
                                    <a href="<?= htmlspecialchars($url_detalle) ?>" class="btn btn-secondary btn-lg w-full">Cancelar</a>
                                </div>
                            </div>
                        </section>
                        <section id="pago-paso-2" class="carousel-item w-full shrink-0">
                            <div class="mx-auto flex w-full max-w-[460px] flex-col justify-center gap-8 py-8">
                                <div class="space-y-4">
                                    <h2 class="text-3xl tracking-tight sm:text-4xl">¿Cuál es la referencia?</h2>
                                    <p class="text-base leading-7 text-base-content/60">El pago se registra únicamente por transferencia.</p>
                                </div>
                                <fieldset class="fieldset w-full max-w-xl gap-2">
                                    <label class="label" for="payment-reference">Referencia de transferencia</label>
                                    <input id="payment-reference" class="input input-lg w-full" name="referencia" maxlength="100" required placeholder="Ingresa la referencia">
                                </fieldset>
                                <div class="flex w-full max-w-xl flex-col gap-3">
                                    <div class="aura aura-silver"><a href="#pago-paso-3" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                    <div class="divider my-1 text-sm text-base-content/50">O</div>
                                    <a href="#pago-paso-1" class="btn btn-secondary btn-lg w-full">Regresar</a>
                                </div>
                            </div>
                        </section>
                        <section id="pago-paso-3" class="carousel-item w-full shrink-0">
                            <div class="mx-auto flex w-full max-w-[460px] flex-col justify-center gap-8 py-8">
                                <div class="space-y-4">
                                    <h2 class="text-3xl tracking-tight sm:text-4xl">Adjunta el comprobante</h2>
                                    <p class="text-base leading-7 text-base-content/60">El pago debe cubrir la renta completa de $<?= number_format((float) $renta['importe'], 2) ?> MXN.</p>
                                </div>
                                <fieldset class="fieldset w-full max-w-xl gap-2">
                                    <label class="label" for="payment-proof">Comprobante de transferencia</label>
                                    <input id="payment-proof" class="file-input file-input-lg w-full" type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png" required>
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
                                    <a href="#pago-paso-2" class="btn btn-secondary btn-lg w-full">Regresar</a>
                                </div>
                            </div>
                        </section>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>

</html>
