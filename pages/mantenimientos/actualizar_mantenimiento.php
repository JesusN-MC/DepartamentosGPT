<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el mantenimiento en $mantenimiento y su departamento en $departamento
$pagina_si_no_existe = '../departamentos/gestion_departamentos.php';
require_once __DIR__ . '/../../controllers/mantenimientos/detalle.php';

$pagina_detalle = '../departamentos/detalle_depa_gestion.php?id=' . (int) $departamento['id'];

// Convierte una fecha de la base de datos al formato del input datetime-local
function fecha_para_input($fecha): string
{
    return $fecha ? date('Y-m-d\TH:i', strtotime($fecha)) : '';
}

encabezado('Actualizar mantenimiento', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[90vh] flex-col bg-base-200">
        <form action="../../controllers/mantenimientos/actualizar.php" method="post" class="flex flex-1 flex-col">
            <input type="hidden" name="id" value="<?= (int) $mantenimiento['id'] ?>">
            <input type="hidden" name="id_departamento" value="<?= (int) $departamento['id'] ?>">
            <div class="carousel carousel-horizontal carousel-start w-full scroll-smooth">
                <section id="actualiza-paso-1" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <a href="<?= $pagina_detalle ?>" class="link link-hover text-sm">← Detalle del departamento</a>
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Qué mantenimiento se está actualizando?</h1>
                                <p class="text-base leading-7 text-base-content/60"><?= htmlspecialchars($departamento['edificio']) ?> · Departamento <?= htmlspecialchars($departamento['nombre_numero']) ?>.</p>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="titulo">Título</label>
                                <input id="titulo" class="input input-lg w-full" name="titulo" maxlength="150" value="<?= htmlspecialchars($mantenimiento['titulo']) ?>" required>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-2" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="<?= $pagina_detalle ?>" class="btn btn-secondary btn-lg w-full">Cancelar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-2" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuál es su estado?</h1>
                                <p class="text-base leading-7 text-base-content/60">Selecciona el estado actual del reporte.</p>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="estado">Estado</label>
                                <select id="estado" class="select select-lg w-full" name="estado" required>
                                    <option value="pendiente"<?= $mantenimiento['estado'] === 'pendiente' ? ' selected' : '' ?>>Pendiente</option>
                                    <option value="programado"<?= $mantenimiento['estado'] === 'programado' ? ' selected' : '' ?>>Programado</option>
                                    <option value="en_proceso"<?= $mantenimiento['estado'] === 'en_proceso' ? ' selected' : '' ?>>En proceso</option>
                                    <option value="finalizado"<?= $mantenimiento['estado'] === 'finalizado' ? ' selected' : '' ?>>Finalizado</option>
                                    <option value="cancelado"<?= $mantenimiento['estado'] === 'cancelado' ? ' selected' : '' ?>>Cancelado</option>
                                </select>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-3" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-1" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-3" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuándo se reportó?</h1>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="fecha_reporte">Fecha del reporte</label>
                                <input id="fecha_reporte" class="input input-lg w-full" type="datetime-local" name="fecha_reporte" value="<?= fecha_para_input($mantenimiento['fecha_reporte']) ?>" required>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-4" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-2" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-4" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Quién es el responsable?</h1>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="responsable">Responsable</label>
                                <input id="responsable" class="input input-lg w-full" name="responsable" maxlength="150" value="<?= htmlspecialchars($mantenimiento['responsable'] ?? '') ?>">
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-5" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-3" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-5" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuándo comenzó el trabajo?</h1>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="fecha_inicio">Fecha de inicio</label>
                                <input id="fecha_inicio" class="input input-lg w-full" type="datetime-local" name="fecha_inicio" value="<?= fecha_para_input($mantenimiento['fecha_inicio']) ?>">
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-6" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-4" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-6" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuándo terminó el trabajo?</h1>
                                <p class="text-base leading-7 text-base-content/60">Déjalo vacío si continúa en proceso.</p>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="fecha_finalizacion">Fecha de finalización</label>
                                <input id="fecha_finalizacion" class="input input-lg w-full" type="datetime-local" name="fecha_finalizacion" value="<?= fecha_para_input($mantenimiento['fecha_finalizacion']) ?>">
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-7" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-5" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-7" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Cuál fue el costo?</h1>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="costo">Costo</label>
                                <input id="costo" class="input input-lg w-full" type="number" name="costo" min="0" step="0.01" value="<?= htmlspecialchars((string) ($mantenimiento['costo'] ?? '')) ?>">
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-8" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-6" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-8" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">Describe el mantenimiento</h1>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="descripcion">Descripción</label>
                                <textarea id="descripcion" class="textarea textarea-lg w-full" name="descripcion" rows="4"><?= htmlspecialchars($mantenimiento['descripcion']) ?></textarea>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><a href="#actualiza-paso-9" class="btn btn-primary btn-lg w-full">Continuar</a></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-7" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
                <section id="actualiza-paso-9" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">¿Deseas agregar observaciones?</h1>
                                <p class="text-base leading-7 text-base-content/60">Este campo es opcional.</p>
                            </div>
                            <fieldset class="fieldset w-full gap-2">
                                <label class="label" for="observaciones">Observaciones</label>
                                <textarea id="observaciones" class="textarea textarea-lg w-full" name="observaciones" rows="4"><?= htmlspecialchars($mantenimiento['observaciones'] ?? '') ?></textarea>
                            </fieldset>
                            <div class="flex w-full flex-col gap-3">
                                <div class="aura aura-silver"><button type="submit" class="btn btn-primary btn-lg w-full">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12l4 4L19 6" />
                                    </svg>
                                    Guardar cambios
                                </button></div>
                                <div class="divider my-1 text-sm text-base-content/50">O</div>
                                <a href="#actualiza-paso-8" class="btn btn-secondary btn-lg w-full">Regresar</a>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </main>
</body>

</html>
