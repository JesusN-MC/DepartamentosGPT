<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/formulario_contrato.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga los departamentos en $departamentos, los inquilinos en $inquilinos y el folio en $siguiente_folio
require_once __DIR__ . '/../../controllers/contratos/opciones.php';

encabezado('Crear contrato', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[90vh] flex-col bg-base-200">
        <?php
        formulario_contrato(
            '../../controllers/contratos/guardar.php',
            './gestion_contratos.php',
            [],
            $departamentos,
            $inquilinos,
            ['borrador' => 'Borrador', 'pendiente_firma' => 'Pendiente de firma', 'vigente' => 'Vigente'],
            $siguiente_folio,
            'Guardar contrato'
        );
        ?>
    </main>

    <script src="../../assets/js/selector_buscador.js"></script>
    <script src="../../assets/js/formulario_contrato.js"></script>
</body>

</html>
