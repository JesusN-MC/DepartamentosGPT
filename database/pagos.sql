-- ---------------------------------------------------------------
-- Modulo pagos de renta (cliente, arrendador y administrador)
-- Ejecutar despues de schema.sql, departamentos.sql, mantenimientos.sql y contratos.sql.
-- Se puede volver a ejecutar sin problema.
-- Reglas:
--   * El cliente solo paga por transferencia y su pago queda "pendiente" hasta que se revisa.
--   * El arrendador registra efectivo o transferencia y su pago queda "aprobado" directamente.
--   * Una renta solo admite un pago pendiente o aprobado a la vez, por el importe completo.
--   * Un contrato vigente cuya fecha de salida ya paso pasa a "vencido" (con rentas sin pagar)
--     o a "terminado" (todo pagado). Lo hace actualizar_estados_contratos.
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- 1. Pasar a "vencido" o "terminado" los contratos cuya fecha de salida ya paso.
--    Solo lo usan otros procedimientos. Un contrato cancelado nunca cambia.
DROP PROCEDURE IF EXISTS actualizar_estados_contratos$$
CREATE PROCEDURE actualizar_estados_contratos()
BEGIN
    UPDATE contratos
    SET estado = 'vencido'
    WHERE estado = 'vigente'
        AND fecha_salida < CURDATE()
        AND EXISTS (
            SELECT 1 FROM rentas r
            WHERE r.id_contrato = contratos.id AND r.estado <> 'completado'
        );

    UPDATE contratos
    SET estado = 'terminado'
    WHERE estado IN ('vigente', 'vencido')
        AND fecha_salida < CURDATE()
        AND NOT EXISTS (
            SELECT 1 FROM rentas r
            WHERE r.id_contrato = contratos.id AND r.estado <> 'completado'
        );
END$$


-- 2. Validar que una renta se pueda pagar. Solo lo usan otros procedimientos
--    (se llama con la renta ya bloqueada dentro de una transaccion).
DROP PROCEDURE IF EXISTS validar_renta_pagable$$
CREATE PROCEDURE validar_renta_pagable(
    IN p_id_renta INT UNSIGNED,
    IN p_fecha_pago DATE,
    IN p_monto DECIMAL(10,2) UNSIGNED
)
BEGIN
    DECLARE v_estado_renta VARCHAR(20) DEFAULT NULL;
    DECLARE v_estado_contrato VARCHAR(20) DEFAULT NULL;
    DECLARE v_renta_mensual DECIMAL(10,2) UNSIGNED DEFAULT NULL;

    SELECT r.estado, c.estado, c.renta_mensual
    INTO v_estado_renta, v_estado_contrato, v_renta_mensual
    FROM rentas r
    INNER JOIN contratos c ON c.id = r.id_contrato
    WHERE r.id = p_id_renta;

    IF v_estado_renta IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La renta no existe.';
    END IF;

    IF v_estado_contrato NOT IN ('vigente', 'vencido') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se pueden registrar pagos en contratos vigentes o vencidos.';
    END IF;

    IF v_estado_renta = 'completado' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Esta renta ya está pagada.';
    END IF;

    IF p_fecha_pago IS NULL OR p_fecha_pago > CURDATE() THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La fecha de pago no puede ser futura.';
    END IF;

    IF p_monto IS NULL OR p_monto <> v_renta_mensual THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El monto debe ser la renta completa. No se permiten pagos parciales.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM pagos
        WHERE id_renta = p_id_renta AND estado IN ('pendiente', 'aprobado')
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Esta renta ya tiene un pago pendiente de revisión o aprobado.';
    END IF;
END$$


-- 3. Buscar una renta con su contrato y su ultimo pago (para los formularios de pago)
--    Un cliente solo ve rentas de sus propios contratos.
DROP PROCEDURE IF EXISTS buscar_renta$$
CREATE PROCEDURE buscar_renta(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_renta INT UNSIGNED
)
BEGIN
    DECLARE v_rol INT DEFAULT NULL;

    CALL validar_rol(p_id_usuario_sesion, 1);
    CALL actualizar_estados_contratos();

    SELECT rol INTO v_rol FROM usuarios WHERE id = p_id_usuario_sesion;

    SELECT
        r.id,
        r.numero_renta,
        r.periodo,
        r.estado,
        c.id AS id_contrato,
        c.folio,
        c.estado AS estado_contrato,
        c.renta_mensual AS importe,
        d.edificio,
        d.nombre_numero,
        p.estado AS estado_pago,
        p.observaciones AS observaciones_pago
    FROM rentas r
    INNER JOIN contratos c ON c.id = r.id_contrato
    INNER JOIN departamentos d ON d.id = c.id_departamento
    LEFT JOIN pagos p ON p.id = (
        SELECT MAX(p2.id) FROM pagos p2 WHERE p2.id_renta = r.id
    )
    WHERE r.id = p_id_renta
        AND (v_rol >= 2 OR c.id_inquilino = p_id_usuario_sesion)
    LIMIT 1;
END$$


-- 4. Registrar un pago del cliente: solo transferencia, queda pendiente de revision.
--    La renta debe pertenecer a un contrato del usuario de la sesion.
DROP PROCEDURE IF EXISTS registrar_pago$$
CREATE PROCEDURE registrar_pago(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_renta INT UNSIGNED,
    IN p_fecha_pago DATE,
    IN p_monto DECIMAL(10,2) UNSIGNED,
    IN p_referencia VARCHAR(100),
    IN p_comprobante VARCHAR(500)
)
BEGIN
    DECLARE v_id_inquilino INT UNSIGNED DEFAULT NULL;
    DECLARE v_id_contrato INT UNSIGNED DEFAULT NULL;
    DECLARE v_bloqueo INT UNSIGNED DEFAULT NULL;
    DECLARE v_id_pago INT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    CALL validar_rol(p_id_usuario_sesion, 1);

    SELECT c.id, c.id_inquilino
    INTO v_id_contrato, v_id_inquilino
    FROM rentas r
    INNER JOIN contratos c ON c.id = r.id_contrato
    WHERE r.id = p_id_renta;

    IF v_id_inquilino IS NULL OR v_id_inquilino <> p_id_usuario_sesion THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La renta no existe o no pertenece a tus contratos.';
    END IF;

    IF p_referencia IS NULL OR TRIM(p_referencia) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Escribe la referencia de la transferencia.';
    END IF;

    IF p_comprobante IS NULL OR TRIM(p_comprobante) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Adjunta el comprobante de la transferencia.';
    END IF;

    CALL actualizar_estados_contratos();

    START TRANSACTION;

    -- Bloquea la renta para que dos pagos simultaneos no pasen la validacion a la vez
    SELECT id INTO v_bloqueo FROM rentas WHERE id = p_id_renta FOR UPDATE;

    CALL validar_renta_pagable(p_id_renta, p_fecha_pago, p_monto);

    INSERT INTO pagos (id_renta, fecha_pago, monto, metodo_pago, referencia, comprobante, estado)
    VALUES (p_id_renta, p_fecha_pago, p_monto, 'transferencia', TRIM(p_referencia), p_comprobante, 'pendiente');

    SET v_id_pago = LAST_INSERT_ID();

    COMMIT;

    SELECT v_id_pago AS nuevo_id, v_id_contrato AS id_contrato;
END$$


-- 5. Registrar un pago desde la gestion (arrendador o administrador).
--    Acepta efectivo o transferencia y queda aprobado directamente.
DROP PROCEDURE IF EXISTS registrar_pago_gestion$$
CREATE PROCEDURE registrar_pago_gestion(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_renta INT UNSIGNED,
    IN p_fecha_pago DATE,
    IN p_monto DECIMAL(10,2) UNSIGNED,
    IN p_metodo_pago VARCHAR(20),
    IN p_referencia VARCHAR(100),
    IN p_comprobante VARCHAR(500)
)
BEGIN
    DECLARE v_id_contrato INT UNSIGNED DEFAULT NULL;
    DECLARE v_bloqueo INT UNSIGNED DEFAULT NULL;
    DECLARE v_id_pago INT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    CALL validar_rol(p_id_usuario_sesion, 2);

    IF p_metodo_pago NOT IN ('efectivo', 'transferencia') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El método de pago no es válido.';
    END IF;

    IF p_metodo_pago = 'transferencia' AND (p_comprobante IS NULL OR TRIM(p_comprobante) = '') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Adjunta el comprobante de la transferencia.';
    END IF;

    SELECT id_contrato INTO v_id_contrato FROM rentas WHERE id = p_id_renta;

    IF v_id_contrato IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La renta no existe.';
    END IF;

    CALL actualizar_estados_contratos();

    START TRANSACTION;

    SELECT id INTO v_bloqueo FROM rentas WHERE id = p_id_renta FOR UPDATE;

    CALL validar_renta_pagable(p_id_renta, p_fecha_pago, p_monto);

    INSERT INTO pagos (
        id_renta, fecha_pago, monto, metodo_pago, referencia, comprobante, estado, id_usuario_revisor
    )
    VALUES (
        p_id_renta,
        p_fecha_pago,
        p_monto,
        p_metodo_pago,
        IF(p_metodo_pago = 'transferencia', NULLIF(TRIM(p_referencia), ''), NULL),
        NULLIF(TRIM(p_comprobante), ''),
        'aprobado',
        p_id_usuario_sesion
    );

    SET v_id_pago = LAST_INSERT_ID();

    UPDATE rentas SET estado = 'completado' WHERE id = p_id_renta;

    COMMIT;

    CALL actualizar_estados_contratos();

    SELECT v_id_pago AS nuevo_id, v_id_contrato AS id_contrato;
END$$


-- 6. Aprobar o rechazar un pago pendiente del cliente.
--    Si se aprueba, la renta queda completada. Si se rechaza, se exige una observacion.
DROP PROCEDURE IF EXISTS revisar_pago$$
CREATE PROCEDURE revisar_pago(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_pago INT UNSIGNED,
    IN p_estado VARCHAR(20),
    IN p_observaciones TEXT
)
BEGIN
    DECLARE v_estado_actual VARCHAR(20) DEFAULT NULL;
    DECLARE v_id_renta INT UNSIGNED DEFAULT NULL;
    DECLARE v_id_contrato INT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    CALL validar_rol(p_id_usuario_sesion, 2);

    IF p_estado NOT IN ('aprobado', 'rechazado') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La revisión solo puede aprobar o rechazar el pago.';
    END IF;

    IF p_estado = 'rechazado' AND (p_observaciones IS NULL OR TRIM(p_observaciones) = '') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Escribe qué debe corregir el inquilino para rechazar el pago.';
    END IF;

    START TRANSACTION;

    SELECT p.estado, p.id_renta, r.id_contrato
    INTO v_estado_actual, v_id_renta, v_id_contrato
    FROM pagos p
    INNER JOIN rentas r ON r.id = p.id_renta
    WHERE p.id = p_id_pago
    FOR UPDATE;

    IF v_estado_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El pago no existe.';
    END IF;

    IF v_estado_actual <> 'pendiente' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Este pago ya fue revisado.';
    END IF;

    UPDATE pagos
    SET estado = p_estado,
        id_usuario_revisor = p_id_usuario_sesion,
        observaciones = NULLIF(TRIM(p_observaciones), '')
    WHERE id = p_id_pago;

    IF p_estado = 'aprobado' THEN
        UPDATE rentas SET estado = 'completado' WHERE id = v_id_renta;
    END IF;

    COMMIT;

    CALL actualizar_estados_contratos();

    SELECT p_id_pago AS id, v_id_contrato AS id_contrato;
END$$


-- 7. Buscar un pago por su ID. Tambien lo usa el controlador que entrega el comprobante,
--    por eso un cliente solo puede ver pagos de sus propios contratos.
DROP PROCEDURE IF EXISTS buscar_pago$$
CREATE PROCEDURE buscar_pago(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_pago INT UNSIGNED
)
BEGIN
    DECLARE v_rol INT DEFAULT NULL;

    CALL validar_rol(p_id_usuario_sesion, 1);

    SELECT rol INTO v_rol FROM usuarios WHERE id = p_id_usuario_sesion;

    SELECT
        p.id,
        p.id_renta,
        p.fecha_pago,
        p.monto,
        p.metodo_pago,
        p.referencia,
        p.comprobante,
        p.estado,
        p.id_usuario_revisor,
        p.observaciones,
        p.fecha_registro,
        r.numero_renta,
        r.periodo,
        c.id AS id_contrato,
        c.folio,
        c.id_inquilino,
        COALESCE(u.nombre, u.correo) AS inquilino
    FROM pagos p
    INNER JOIN rentas r ON r.id = p.id_renta
    INNER JOIN contratos c ON c.id = r.id_contrato
    INNER JOIN usuarios u ON u.id = c.id_inquilino
    WHERE p.id = p_id_pago
        AND (v_rol >= 2 OR c.id_inquilino = p_id_usuario_sesion)
    LIMIT 1;
END$$

DELIMITER ;
