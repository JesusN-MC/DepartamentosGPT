<?php
require_once __DIR__ . '/../components/head.php';
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/alertas.php';

// Carga el departamento en $departamento y sus imagenes en $imagenes
$pagina_si_no_existe = './departamentos.php';
require_once __DIR__ . '/../controllers/departamentos/detalle.php';

$titulo = $departamento['edificio'] . ' · ' . $departamento['nombre_numero'];
$banos = rtrim(rtrim(number_format((float) $departamento['banos'], 1), '0'), '.'); // 1.5 -> "1.5", 2.0 -> "2"

// Color de la etiqueta segun el estado
if ($departamento['estado'] === 'Disponible') {
    $clase_estado = 'badge-success';
} elseif ($departamento['estado'] === 'En renta') {
    $clase_estado = 'badge-info';
} else {
    $clase_estado = 'badge-warning';
}

encabezado($titulo, '../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-1');
    mostrar_alerta();
    ?>

    <!-- Detalle -->
    <main class="app-page">
        <div class="mx-auto max-w-6xl">
            <a href="./departamentos.php" class="btn btn-ghost btn-sm mb-4">‹ Volver</a>

            <div class="grid items-start gap-6 lg:grid-cols-5">

                <!-- Carrusel -->
                <div class="relative lg:col-span-3">
                    <div id="carrusel" class="carousel w-full overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-sm">
                        <?php if (!$imagenes): ?>
                            <div class="carousel-item w-full">
                                <div class="flex aspect-[4/3] w-full items-center justify-center text-base-content/50">Sin fotografías</div>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($imagenes as $i => $imagen): ?>
                            <div class="carousel-item w-full">
                                <img src="../<?= htmlspecialchars($imagen['ruta']) ?>"
                                    alt="Foto <?= $i + 1 ?> de <?= htmlspecialchars($titulo) ?>"
                                    class="aspect-[4/3] w-full object-cover" <?= $i > 0 ? 'loading="lazy"' : '' ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Flechas -->
                    <?php if (count($imagenes) > 1): ?>
                        <div class="absolute left-3 right-3 top-1/2 flex -translate-y-1/2 justify-between">
                            <button id="prev" class="tooltip inline-flex size-10 items-center justify-center text-base-content" data-tip="Foto anterior" aria-label="Foto anterior" title="Foto anterior">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m15 18-6-6 6-6" />
                                </svg>
                            </button>
                            <button id="next" class="tooltip inline-flex size-10 items-center justify-center text-base-content" data-tip="Foto siguiente" aria-label="Foto siguiente" title="Foto siguiente">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Información -->
                <div class="surface-card flex flex-col gap-5 p-5 sm:p-6 lg:col-span-2">
                    <span class="badge badge-soft <?= $clase_estado ?> w-fit"><?= htmlspecialchars($departamento['estado']) ?></span>

                    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl"><?= htmlspecialchars($titulo) ?></h1>

                    <p class="flex items-center gap-1.5 text-base-content/70">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                            <circle cx="12" cy="10" r="2.5" />
                        </svg>
                        <?= htmlspecialchars($departamento['direccion']) ?>
                    </p>

                    <!-- Precio y depósito -->
                    <div class="rounded-box bg-base-200 p-4">
                        <span class="text-3xl font-semibold tracking-tight">$<?= number_format((float) $departamento['precio_renta']) ?></span>
                        <span class="text-sm text-base-content/60">MXN / mes</span>
                        <p class="text-sm text-base-content/60">
                            Depósito: $<?= number_format((float) $departamento['deposito']) ?> MXN
                        </p>
                    </div>

                    <!-- Características -->
                    <div class="flex flex-wrap gap-2">
                        <div class="badge badge-soft"><?= (int) $departamento['habitaciones'] ?> recámaras</div>
                        <div class="badge badge-soft"><?= $banos ?> baños</div>
                        <div class="badge badge-soft">Piso <?= htmlspecialchars($departamento['piso']) ?></div>
                    </div>

                    <?php if (!empty($departamento['descripcion'])): ?>
                        <p class="text-base-content/80"><?= nl2br(htmlspecialchars($departamento['descripcion'])) ?></p>
                    <?php endif; ?>
                    <p class="text-sm text-base-content/60">
                        Contacto: <span
                            class="font-medium text-base-content"><?= htmlspecialchars($departamento['contacto']) ?></span>
                    </p>
                </div>
            </div>
        </div>
    </main>
    <!-- Footer -->
    <footer class="app-footer footer footer-horizontal footer-center p-8">
        <nav class="grid grid-flow-col gap-4">
            <a class="link link-hover" href="../index.php">Inicio</a>
            <a class="link link-hover" href="./departamentos.php">Departamentos</a>
        </nav>
        <aside>
            <p>DepartamentosGPT · <?= date('Y') ?></p>
        </aside>
    </footer>

    <script src="../assets/js/carrusel_departamento.js"></script>
</body>

</html>
