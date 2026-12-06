<?php
require_once __DIR__ . '/../components/head.php';
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/alertas.php';

// Carga los departamentos disponibles en $departamentos
require_once __DIR__ . '/../controllers/departamentos/listar_disponibles.php';

encabezado('Departamentos disponibles', '../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <!-- Navbar -->
    <header class="sticky top-0 z-50">
        <?php layout('r-1'); ?>
        <section class="listing-toolbar">
            <div class="mx-auto flex max-w-[96rem] flex-wrap items-center gap-3 px-5 py-3 sm:px-8 lg:px-10">
                <label class="input flex min-w-48 flex-1 items-center gap-2">
                    <svg class="h-[1em] opacity-50" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <g stroke-linejoin="round" width="14" height="14" stroke-linecap="round" stroke-width="2.5"
                            fill="none" stroke="currentColor">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="m21 21-4.3-4.3"></path>
                        </g>
                    </svg>
                    <input type="search" id="buscar-departamento" class="grow" placeholder="Colonia, calle o edificio"
                        aria-label="Buscar por colonia, calle o edificio" />
                </label>

                <select id="filtro-precio" class="select select-bordered select-sm w-40" aria-label="Filtrar por precio">
                    <option value="">Precio</option>
                    <option value="0-15000">Hasta $15,000</option>
                    <option value="15000-20000">$15,000 - $20,000</option>
                    <option value="20000-">Más de $20,000</option>
                </select>

                <select id="filtro-habitaciones" class="select select-bordered select-sm w-36" aria-label="Filtrar por recámaras">
                    <option value="">Recámaras</option>
                    <option value="1">1 recámara</option>
                    <option value="2">2 recámaras</option>
                    <option value="3">3+ recámaras</option>
                </select>

                <select id="filtro-banos" class="select select-bordered select-sm w-32" aria-label="Filtrar por baños">
                    <option value="">Baños</option>
                    <option value="1">1 baño</option>
                    <option value="2">2 baños</option>
                    <option value="3">3+ baños</option>
                </select>
            </div>
        </section>
    </header>

    <?php mostrar_alerta(); ?>

    <!-- Listado de departamentos -->
    <main>
        <div class="mx-auto max-w-[96rem] px-5 pb-10 pt-6 sm:px-8 lg:px-10">
            <p id="sin-resultados" class="py-16 text-center text-base-content/60 <?= $departamentos ? 'hidden' : '' ?>">
                No se encontraron departamentos disponibles.
            </p>

            <section class="department-grid grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5"
                aria-label="Departamentos disponibles">
                <?php foreach ($departamentos as $departamento): ?>
                    <?php
                    $nombre = $departamento['edificio'] . ' · ' . $departamento['nombre_numero'];
                    $banos = rtrim(rtrim(number_format((float) $departamento['banos'], 1), '0'), '.');
                    $textoBusqueda = mb_strtolower($nombre . ' ' . $departamento['direccion']);
                    ?>
                    <a href="./detalle_depa.php?id=<?= (int) $departamento['id'] ?>" class="block"
                        data-departamento
                        data-texto="<?= htmlspecialchars($textoBusqueda) ?>"
                        data-precio="<?= (float) $departamento['precio_renta'] ?>"
                        data-habitaciones="<?= (int) $departamento['habitaciones'] ?>"
                        data-banos="<?= (float) $departamento['banos'] ?>">
                        <article class="property-card card card-compact overflow-hidden">
                            <figure class="aspect-[1.65/1] w-full">
                                <?php if ($departamento['imagen']): ?>
                                    <img src="../<?= htmlspecialchars($departamento['imagen']) ?>" alt="Fotografía del departamento <?= htmlspecialchars($nombre) ?>" class="h-full w-full object-cover" loading="lazy">
                                <?php else: ?>
                                    <div class="flex h-full w-full items-center justify-center bg-base-200 text-sm text-base-content/50">Sin fotografía</div>
                                <?php endif; ?>
                            </figure>
                            <div class="card-body">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="min-w-0 truncate font-semibold leading-tight"><?= htmlspecialchars($nombre) ?></h2>
                                    <div class="flex shrink-0 items-center gap-2 text-xs text-base-content/70" aria-label="Características">
                                        <div class="tooltip" data-tip="Habitaciones <?= (int) $departamento['habitaciones'] ?>">
                                            <span class="inline-flex items-center gap-0.5"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4v16M2 8h20v12M2 13h20M6 8v5M22 17H2" /></svg><span><?= (int) $departamento['habitaciones'] ?></span></span>
                                        </div>
                                        <div class="tooltip" data-tip="Baños <?= $banos ?>">
                                            <span class="inline-flex items-center gap-0.5"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6 7.5 4.5a2.12 2.12 0 0 0-3 3L6 9M3 12h18v2a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6v-2ZM7 20v2M17 20v2" /></svg><span><?= $banos ?></span></span>
                                        </div>
                                        <div class="tooltip" data-tip="Piso <?= htmlspecialchars($departamento['piso']) ?>">
                                            <span class="inline-flex items-center gap-0.5"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5" /></svg><span><?= htmlspecialchars($departamento['piso']) ?></span></span>
                                        </div>
                                    </div>
                                </div>
                                <p class="flex items-center gap-1.5 truncate text-xs text-base-content/60"><svg xmlns="http://www.w3.org/2000/svg" class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" /><circle cx="12" cy="10" r="2.5" /></svg><span class="truncate"><?= htmlspecialchars($departamento['direccion']) ?></span></p>
                                <div class="mt-auto flex items-baseline justify-end gap-1">
                                    <span class="text-lg font-semibold leading-tight">$<?= number_format((float) $departamento['precio_renta']) ?></span>
                                    <span class="text-xs text-base-content/50">MXN / mes</span>
                                </div>
                            </div>
                        </article>
                    </a>
                <?php endforeach; ?>
            </section>
        </div>
    </main>

    <!-- Footer -->
    <footer class="app-footer footer footer-horizontal footer-center p-8">
        <nav class="grid grid-flow-col gap-4">
            <a class="link link-hover" href="../index.php">Inicio</a>
            <a class="link link-hover" href="./login.php">Acceder</a>
        </nav>
        <aside>
            <p>DepartamentosGPT · <?= date('Y') ?></p>
        </aside>
    </footer>

    <script src="../assets/js/filtros_departamentos.js"></script>
</body>

</html>
