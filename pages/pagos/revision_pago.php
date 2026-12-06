<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/fechas.php';

exigir_rol(2, '../../');

// Carga el pago en $pago
$pagina_si_no_existe = '../contratos/gestion_contratos.php';
require_once __DIR__ . '/../../controllers/pagos/detalle.php';

$url_detalle = '../contratos/detalle_contrato_gestion.php?id=' . (int) $pago['id_contrato'];

// Solo se revisan los pagos pendientes
if ($pago['estado'] !== 'pendiente') {
    guardar_alerta('info', 'Este pago ya fue revisado.');
    header('Location: ' . $url_detalle);
    exit;
}

encabezado('Revisar pago', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[90vh] flex-col bg-base-200">
        <form action="../../controllers/pagos/revisar.php" method="post" class="flex flex-1 flex-col">
            <input type="hidden" name="id_pago" value="<?= (int) $pago['id'] ?>">
            <div class="carousel carousel-horizontal carousel-start w-full scroll-smooth">
                <section id="revision-paso-1" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <a href="<?= htmlspecialchars($url_detalle) ?>" class="link link-hover text-sm">← Detalle del contrato</a>
                                <span class="badge badge-ghost">Paso 1 de 2</span>
                                <h1 class="text-4xl tracking-tight sm:text-6xl">Revisar pago de <?= mb_strtolower(nombre_periodo($pago['periodo'])) ?></h1>
                                <p class="text-base leading-7 text-base-content/60">Contrato <?= htmlspecialchars($pago['folio']) ?> · Transferencia de <?= htmlspecialchars($pago['inquilino']) ?>.</p>
                            </div>
                            <div class="rounded-box border border-base-300 bg-base-100 p-5">
                                <div class="flex justify-between gap-4 py-2"><span class="text-sm text-base-content/60">Referencia</span><span class="font-medium"><?= htmlspecialchars($pago['referencia'] ?? 'Sin referencia') ?></span></div>
                                <div class="flex justify-between gap-4 py-2"><span class="text-sm text-base-content/60">Importe total</span><span class="font-medium">$<?= number_format((float) $pago['monto'], 2) ?> MXN</span></div>
                                <a href="../../controllers/pagos/ver_comprobante.php?id_pago=<?= (int) $pago['id'] ?>" target="_blank" rel="noopener" class="btn btn-outline btn-lg mt-4 w-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                        <path d="M14 2v6h6" />
                                    </svg>
                                    Ver comprobante adjunto
                                </a>
                            </div>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#revision-paso-2" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="<?= htmlspecialchars($url_detalle) ?>" class="btn btn-secondary btn-lg w-full">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="revision-paso-2" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <span class="badge badge-ghost">Paso 2 de 2</span>
                                <h2 class="text-4xl tracking-tight sm:text-6xl">¿Deseas dejar una observación?</h2>
                                <p class="text-base leading-7 text-base-content/60">Si rechazas el pago, explica qué debe corregir el inquilino. Puedes dejarlo vacío para aprobarlo.</p>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="observaciones">Observaciones</label>
                                <textarea id="observaciones" name="observaciones" maxlength="1000" class="textarea textarea-lg w-full" rows="4" placeholder="Describe el problema del comprobante"></textarea>
                            </fieldset>
                            <div class="grid gap-3">
                                <button type="submit" name="estado" value="aprobado" class="btn btn-primary btn-lg w-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12l4 4L19 6" />
                                    </svg>
                                    Aprobar pago
                                </button>
                                <button type="submit" name="estado" value="rechazado" class="btn btn-outline btn-lg w-full text-error">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m18 6-12 12M6 6l12 12" />
                                    </svg>
                                    Rechazar pago
                                </button>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#revision-paso-1" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </main>
</body>

</html>
