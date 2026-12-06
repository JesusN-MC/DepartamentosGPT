-- ---------------------------------------------------------------
-- Modulo contratos (arrendador y administrador)
-- Ejecutar despues de schema.sql, departamentos.sql y mantenimientos.sql.
-- Usa actualizar_estados_contratos, que se crea en pagos.sql (se resuelve al ejecutar, no al importar).
-- Se puede volver a ejecutar sin problema.
-- Al crear un contrato se generan sus rentas mensuales (una por mes).
-- Un contrato vigente pone el departamento en estado "En renta".
-- El folio (DEP-AAAA-NNN) y la fecha de salida los calcula la base de datos.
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
    CALL actualizar_estados_contratos();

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


-- 3. Consultar los departamentos para el formulario del contrato
--    Incluye la renta y el depósito del departamento (son los valores por defecto del contrato).
DROP PROCEDURE IF EXISTS consultar_departamentos_contrato$$
CREATE PROCEDURE consultar_departamentos_contrato(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        d.id,
        d.nombre_numero,
        d.edificio,
        d.precio_renta,
        d.deposito,
        CASE
            WHEN EXISTS (
                SELECT 1 FROM contratos c
                WHERE c.id_departamento = d.id AND c.estado = 'vigente'
            ) THEN 'En renta'
            WHEN EXISTS (
                SELECT 1 FROM mantenimientos m
                WHERE m.id_departamento = d.id
                    AND m.estado IN ('pendiente', 'programado', 'en_proceso')
            ) THEN 'En Mantenimiento'
            ELSE 'Disponible'
        END AS estado
    FROM departamentos d
    ORDER BY d.edificio, d.nombre_numero;
END$$


-- 4. Calcular el siguiente folio (DEP-AAAA-NNN). Solo lo usan otros procedimientos.
DROP PROCEDURE IF EXISTS generar_folio_contrato$$
CREATE PROCEDURE generar_folio_contrato(
    OUT p_folio VARCHAR(30)
)
BEGIN
    DECLARE v_anio INT;
    DECLARE v_numero INT;

    SET v_anio = YEAR(CURDATE());

    SELECT COALESCE(MAX(CAST(SUBSTRING(folio, 10) AS UNSIGNED)), 0) + 1
    INTO v_numero
    FROM contratos
    WHERE folio REGEXP CONCAT('^DEP-', v_anio, '-[0-9]+$');

    SET p_folio = CONCAT('DEP-', v_anio, '-', LPAD(v_numero, 3, '0'));
END$$


-- 5. Consultar el folio que tendra el siguiente contrato (solo para mostrarlo en el formulario)
DROP PROCEDURE IF EXISTS consultar_siguiente_folio$$
CREATE PROCEDURE consultar_siguiente_folio(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    DECLARE v_folio VARCHAR(30);

    CALL validar_rol(p_id_usuario_sesion, 2);

    CALL generar_folio_contrato(v_folio);

    SELECT v_folio AS folio;
END$$


-- 6. Insertar un contrato, generar su folio y sus rentas, y devolver el ID generado
--    Si la renta o el deposito vienen vacios (NULL) se usan los del departamento.
--    La fecha de salida se calcula con la fecha de inicio y la cantidad de meses.
DROP PROCEDURE IF EXISTS insertar_contrato$$
CREATE PROCEDURE insertar_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_departamento INT UNSIGNED,
    IN p_id_inquilino INT UNSIGNED,
    IN p_fecha_inicio DATE,
    IN p_cantidad_meses SMALLINT UNSIGNED,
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
    DECLARE v_folio VARCHAR(30);
    DECLARE v_fecha_salida DATE;
    DECLARE v_precio_departamento DECIMAL(10,2) UNSIGNED DEFAULT NULL;
    DECLARE v_deposito_departamento DECIMAL(10,2) UNSIGNED DEFAULT NULL;
    DECLARE v_numero INT DEFAULT 1;

    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT precio_renta, deposito
    INTO v_precio_departamento, v_deposito_departamento
    FROM departamentos
    WHERE id = p_id_departamento;

    IF v_precio_departamento IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM usuarios WHERE id = p_id_inquilino AND rol = 1 AND estado = 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inquilino debe ser un cliente activo.';
    END IF;

    IF p_estado NOT IN ('borrador', 'pendiente_firma', 'vigente') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un contrato nuevo solo puede ser borrador, pendiente de firma o vigente.';
    END IF;

    IF p_estado = 'vigente' AND EXISTS (
        SELECT 1 FROM contratos
        WHERE id_departamento = p_id_departamento AND estado = 'vigente'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento ya tiene un contrato vigente.';
    END IF;

    -- Valores por defecto: los del departamento
    SET p_renta_mensual = COALESCE(p_renta_mensual, v_precio_departamento);
    SET p_deposito = COALESCE(p_deposito, v_deposito_departamento);

    CALL generar_folio_contrato(v_folio);

    SET v_fecha_salida = DATE_SUB(DATE_ADD(p_fecha_inicio, INTERVAL p_cantidad_meses MONTH), INTERVAL 1 DAY);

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
        v_folio,
        p_id_departamento,
        p_id_inquilino,
        p_fecha_inicio,
        p_cantidad_meses,
        v_fecha_salida,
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

    SELECT v_id_contrato AS nuevo_id, v_folio AS folio;
END$$


-- 7. Buscar un contrato por su ID con su departamento, inquilino y conteo de rentas
DROP PROCEDURE IF EXISTS buscar_contrato$$
CREATE PROCEDURE buscar_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);
    CALL actualizar_estados_contratos();

    SELECT
        c.id,
        c.folio,
        c.id_departamento,
        c.id_inquilino,
        c.fecha_inicio,
        c.cantidad_meses,
        c.fecha_salida,
        c.renta_mensual,
        c.dia_pago,
        c.deposito,
        c.fecha_firma,
        c.estado,
        c.observaciones,
        c.ruta_archivo,
        c.fecha_registro,
        d.edificio,
        d.nombre_numero,
        d.precio_renta AS precio_departamento,
        d.deposito AS deposito_departamento,
        u.nombre AS nombre_inquilino,
        u.correo AS correo_inquilino,
        (SELECT COUNT(*) FROM rentas r WHERE r.id_contrato = c.id) AS rentas_total,
        (SELECT COUNT(*) FROM rentas r WHERE r.id_contrato = c.id AND r.estado <> 'completado') AS rentas_pendientes
    FROM contratos c
    INNER JOIN departamentos d ON d.id = c.id_departamento
    INNER JOIN usuarios u ON u.id = c.id_inquilino
    WHERE c.id = p_id
    LIMIT 1;
END$$


-- 8. Consultar las rentas de un contrato con el estado de su ultimo pago
--    Una renta pendiente cuyo dia de pago ya paso se muestra como "vencido",
--    salvo en contratos cancelados (ahi nunca se marca como vencida).
DROP PROCEDURE IF EXISTS consultar_rentas_contrato$$
CREATE PROCEDURE consultar_rentas_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_contrato INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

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
    ) t
    ORDER BY t.numero_renta;
END$$


-- 9. Actualizar un contrato
--    No cambia el folio. Si la renta o el deposito vienen vacios (NULL) se usan los del departamento.
--    Si p_ruta_archivo es NULL se conserva el archivo actual; si no, devuelve la ruta anterior para borrarla.
--    Con pagos registrados no se puede cambiar departamento, inquilino ni fecha de inicio.
--    Si cambia la fecha de inicio se regeneran las rentas; si cambia la duracion se agregan o quitan rentas al final.
DROP PROCEDURE IF EXISTS actualizar_contrato$$
CREATE PROCEDURE actualizar_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED,
    IN p_id_departamento INT UNSIGNED,
    IN p_id_inquilino INT UNSIGNED,
    IN p_fecha_inicio DATE,
    IN p_cantidad_meses SMALLINT UNSIGNED,
    IN p_renta_mensual DECIMAL(10,2) UNSIGNED,
    IN p_dia_pago TINYINT UNSIGNED,
    IN p_deposito DECIMAL(10,2) UNSIGNED,
    IN p_fecha_firma DATE,
    IN p_estado VARCHAR(20),
    IN p_observaciones TEXT,
    IN p_ruta_archivo VARCHAR(500)
)
BEGIN
    DECLARE v_estado_actual VARCHAR(20) DEFAULT NULL;
    DECLARE v_id_departamento_actual INT UNSIGNED;
    DECLARE v_id_inquilino_actual INT UNSIGNED;
    DECLARE v_fecha_inicio_actual DATE;
    DECLARE v_meses_actual INT;
    DECLARE v_ruta_anterior VARCHAR(500);
    DECLARE v_precio_departamento DECIMAL(10,2) UNSIGNED DEFAULT NULL;
    DECLARE v_deposito_departamento DECIMAL(10,2) UNSIGNED DEFAULT NULL;
    DECLARE v_hay_pagos INT DEFAULT 0;
    DECLARE v_fecha_salida DATE;
    DECLARE v_numero INT DEFAULT 1;

    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT estado, id_departamento, id_inquilino, fecha_inicio, cantidad_meses, ruta_archivo
    INTO v_estado_actual, v_id_departamento_actual, v_id_inquilino_actual, v_fecha_inicio_actual, v_meses_actual, v_ruta_anterior
    FROM contratos
    WHERE id = p_id;

    IF v_estado_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El contrato no existe.';
    END IF;

    IF v_estado_actual = 'cancelado' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un contrato cancelado no se puede editar.';
    END IF;

    IF p_estado = 'cancelado' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Para cancelar el contrato usa la opción Cancelar contrato.';
    END IF;

    IF p_estado NOT IN ('borrador', 'pendiente_firma', 'vigente', 'vencido', 'terminado') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El estado no es válido.';
    END IF;

    SELECT precio_renta, deposito
    INTO v_precio_departamento, v_deposito_departamento
    FROM departamentos
    WHERE id = p_id_departamento;

    IF v_precio_departamento IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    IF p_id_inquilino <> v_id_inquilino_actual AND NOT EXISTS (
        SELECT 1 FROM usuarios WHERE id = p_id_inquilino AND rol = 1 AND estado = 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inquilino debe ser un cliente activo.';
    END IF;

    IF p_estado = 'vigente' AND EXISTS (
        SELECT 1 FROM contratos
        WHERE id_departamento = p_id_departamento AND estado = 'vigente' AND id <> p_id
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento ya tiene un contrato vigente.';
    END IF;

    SELECT COUNT(*)
    INTO v_hay_pagos
    FROM pagos pa
    INNER JOIN rentas re ON re.id = pa.id_renta
    WHERE re.id_contrato = p_id;

    IF v_hay_pagos > 0 AND (p_id_departamento <> v_id_departamento_actual OR p_id_inquilino <> v_id_inquilino_actual) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar el departamento ni el inquilino de un contrato que ya tiene pagos.';
    END IF;

    IF v_hay_pagos > 0 AND p_fecha_inicio <> v_fecha_inicio_actual THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar la fecha de inicio de un contrato que ya tiene pagos.';
    END IF;

    IF p_cantidad_meses < v_meses_actual AND EXISTS (
        SELECT 1
        FROM pagos pa
        INNER JOIN rentas re ON re.id = pa.id_renta
        WHERE re.id_contrato = p_id AND re.numero_renta > p_cantidad_meses
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede reducir la duración porque hay rentas con pagos que se quedarían fuera.';
    END IF;

    -- Valores por defecto: los del departamento
    SET p_renta_mensual = COALESCE(p_renta_mensual, v_precio_departamento);
    SET p_deposito = COALESCE(p_deposito, v_deposito_departamento);

    SET v_fecha_salida = DATE_SUB(DATE_ADD(p_fecha_inicio, INTERVAL p_cantidad_meses MONTH), INTERVAL 1 DAY);

    UPDATE contratos
    SET
        id_departamento = p_id_departamento,
        id_inquilino = p_id_inquilino,
        fecha_inicio = p_fecha_inicio,
        cantidad_meses = p_cantidad_meses,
        fecha_salida = v_fecha_salida,
        renta_mensual = p_renta_mensual,
        dia_pago = p_dia_pago,
        deposito = p_deposito,
        fecha_firma = p_fecha_firma,
        estado = p_estado,
        observaciones = p_observaciones,
        ruta_archivo = COALESCE(p_ruta_archivo, ruta_archivo)
    WHERE id = p_id;

    -- Rentas: se regeneran, se quitan las que sobran o se agregan las que faltan
    IF p_fecha_inicio <> v_fecha_inicio_actual THEN
        DELETE FROM rentas WHERE id_contrato = p_id;
        SET v_numero = 1;
    ELSEIF p_cantidad_meses < v_meses_actual THEN
        DELETE FROM rentas WHERE id_contrato = p_id AND numero_renta > p_cantidad_meses;
        SET v_numero = p_cantidad_meses + 1;
    ELSEIF p_cantidad_meses > v_meses_actual THEN
        SET v_numero = v_meses_actual + 1;
    ELSE
        SET v_numero = p_cantidad_meses + 1;
    END IF;

    WHILE v_numero <= p_cantidad_meses DO
        INSERT INTO rentas (
            id_contrato,
            numero_renta,
            periodo
        )
        VALUES (
            p_id,
            v_numero,
            DATE_FORMAT(DATE_ADD(p_fecha_inicio, INTERVAL v_numero - 1 MONTH), '%Y-%m')
        );

        SET v_numero = v_numero + 1;
    END WHILE;

    SELECT
        p_id AS id,
        IF(p_ruta_archivo IS NULL, NULL, v_ruta_anterior) AS ruta_anterior;
END$$


-- 10. Cancelar un contrato: cambia el estado a "cancelado" y agrega el motivo a las observaciones.
--     No borra rentas ni pagos.
DROP PROCEDURE IF EXISTS cancelar_contrato$$
CREATE PROCEDURE cancelar_contrato(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED,
    IN p_observaciones TEXT
)
BEGIN
    DECLARE v_estado_actual VARCHAR(20) DEFAULT NULL;

    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT estado
    INTO v_estado_actual
    FROM contratos
    WHERE id = p_id;

    IF v_estado_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El contrato no existe.';
    END IF;

    IF v_estado_actual = 'cancelado' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El contrato ya está cancelado.';
    END IF;

    IF v_estado_actual = 'terminado' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un contrato terminado no se puede cancelar.';
    END IF;

    IF p_observaciones IS NULL OR TRIM(p_observaciones) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Escribe el motivo de la cancelación.';
    END IF;

    UPDATE contratos
    SET
        estado = 'cancelado',
        observaciones = CONCAT_WS(
            CHAR(10),
            NULLIF(observaciones, ''),
            CONCAT('Cancelado el ', DATE_FORMAT(CURDATE(), '%d/%m/%Y'), ': ', TRIM(p_observaciones))
        )
    WHERE id = p_id;

    SELECT p_id AS id;
END$$

DELIMITER ;
