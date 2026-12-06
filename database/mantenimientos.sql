-- ---------------------------------------------------------------
-- Modulo mantenimientos (arrendador y administrador)
-- Ejecutar despues de schema.sql. Se puede volver a ejecutar sin problema.
-- Un mantenimiento pendiente, programado o en proceso pone el
-- departamento en estado "En Mantenimiento".
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- 1. Consultar los mantenimientos de un departamento
DROP PROCEDURE IF EXISTS consultar_mantenimientos_departamento$$
CREATE PROCEDURE consultar_mantenimientos_departamento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_departamento INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        id,
        id_departamento,
        id_usuario_registro,
        titulo,
        descripcion,
        fecha_reporte,
        fecha_inicio,
        fecha_finalizacion,
        estado,
        responsable,
        costo,
        observaciones,
        fecha_registro
    FROM mantenimientos
    WHERE id_departamento = p_id_departamento
    ORDER BY fecha_reporte DESC, id DESC;
END$$


-- 2. Buscar un mantenimiento por su ID
DROP PROCEDURE IF EXISTS buscar_mantenimiento$$
CREATE PROCEDURE buscar_mantenimiento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        id,
        id_departamento,
        id_usuario_registro,
        titulo,
        descripcion,
        fecha_reporte,
        fecha_inicio,
        fecha_finalizacion,
        estado,
        responsable,
        costo,
        observaciones,
        fecha_registro
    FROM mantenimientos
    WHERE id = p_id
    LIMIT 1;
END$$


-- 3. Insertar un mantenimiento y devolver el ID generado
--    El reporte queda asociado al usuario de la sesion.
DROP PROCEDURE IF EXISTS insertar_mantenimiento$$
CREATE PROCEDURE insertar_mantenimiento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_departamento INT UNSIGNED,
    IN p_titulo VARCHAR(150),
    IN p_descripcion TEXT,
    IN p_fecha_reporte DATETIME,
    IN p_fecha_inicio DATETIME,
    IN p_fecha_finalizacion DATETIME,
    IN p_responsable VARCHAR(150),
    IN p_costo DECIMAL(10,2) UNSIGNED,
    IN p_observaciones TEXT
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF NOT EXISTS (SELECT 1 FROM departamentos WHERE id = p_id_departamento) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    INSERT INTO mantenimientos (
        id_departamento,
        id_usuario_registro,
        titulo,
        descripcion,
        fecha_reporte,
        fecha_inicio,
        fecha_finalizacion,
        responsable,
        costo,
        observaciones
    )
    VALUES (
        p_id_departamento,
        p_id_usuario_sesion,
        p_titulo,
        p_descripcion,
        p_fecha_reporte,
        p_fecha_inicio,
        p_fecha_finalizacion,
        p_responsable,
        p_costo,
        p_observaciones
    );

    SELECT LAST_INSERT_ID() AS nuevo_id;
END$$


-- 4. Actualizar un mantenimiento (el departamento y quien lo registro no cambian)
DROP PROCEDURE IF EXISTS actualizar_mantenimiento$$
CREATE PROCEDURE actualizar_mantenimiento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED,
    IN p_titulo VARCHAR(150),
    IN p_descripcion TEXT,
    IN p_fecha_reporte DATETIME,
    IN p_fecha_inicio DATETIME,
    IN p_fecha_finalizacion DATETIME,
    IN p_estado ENUM('pendiente', 'programado', 'en_proceso', 'finalizado', 'cancelado'),
    IN p_responsable VARCHAR(150),
    IN p_costo DECIMAL(10,2) UNSIGNED,
    IN p_observaciones TEXT
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF NOT EXISTS (SELECT 1 FROM mantenimientos WHERE id = p_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El mantenimiento no existe.';
    END IF;

    UPDATE mantenimientos
    SET titulo = p_titulo,
        descripcion = p_descripcion,
        fecha_reporte = p_fecha_reporte,
        fecha_inicio = p_fecha_inicio,
        fecha_finalizacion = p_fecha_finalizacion,
        estado = p_estado,
        responsable = p_responsable,
        costo = p_costo,
        observaciones = p_observaciones
    WHERE id = p_id;
END$$


-- 5. Eliminar un mantenimiento
DROP PROCEDURE IF EXISTS eliminar_mantenimiento$$
CREATE PROCEDURE eliminar_mantenimiento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF NOT EXISTS (SELECT 1 FROM mantenimientos WHERE id = p_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El mantenimiento no existe.';
    END IF;

    DELETE FROM mantenimientos
    WHERE id = p_id;
END$$

DELIMITER ;
