<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/formulario_contrato.php';
require_once __DIR__ . '/../../components/estado_contrato.php';

// Solo arrendador (rol 2) y administrador (rol 3)
exigir_rol(2, '../../');

// Carga el contrato en $contrato
$pagina_si_no_existe = './gestion_contratos.php';
require_once __DIR__ . '/../../controllers/contratos/detalle.php';

// Un contrato cancelado ya no se edita
if ($contrato['estado'] === 'cancelado') {
    guardar_alerta('error', 'Un contrato cancelado no se puede editar.');
    header('Location: ./detalle_contrato_gestion.php?id=' . (int) $contrato['id']);
    exit;
}

// Carga los departamentos en $departamentos y los inquilinos en $inquilinos
require_once __DIR__ . '/../../controllers/contratos/opciones.php';

// Si el inquilino actual ya no es un cliente activo, no aparece en la lista: se agrega para no perderlo
$ids_inquilinos = array_column($inquilinos, 'id');

if (!in_array($contrato['id_inquilino'], $ids_inquilinos)) {
    $inquilinos[] = [
        'id' => $contrato['id_inquilino'],
        'nombre' => $contrato['nombre_inquilino'],
        'correo' => $contrato['correo_inquilino'],
    ];
}

$estados = [];

foreach (['borrador', 'pendiente_firma', 'vigente', 'vencido', 'terminado'] as $estado) {
    $estados[$estado] = etiqueta_estado_contrato($estado);
}

encabezado('Actualizar contrato', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>

    <main class="flex min-h-[90vh] flex-col bg-base-200">
        <?php
        formulario_contrato(
            '../../controllers/contratos/actualizar.php',
            './detalle_contrato_gestion.php?id=' . (int) $contrato['id'],
            $contrato,
            $departamentos,
            $inquilinos,
            $estados,
            $contrato['folio'],
            'Guardar cambios'
        );
        ?>
    </main>

    <script src="../../assets/js/selector_buscador.js"></script>
    <script src="../../assets/js/formulario_contrato.js"></script>
</body>

</html>
