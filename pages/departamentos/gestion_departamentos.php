<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga la lista de departamentos en $departamentos
require_once __DIR__ . '/../../controllers/departamentos/listar.php';

encabezado('Gestión de departamentos', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="app-page">
        <section class="page-heading">
            <div>
                <h1 class="page-title">Gestión de departamentos</h1>
                <p class="page-description">Consulta, registra y actualiza los inmuebles.</p>
            </div>
            <a href="./nuevo_depa.php" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Registrar departamento
            </a>
        </section>

        <div class="surface-card filter-bar">
            <label class="input min-w-56 flex-1 items-center gap-2">
                <span class="sr-only">Buscar departamento</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5 opacity-60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input type="search" id="buscar-departamento" class="grow" placeholder="Edificio, número o dirección">
            </label>
            <select id="filtro-estado" class="select w-48" aria-label="Filtrar por estado">
                <option value="">Todos los estados</option>
                <option value="Disponible">Disponible</option>
                <option value="En renta">En renta</option>
                <option value="En Mantenimiento">En mantenimiento</option>
            </select>
        </div>

        <div class="surface-card data-table-wrap">
            <table class="table table-zebra departments-table">
                <thead>
                    <tr>
                        <th>Departamento</th>
                        <th>Dirección</th>
                        <th>Características</th>
                        <th>Renta mensual</th>
                        <th>Estado</th>
                        <th><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr id="fila-vacia" class="<?= $departamentos ? 'hidden' : '' ?>">
                        <td colspan="6" class="text-center text-base-content/60">No se encontraron departamentos.</td>
                    </tr>

                    <?php foreach ($departamentos as $departamento): ?>
                        <?php
                        $textoBusqueda = mb_strtolower($departamento['edificio'] . ' ' . $departamento['nombre_numero'] . ' ' . $departamento['direccion']);
                        $banos = rtrim(rtrim(number_format((float) $departamento['banos'], 1), '0'), '.');
                        ?>
                        <tr data-departamento
                            data-texto="<?= htmlspecialchars($textoBusqueda) ?>"
                            data-estado="<?= htmlspecialchars($departamento['estado']) ?>">
                            <td>
                                <div class="font-semibold"><?= htmlspecialchars($departamento['edificio']) ?></div>
                                <div class="text-sm text-base-content/60">N.º <?= htmlspecialchars($departamento['nombre_numero']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($departamento['direccion']) ?></td>
                            <td><?= (int) $departamento['habitaciones'] ?> rec. · <?= $banos ?> baños · Piso <?= htmlspecialchars($departamento['piso']) ?></td>
                            <td class="font-medium">$<?= number_format((float) $departamento['precio_renta']) ?> MXN</td>
                            <td>
                                <?php if ($departamento['estado'] === 'Disponible'): ?>
                                    <span class="badge badge-soft badge-success">Disponible</span>
                                <?php elseif ($departamento['estado'] === 'En renta'): ?>
                                    <span class="badge badge-soft badge-info">En renta</span>
                                <?php else: ?>
                                    <span class="badge badge-soft badge-warning">En mantenimiento</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <div class="tooltip tooltip-left" data-tip="Gestionar departamento">
                                    <a class="inline-flex size-10 items-center justify-center text-base-content transition-transform hover:scale-105" href="./detalle_depa_gestion.php?id=<?= (int) $departamento['id'] ?>" aria-label="Gestionar departamento">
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

    <script src="../../assets/js/tabla_departamentos.js"></script>
</body>

</html>
