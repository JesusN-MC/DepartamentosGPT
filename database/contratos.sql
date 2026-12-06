-- ---------------------------------------------------------------
-- Modulo contratos (arrendador y administrador)
-- Ejecutar despues de schema.sql y departamentos.sql.
-- Se puede volver a ejecutar sin problema.
-- Al crear un contrato se generan sus rentas mensuales (una por mes).
-- Un contrato vigente pone el departamento en estado "En renta".
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- 1. Consultar todos los contratos con su departamento e inquilino
DROP PROCEDURE IF EXISTS consultar_contratos$$
CREATE PROCEDURE consultar_contratos(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        c.id,
        c.folio,
        CONCAT(d.edificio, ' · ', d.nombre_numero) AS departamento,
        COALESCE(u.nombre, u.correo) AS inquilino,
        c.fecha_inicio,
        c.fecha_salida,
        c.renta_mensual,
        c.estado
    FROM contratos c
    INNER JOIN departamentos d ON d.id = c.id_departamento
    INNER JOIN usuarios u ON u.id = c.id_inquilino
    ORDER BY c.fecha_registro DESC, c.id DESC;
END$$


-- 2. Consultar los usuarios que pueden ser inquilinos (clientes activos)
DROP PROCEDURE IF EXISTS consultar_inquilinos$$
CREATE PROCEDURE consultar_inquilinos(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        id,
        nombre,
        correo
    FROM usuarios
    WHERE rol = 1 AND estado = 1
    ORDER BY COALESCE(nombre, correo);
END$$


-- 3. Insertar un contrato, generar sus rentas y devolver el ID generado
--    Si no se indica la fecha de salida se calcula con la fecha de inicio y la cantidad de meses.
DROP PROCEDURE IF EXISTS insertar_contrato$$
CREATE PROCEDURE insertar_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_folio VARCHAR(30),
    IN p_id_departamento INT UNSIGNED,
    IN p_id_inquilino INT UNSIGNED,
    IN p_fecha_inicio DATE,
    IN p_cantidad_meses SMALLINT UNSIGNED,
    IN p_fecha_salida DATE,
    IN p_renta_mensual DECIMAL(10,2) UNSIGNED,
    IN p_dia_pago TINYINT UNSIGNED,
    IN p_deposito DECIMAL(10,2) UNSIGNED,
    IN p_fecha_firma DATE,
    IN p_estado VARCHAR(20),
    IN p_observaciones TEXT,
    IN p_ruta_archivo VARCHAR(500)
)
BEGIN
    DECLARE v_id_contrato INT UNSIGNED;
    DECLARE v_numero SMALLINT UNSIGNED DEFAULT 1;

    CALL validar_rol(p_id_usuario_sesion, 2);

    IF EXISTS (SELECT 1 FROM contratos WHERE folio = p_folio) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un contrato con ese folio.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM departamentos WHERE id = p_id_departamento) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM usuarios WHERE id = p_id_inquilino AND rol = 1 AND estado = 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inquilino debe ser un cliente activo.';
    END IF;

    IF p_estado = 'vigente' AND EXISTS (
        SELECT 1 FROM contratos
        WHERE id_departamento = p_id_departamento AND estado = 'vigente'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento ya tiene un contrato vigente.';
    END IF;

    IF p_fecha_salida IS NULL THEN
        SET p_fecha_salida = DATE_SUB(DATE_ADD(p_fecha_inicio, INTERVAL p_cantidad_meses MONTH), INTERVAL 1 DAY);
    END IF;

    INSERT INTO contratos (
        folio,
        id_departamento,
        id_inquilino,
        fecha_inicio,
        cantidad_meses,
        fecha_salida,
        renta_mensual,
        dia_pago,
        deposito,
        fecha_firma,
        estado,
        observaciones,
        ruta_archivo
    )
    VALUES (
        p_folio,
        p_id_departamento,
        p_id_inquilino,
        p_fecha_inicio,
        p_cantidad_meses,
        p_fecha_salida,
        p_renta_mensual,
        p_dia_pago,
        p_deposito,
        p_fecha_firma,
        p_estado,
        p_observaciones,
        p_ruta_archivo
    );

    SET v_id_contrato = LAST_INSERT_ID();

    -- Una renta por cada mes del contrato (periodo con formato AAAA-MM)
    WHILE v_numero <= p_cantidad_meses DO
        INSERT INTO rentas (
            id_contrato,
            numero_renta,
            periodo
        )
        VALUES (
            v_id_contrato,
            v_numero,
            DATE_FORMAT(DATE_ADD(p_fecha_inicio, INTERVAL v_numero - 1 MONTH), '%Y-%m')
        );

        SET v_numero = v_numero + 1;
    END WHILE;

    SELECT v_id_contrato AS nuevo_id;
END$$

DELIMITER ;
