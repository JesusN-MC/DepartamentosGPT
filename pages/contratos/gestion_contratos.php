<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/estado_contrato.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga la lista de contratos en $contratos
require_once __DIR__ . '/../../controllers/contratos/listar.php';

encabezado('Gestión de contratos', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <section class="page-heading">
            <div>
                <h1 class="page-title">Gestión de contratos</h1>
                <p class="page-description">Consulta los contratos y administra sus rentas.</p>
            </div>
            <a href="./nuevo_contrato.php" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Crear contrato
            </a>
        </section>

        <div class="surface-card filter-bar">
            <label class="input min-w-56 flex-1 items-center gap-2">
                <span class="sr-only">Buscar contrato</span>
                <input type="search" id="buscar-contrato" class="grow" placeholder="Folio, departamento o inquilino">
            </label>
            <select class="select w-48" id="filtro-estado" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <?php foreach (['borrador', 'pendiente_firma', 'vigente', 'vencido', 'terminado', 'cancelado'] as $estado): ?>
                    <option value="<?= $estado ?>"><?= htmlspecialchars(etiqueta_estado_contrato($estado)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="surface-card data-table-wrap">
            <table class="table table-zebra">
                <thead>
                    <tr><th>Folio</th><th>Departamento</th><th>Inquilino</th><th>Vigencia</th><th>Renta mensual</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    <tr id="fila-vacia" class="<?= $contratos ? 'hidden' : '' ?>">
                        <td colspan="7" class="text-center text-base-content/60">No se encontraron contratos.</td>
                    </tr>

                    <?php foreach ($contratos as $contrato): ?>
                        <tr data-contrato
                            data-texto="<?= htmlspecialchars(mb_strtolower($contrato['folio'] . ' ' . $contrato['departamento'] . ' ' . $contrato['inquilino'])) ?>"
                            data-estado="<?= htmlspecialchars($contrato['estado']) ?>">
                            <td class="font-semibold"><?= htmlspecialchars($contrato['folio']) ?></td>
                            <td><?= htmlspecialchars($contrato['departamento']) ?></td>
                            <td><?= htmlspecialchars($contrato['inquilino']) ?></td>
                            <td><?= date('d/m/Y', strtotime($contrato['fecha_inicio'])) ?> – <?= $contrato['fecha_salida'] ? date('d/m/Y', strtotime($contrato['fecha_salida'])) : 'Sin definir' ?></td>
                            <td>$<?= number_format((float) $contrato['renta_mensual']) ?> MXN</td>
                            <td><span class="<?= clase_estado_contrato($contrato['estado']) ?>"><?= htmlspecialchars(etiqueta_estado_contrato($contrato['estado'])) ?></span></td>
                            <td class="text-right">
                                <div class="tooltip tooltip-left" data-tip="Gestionar contrato">
                                    <a class="inline-flex size-10 items-center justify-center text-base-content transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-base-content" href="./detalle_contrato_gestion.php?id=<?= (int) $contrato['id'] ?>" aria-label="Gestionar contrato">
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

    <script src="../../assets/js/tabla_contratos.js"></script>
</body>

</html>
