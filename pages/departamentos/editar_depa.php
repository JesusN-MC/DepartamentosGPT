<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/formulario_departamento.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el departamento en $departamento
$pagina_si_no_existe = './gestion_departamentos.php';
require_once __DIR__ . '/../../controllers/departamentos/detalle.php';

encabezado('Editar departamento', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[90vh] flex-col bg-base-200">
        <?php
        formulario_departamento(
            '../../controllers/departamentos/actualizar.php',
            './detalle_depa_gestion.php?id=' . (int) $departamento['id'],
            $departamento,
            'Guardar cambios'
        );
        ?>
    </main>
</body>

</html>
