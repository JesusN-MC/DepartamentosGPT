<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/estado_contrato.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el contrato en $contrato
$pagina_si_no_existe = './gestion_contratos.php';
require_once __DIR__ . '/../../controllers/contratos/detalle.php';

$url_detalle = './detalle_contrato_gestion.php?id=' . (int) $contrato['id'];

// Un contrato cancelado o terminado ya no se puede cancelar
if (in_array($contrato['estado'], ['cancelado', 'terminado'], true)) {
    guardar_alerta('error', 'Este contrato ya está ' . ($contrato['estado'] === 'cancelado' ? 'cancelado.' : 'terminado.'));
    header('Location: ' . $url_detalle);
    exit;
}

$inquilino = $contrato['nombre_inquilino'] ?? $contrato['correo_inquilino'];
$departamento = $contrato['edificio'] . ' · ' . $contrato['nombre_numero'];

encabezado('Cancelar contrato ' . $contrato['folio'], '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="bg-base-200">
        <form action="../../controllers/contratos/cancelar.php" method="post" class="flex flex-1 flex-col">
            <input type="hidden" name="id" value="<?= (int) $contrato['id'] ?>">
            <div class="carousel carousel-horizontal carousel-start w-full overflow-x-hidden scroll-smooth">
                <section id="cancelar-paso-1" class="carousel-item w-full shrink-0">
                    <div class="mx-auto w-full max-w-5xl px-6 py-6 sm:py-10">
                        <div class="mx-auto w-full max-w-[460px] space-y-5">
                            <div class="space-y-3">
                                <a href="<?= $url_detalle ?>" class="link link-hover text-sm">← Detalle del contrato</a>
                                <span class="badge badge-soft badge-error">Acción administrativa</span>
                                <h1 class="text-3xl tracking-tight sm:text-4xl">¿Por qué se cancela el contrato?</h1>
                                <p class="text-sm leading-6 text-base-content/60"><?= htmlspecialchars($contrato['folio']) ?> · <?= htmlspecialchars($inquilino) ?> · Departamento <?= htmlspecialchars($contrato['nombre_numero']) ?>.</p>
                            </div>
                            <div class="alert alert-warning">
                                <span>Al cancelar, el estado del contrato cambiará a “cancelado”. Esta acción no elimina el historial de rentas ni pagos.</span>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="motivo">Motivo u observaciones</label>
                                <textarea id="motivo" class="textarea textarea-lg w-full" name="observaciones" rows="3" maxlength="1000" placeholder="Describe el motivo de la cancelación" required></textarea>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#cancelar-paso-2" class="btn btn-error btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="<?= $url_detalle ?>" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="cancelar-paso-2" class="carousel-item w-full shrink-0">
                    <div class="mx-auto w-full max-w-5xl px-6 py-6 sm:py-10">
                        <div class="mx-auto w-full max-w-[460px] space-y-5">
                            <div class="space-y-3">
                                <span class="badge badge-ghost">Confirmación</span>
                                <h2 class="text-3xl tracking-tight sm:text-4xl">Confirma la cancelación</h2>
                                <p class="text-sm leading-6 text-base-content/60">El contrato <?= htmlspecialchars($contrato['folio']) ?> pasará a estado cancelado. El motivo se conservará en las observaciones del contrato.</p>
                            </div>
                            <div class="rounded-box border border-base-300 bg-base-100 p-5">
                                <div class="flex justify-between gap-4 py-2"><span class="text-sm text-base-content/60">Inquilino</span><span class="font-medium"><?= htmlspecialchars($inquilino) ?></span></div>
                                <div class="flex justify-between gap-4 py-2"><span class="text-sm text-base-content/60">Departamento</span><span class="font-medium"><?= htmlspecialchars($departamento) ?></span></div>
                                <div class="flex justify-between gap-4 py-2"><span class="text-sm text-base-content/60">Estado actual</span><span class="<?= clase_estado_contrato($contrato['estado']) ?>"><?= etiqueta_estado_contrato($contrato['estado']) ?></span></div>
                            </div>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><button type="submit" class="btn btn-error btn-lg w-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" />
                                        <path d="m15 9-6 6M9 9l6 6" />
                                    </svg>
                                    Confirmar cancelación
                                </button></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#cancelar-paso-1" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </main>
</body>

</html>
