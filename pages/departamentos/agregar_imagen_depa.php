<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el departamento en $departamento
$pagina_si_no_existe = './gestion_departamentos.php';
require_once __DIR__ . '/../../controllers/departamentos/detalle.php';

$pagina_detalle = './detalle_depa_gestion.php?id=' . (int) $departamento['id'];

encabezado('Agregar imagen', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[90vh] flex-col bg-base-200">
        <form action="../../controllers/departamentos/agregar_imagen.php" class="flex flex-1 flex-col" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id_departamento" value="<?= (int) $departamento['id'] ?>">
            <div class="carousel carousel-horizontal carousel-start w-full scroll-smooth">
                <section id="imagen-paso-1" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <a href="<?= $pagina_detalle ?>" class="link link-hover text-sm">← Detalle del departamento</a>
                                <span class="badge badge-ghost"><?= htmlspecialchars($departamento['edificio']) ?> · Departamento <?= htmlspecialchars($departamento['nombre_numero']) ?></span>
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Qué imagen deseas agregar?</h1>
                                <p class="text-base leading-7 text-base-content/60">Este dato se registra en el departamento seleccionado.</p>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="imagen">Archivo de imagen</label>
                                <input id="imagen" class="file-input file-input-lg w-full" type="file" name="imagen" accept="image/jpeg,image/png,image/webp" required>
                                <p class="text-sm text-base-content/60">JPG, PNG o WEBP de máximo 2 MB.</p>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><button type="submit" class="btn btn-primary btn-lg w-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="18" height="18" x="3" y="3" rx="2" />
                                        <circle cx="9" cy="9" r="2" />
                                        <path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L9 18M12 12v6m-3-3h6" />
                                    </svg>
                                    Agregar imagen
                                </button></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="<?= $pagina_detalle ?>" class="btn btn-secondary btn-lg w-full">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </main>
</body>

</html>
