<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/estado_contrato.php';

// Cualquier usuario con sesion; los procedimientos solo devuelven sus contratos
exigir_rol(1, '../../');

// Carga los contratos del usuario en $contratos
require_once __DIR__ . '/../../controllers/contratos/listar_mis.php';

encabezado('Mis contratos', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-1', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <section class="page-heading">
            <div>
                <h1 class="page-title">Mis contratos</h1>
                <p class="page-description">Consulta el estado de tus contratos y sus rentas.</p>
            </div>
        </section>

        <div class="surface-card data-table-wrap">
            <table class="table table-zebra">
                <thead>
                    <tr><th>Folio</th><th>Departamento</th><th>Vigencia</th><th>Renta mensual</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (!$contratos): ?>
                        <tr>
                            <td colspan="6" class="text-center text-base-content/60">Todavía no tienes contratos.</td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($contratos as $contrato): ?>
                        <tr>
                            <td class="font-semibold"><?= htmlspecialchars($contrato['folio']) ?></td>
                            <td><?= htmlspecialchars($contrato['departamento']) ?></td>
                            <td><?= date('d/m/Y', strtotime($contrato['fecha_inicio'])) ?> – <?= date('d/m/Y', strtotime($contrato['fecha_salida'])) ?></td>
                            <td>$<?= number_format($contrato['renta_mensual']) ?> MXN</td>
                            <td><span class="<?= clase_estado_contrato($contrato['estado']) ?>"><?= htmlspecialchars(etiqueta_estado_contrato($contrato['estado'])) ?></span></td>
                            <td class="text-right">
                                <div class="tooltip tooltip-left" data-tip="Ver contrato">
                                    <a class="inline-flex size-10 items-center justify-center text-base-content transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-base-content" href="./detalle_contrato.php?id=<?= (int) $contrato['id'] ?>" aria-label="Ver contrato">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>

</html>
