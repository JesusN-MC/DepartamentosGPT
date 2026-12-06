<?php
// Se incluye desde pages/dashboard.php.
// Deja las cifras en $resumen y las listas en $vencimientos, $pagos_recientes y $mantenimientos_abiertos.
// Si algo falla, la pagina se muestra con ceros y listas vacias.
require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';

$resumen = [
    'departamentos_total' => 0,
    'departamentos_en_renta' => 0,
    'departamentos_en_mantenimiento' => 0,
    'departamentos_disponibles' => 0,
    'contratos_vigentes' => 0,
    'contratos_pendientes_firma' => 0,
    'contratos_borradores' => 0,
    'contratos_vencidos' => 0,
    'vencimientos_proximos' => 0,
    'rentas_mes_total' => 0,
    'rentas_mes_aprobadas' => 0,
    'rentas_mes_pendientes' => 0,
    'rentas_mes_rechazadas' => 0,
    'pagos_por_revisar' => 0,
    'mantenimientos_abiertos' => 0,
];
$vencimientos = [];
$pagos_recientes = [];
$mantenimientos_abiertos = [];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $idUsuarioSesion = $_SESSION['id'];

    $sql_consultarResumen = 'CALL consultar_resumen(:id_sesion)';
    $stmt = $conn->prepare($sql_consultarResumen);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->execute();
    $resumen = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    $sql_consultarVencimientos = 'CALL consultar_proximos_vencimientos(:id_sesion)';
    $stmt_vencimientos = $conn->prepare($sql_consultarVencimientos);
    $stmt_vencimientos->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_vencimientos->execute();
    $vencimientos = $stmt_vencimientos->fetchAll(PDO::FETCH_ASSOC);
    $stmt_vencimientos->closeCursor();

    $sql_consultarPagosRecientes = 'CALL consultar_pagos_recientes(:id_sesion)';
    $stmt_pagos = $conn->prepare($sql_consultarPagosRecientes);
    $stmt_pagos->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_pagos->execute();
    $pagos_recientes = $stmt_pagos->fetchAll(PDO::FETCH_ASSOC);
    $stmt_pagos->closeCursor();

    $sql_consultarMantenimientosAbiertos = 'CALL consultar_mantenimientos_abiertos(:id_sesion)';
    $stmt_mantenimientos = $conn->prepare($sql_consultarMantenimientosAbiertos);
    $stmt_mantenimientos->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_mantenimientos->execute();
    $mantenimientos_abiertos = $stmt_mantenimientos->fetchAll(PDO::FETCH_ASSOC);
    $stmt_mantenimientos->closeCursor();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
}
