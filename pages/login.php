<?php
require_once __DIR__ . '/../components/head.php';
require_once __DIR__ . '/../components/navbar.php';
require_once __DIR__ . '/../components/alertas.php';

encabezado('Acceder', '../', true);
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
        layout('auth-l');
        mostrar_alerta();
    ?>

    <!-- Login -->
    <main class="flex h-[90vh] flex-col bg-base-200">
        <form action="../controllers/auth/iniciar_sesion.php" method="POST" class="flex flex-1 flex-col">
            <div class="carousel carousel-horizontal carousel-start w-full scroll-smooth">
                <section id="auth-email" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">
                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">
                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">
                                    ¿Cuál es tu correo electrónico?
                                </h1>

                                <p class="max-w-xl text-base leading-7 text-base-content/60">
                                    Escribe el correo que utilizas para acceder a tu cuenta.
                                </p>
                            </div>

                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="email">
                                    Correo electrónico
                                </label>

                                <input type="email" id="email" name="correo" class="input input-lg w-full"
                                    placeholder="nombre@ejemplo.com" autocomplete="email" maxlength="254" required />
                            </fieldset>

                            <div class="flex w-full max-w-xl flex-col gap-3">
                                <div class="aura aura-silver">
                                    <a href="#auth-password" class="btn btn-primary btn-lg w-full">
                                        Continuar
                                    </a>
                                </div>

                                <div class="divider my-1 text-sm text-base-content/50">
                                    O
                                </div>

                                <div id="g_id_onload"
                                    data-client_id="732337287639-4fqm76qrdgmnlhc3epu89q6um7gesun5.apps.googleusercontent.com"
                                    data-login_uri="http://localhost/proyecto_departamentos/controllers/validar_login.php"
                                    data-auto_prompt="false" data-callback="onSignIn">
                                </div>

                                <div class="g_id_signin flex justify-center" data-type="standard" data-size="large"
                                    data-theme="outline" data-text="sign_in_with" data-shape="rectangular"
                                    data-logo_alignment="left">
                                </div>
                            </div>

                        </div>
                    </div>
                </section>
                <section id="auth-password" class="carousel-item w-full shrink-0">
                    <div class="mx-auto flex min-h-[80vh] w-full max-w-5xl flex-col px-6 pb-8">

                        <div class="mx-auto flex w-full max-w-[460px] flex-1 flex-col justify-center gap-8 py-12">

                            <div class="space-y-4">
                                <h1 class="text-4xl tracking-tight sm:text-6xl">
                                    Nos alegramos de verte de nuevo
                                </h1>

                                <p class="max-w-xl text-base leading-7 text-base-content/60">
                                    Introduce tu contraseña para acceder a tu cuenta.
                                </p>
                            </div>

                            <fieldset class="fieldset w-full max-w-xl gap-2">
                                <label class="label" for="password">
                                    Contraseña
                                </label>

                                <input type="password" id="password" name="contrasena" class="input input-lg w-full"
                                    placeholder="Ingresa tu contraseña" autocomplete="current-password" required />
                            </fieldset>

                            <div class="flex w-full max-w-xl flex-col gap-3">

                                <div class="aura aura-silver">
                                    <button type="submit" class="btn btn-primary btn-lg w-full">
                                        Acceder
                                    </button>
                                </div>

                                <div class="divider my-1 text-sm text-base-content/50">
                                    O
                                </div>

                                <a href="#auth-email" class="btn btn-secondary btn-lg w-full">
                                    Regresar
                                </a>

                            </div>

                        </div>
                    </div>
                </section>
            </div>
        </form>

        <div id="loading" class="hidden">
            <div class="fixed w-[100vw] h-[100vh] top-0 left-0 z-50 flex items-end justify-end bg-gray-900/50 p-4">
                <div role="alert" class="alert alert-vertical sm:alert-horizontal w-full max-w-[400px]">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        class="stroke-current text-info h-6 w-6 shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <h3 class="font-bold">Iniciando sesión...</h3>
                        <div class="text-xs">Por favor, espera un momento.</div>
                    </div>
                </div>
            </div>
        </div>

    </main>
    <script src="../assets/js/auth.js"></script>
</body>

</html>