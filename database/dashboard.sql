-- ---------------------------------------------------------------
-- Modulo dashboard (arrendador y administrador)
-- Ejecutar despues de contratos.sql y pagos.sql. Se puede volver a ejecutar sin problema.
-- Todo se calcula al consultar; el dashboard no guarda nada.
-- Estado de un departamento: En renta (contrato vigente), En Mantenimiento
-- (mantenimiento pendiente, programado o en proceso) o Disponible.
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- 1. Cifras generales (una sola fila)
DROP PROCEDURE IF EXISTS consultar_resumen$$
CREATE PROCEDURE consultar_resumen(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    DECLARE v_periodo CHAR(7);

    CALL validar_rol(p_id_usuario_sesion, 2);
    CALL actualizar_estados_contratos();

    SET v_periodo = DATE_FORMAT(CURDATE(), '%Y-%m');

    SELECT
        -- Departamentos por estado
        (SELECT COUNT(*) FROM departamentos) AS departamentos_total,
        (SELECT COUNT(*) FROM departamentos d
            WHERE EXISTS (SELECT 1 FROM contratos c WHERE c.id_departamento = d.id AND c.estado = 'vigente')
        ) AS departamentos_en_renta,
        (SELECT COUNT(*) FROM departamentos d
            WHERE NOT EXISTS (SELECT 1 FROM contratos c WHERE c.id_departamento = d.id AND c.estado = 'vigente')
                AND EXISTS (SELECT 1 FROM mantenimientos m WHERE m.id_departamento = d.id
                    AND m.estado IN ('pendiente', 'programado', 'en_proceso'))
        ) AS departamentos_en_mantenimiento,
        (SELECT COUNT(*) FROM departamentos d
            WHERE NOT EXISTS (SELECT 1 FROM contratos c WHERE c.id_departamento = d.id AND c.estado = 'vigente')
                AND NOT EXISTS (SELECT 1 FROM mantenimientos m WHERE m.id_departamento = d.id
                    AND m.estado IN ('pendiente', 'programado', 'en_proceso'))
        ) AS departamentos_disponibles,

        -- Contratos por estado
        (SELECT COUNT(*) FROM contratos WHERE estado = 'vigente') AS contratos_vigentes,
        (SELECT COUNT(*) FROM contratos WHERE estado = 'pendiente_firma') AS contratos_pendientes_firma,
        (SELECT COUNT(*) FROM contratos WHERE estado = 'borrador') AS contratos_borradores,
        (SELECT COUNT(*) FROM contratos WHERE estado = 'vencido') AS contratos_vencidos,
        (SELECT COUNT(*) FROM contratos
            WHERE estado = 'vigente'
                AND fecha_salida BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ) AS vencimientos_proximos,

        -- Rentas del mes actual (contratos vigentes, vencidos o terminados)
        (SELECT COUNT(*) FROM rentas r
            INNER JOIN contratos c ON c.id = r.id_contrato
            WHERE r.periodo = v_periodo AND c.estado IN ('vigente', 'vencido', 'terminado')
        ) AS rentas_mes_total,
        (SELECT COUNT(*) FROM rentas r
            INNER JOIN contratos c ON c.id = r.id_contrato
            WHERE r.periodo = v_periodo AND c.estado IN ('vigente', 'vencido', 'terminado')
                AND r.estado = 'completado'
        ) AS rentas_mes_aprobadas,
        (SELECT COUNT(*) FROM rentas r
            INNER JOIN contratos c ON c.id = r.id_contrato
            WHERE r.periodo = v_periodo AND c.estado IN ('vigente', 'vencido', 'terminado')
                AND r.estado <> 'completado'
                AND EXISTS (SELECT 1 FROM pagos p WHERE p.id_renta = r.id AND p.estado = 'pendiente')
        ) AS rentas_mes_pendientes,
        (SELECT COUNT(*) FROM rentas r
            INNER JOIN contratos c ON c.id = r.id_contrato
            WHERE r.periodo = v_periodo AND c.estado IN ('vigente', 'vencido', 'terminado')
                AND r.estado <> 'completado'
                AND (SELECT p.estado FROM pagos p WHERE p.id_renta = r.id ORDER BY p.id DESC LIMIT 1) = 'rechazado'
        ) AS rentas_mes_rechazadas,

        -- Pendientes de atencion
        (SELECT COUNT(*) FROM pagos WHERE estado = 'pendiente') AS pagos_por_revisar,
        (SELECT COUNT(*) FROM mantenimientos
            WHERE estado IN ('pendiente', 'programado', 'en_proceso')
        ) AS mantenimientos_abiertos;
END$$


-- 2. Contratos vigentes que terminan en los proximos 30 dias
DROP PROCEDURE IF EXISTS consultar_proximos_vencimientos$$
CREATE PROCEDURE consultar_proximos_vencimientos(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        c.id,
        COALESCE(u.nombre, u.correo) AS inquilino,
        CONCAT(d.edificio, ' · ', d.nombre_numero) AS departamento,
        c.fecha_salida
    FROM contratos c
    INNER JOIN departamentos d ON d.id = c.id_departamento
    INNER JOIN usuarios u ON u.id = c.id_inquilino
    WHERE c.estado = 'vigente'
        AND c.fecha_salida BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY c.fecha_salida, c.id
    LIMIT 5;
END$$


-- 3. Ultimos pagos registrados
DROP PROCEDURE IF EXISTS consultar_pagos_recientes$$
CREATE PROCEDURE consultar_pagos_recientes(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        p.id,
        COALESCE(u.nombre, u.correo) AS inquilino,
        CONCAT(d.edificio, ' · ', d.nombre_numero) AS departamento,
        r.periodo,
        p.monto,
        p.estado
    FROM pagos p
    INNER JOIN rentas r ON r.id = p.id_renta
    INNER JOIN contratos c ON c.id = r.id_contrato
    INNER JOIN departamentos d ON d.id = c.id_departamento
    INNER JOIN usuarios u ON u.id = c.id_inquilino
    ORDER BY p.fecha_registro DESC, p.id DESC
    LIMIT 5;
END$$


-- 4. Mantenimientos que requieren seguimiento (pendientes, programados o en proceso)
DROP PROCEDURE IF EXISTS consultar_mantenimientos_abiertos$$
CREATE PROCEDURE consultar_mantenimientos_abiertos(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        m.id,
        m.titulo,
        CONCAT(d.edificio, ' · ', d.nombre_numero) AS departamento,
        m.estado
    FROM mantenimientos m
    INNER JOIN departamentos d ON d.id = m.id_departamento
    WHERE m.estado IN ('pendiente', 'programado', 'en_proceso')
    ORDER BY m.fecha_reporte DESC, m.id DESC
    LIMIT 5;
END$$

DELIMITER ;
