-- ---------------------------------------------------------------
-- Modulo contratos del cliente (inquilino)
-- Ejecutar despues de contratos.sql y pagos.sql. Se puede volver a ejecutar sin problema.
-- Todos los procedimientos filtran por id_inquilino = usuario de la sesion:
-- un cliente solo ve sus propios contratos. Los borradores no se muestran.
-- Las observaciones internas del contrato y los costos de mantenimiento no se devuelven.
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- 1. Consultar los contratos del usuario de la sesion
DROP PROCEDURE IF EXISTS consultar_mis_contratos$$
CREATE PROCEDURE consultar_mis_contratos(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 1);
    CALL actualizar_estados_contratos();

    SELECT
        c.id,
        c.folio,
        CONCAT(d.edificio, ' · ', d.nombre_numero) AS departamento,
        c.fecha_inicio,
        c.fecha_salida,
        c.renta_mensual,
        c.estado
    FROM contratos c
    INNER JOIN departamentos d ON d.id = c.id_departamento
    WHERE c.id_inquilino = p_id_usuario_sesion
        AND c.estado <> 'borrador'
    ORDER BY c.fecha_registro DESC, c.id DESC;
END$$


-- 2. Buscar un contrato del usuario de la sesion
DROP PROCEDURE IF EXISTS buscar_mi_contrato$$
CREATE PROCEDURE buscar_mi_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 1);
    CALL actualizar_estados_contratos();

    SELECT
        c.id,
        c.folio,
        c.id_departamento,
        c.fecha_inicio,
        c.cantidad_meses,
        c.fecha_salida,
        c.renta_mensual,
        c.dia_pago,
        c.deposito,
        c.fecha_firma,
        c.estado,
        c.ruta_archivo,
        d.edificio,
        d.nombre_numero,
        u.nombre AS nombre_inquilino,
        u.correo AS correo_inquilino,
        (SELECT COUNT(*) FROM rentas r WHERE r.id_contrato = c.id) AS rentas_total,
        IF(c.estado = 'cancelado', 0,
            (SELECT COUNT(*) FROM rentas r WHERE r.id_contrato = c.id AND r.estado <> 'completado')
        ) AS rentas_pendientes
    FROM contratos c
    INNER JOIN departamentos d ON d.id = c.id_departamento
    INNER JOIN usuarios u ON u.id = c.id_inquilino
    WHERE c.id = p_id
        AND c.id_inquilino = p_id_usuario_sesion
        AND c.estado <> 'borrador'
    LIMIT 1;
END$$


-- 3. Consultar las rentas de un contrato del usuario de la sesion
--    Misma regla que consultar_rentas_contrato: pendiente con el dia de pago pasado = "vencido",
--    salvo en contratos cancelados.
DROP PROCEDURE IF EXISTS consultar_mis_rentas$$
CREATE PROCEDURE consultar_mis_rentas(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_contrato INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 1);

    SELECT
        t.id,
        t.numero_renta,
        t.periodo,
        t.fecha_limite,
        t.importe,
        t.estado_contrato,
        CASE
            WHEN t.estado_registrado = 'pendiente' AND t.estado_contrato <> 'cancelado'
                AND CURDATE() > t.fecha_limite THEN 'vencido'
            ELSE t.estado_registrado
        END AS estado,
        t.id_pago,
        t.estado_pago,
        t.observaciones_pago
    FROM (
        SELECT
            r.id,
            r.numero_renta,
            r.periodo,
            r.estado AS estado_registrado,
            c.renta_mensual AS importe,
            c.estado AS estado_contrato,
            DATE_ADD(
                STR_TO_DATE(CONCAT(r.periodo, '-01'), '%Y-%m-%d'),
                INTERVAL LEAST(
                    c.dia_pago,
                    DAY(LAST_DAY(STR_TO_DATE(CONCAT(r.periodo, '-01'), '%Y-%m-%d')))
                ) - 1 DAY
            ) AS fecha_limite,
            p.id AS id_pago,
            p.estado AS estado_pago,
            p.observaciones AS observaciones_pago
        FROM rentas r
        INNER JOIN contratos c ON c.id = r.id_contrato
        LEFT JOIN pagos p ON p.id = (
            SELECT MAX(p2.id) FROM pagos p2 WHERE p2.id_renta = r.id
        )
        WHERE r.id_contrato = p_id_contrato
            AND c.id_inquilino = p_id_usuario_sesion
            AND c.estado <> 'borrador'
    ) t
    ORDER BY t.numero_renta;
END$$


-- 4. Consultar los mantenimientos del departamento reportados durante la vigencia del contrato
--    (sin costo ni observaciones internas)
DROP PROCEDURE IF EXISTS consultar_mis_mantenimientos$$
CREATE PROCEDURE consultar_mis_mantenimientos(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_contrato INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 1);

    SELECT
        m.id,
        m.titulo,
        m.descripcion,
        m.fecha_reporte,
        m.estado,
        m.responsable
    FROM contratos c
    INNER JOIN mantenimientos m ON m.id_departamento = c.id_departamento
    WHERE c.id = p_id_contrato
        AND c.id_inquilino = p_id_usuario_sesion
        AND c.estado <> 'borrador'
        AND DATE(m.fecha_reporte) BETWEEN c.fecha_inicio AND c.fecha_salida
    ORDER BY m.fecha_reporte DESC, m.id DESC;
END$$

DELIMITER ;
