-- ---------------------------------------------------------------
-- Modulo departamentos
-- Ejecutar despues de schema.sql. Se puede volver a ejecutar sin problema.
-- El estado del departamento no se guarda: se calcula en cada consulta.
--   En renta         = tiene un contrato vigente
--   En Mantenimiento = tiene un mantenimiento pendiente, programado o en proceso
--   Disponible       = ninguno de los dos
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- 1. Consultar los departamentos disponibles con su primera imagen (publico)
DROP PROCEDURE IF EXISTS consultar_departamentos_disponibles$$
CREATE PROCEDURE consultar_departamentos_disponibles()
BEGIN
    SELECT
        d.id,
        d.nombre_numero,
        d.edificio,
        d.direccion,
        d.piso,
        d.habitaciones,
        d.banos,
        d.precio_renta,
        (
            SELECT i.ruta
            FROM imagenes i
            WHERE i.id_departamento = d.id
            ORDER BY i.id
            LIMIT 1
        ) AS imagen
    FROM departamentos d
    WHERE NOT EXISTS (
            SELECT 1 FROM contratos c
            WHERE c.id_departamento = d.id AND c.estado = 'vigente'
        )
        AND NOT EXISTS (
            SELECT 1 FROM mantenimientos m
            WHERE m.id_departamento = d.id
                AND m.estado IN ('pendiente', 'programado', 'en_proceso')
        )
    ORDER BY d.edificio, d.nombre_numero;
END$$


-- 2. Consultar todos los departamentos con su estado (arrendador y administrador)
DROP PROCEDURE IF EXISTS consultar_departamentos$$
CREATE PROCEDURE consultar_departamentos(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT
        d.id,
        d.nombre_numero,
        d.edificio,
        d.direccion,
        d.piso,
        d.habitaciones,
        d.banos,
        d.precio_renta,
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


-- 3. Buscar un departamento por su ID con su estado (publico)
DROP PROCEDURE IF EXISTS buscar_departamento$$
CREATE PROCEDURE buscar_departamento(
    IN p_id INT UNSIGNED
)
BEGIN
    SELECT
        d.id,
        d.nombre_numero,
        d.edificio,
        d.direccion,
        d.piso,
        d.habitaciones,
        d.banos,
        d.descripcion,
        d.precio_renta,
        d.deposito,
        d.contacto,
        d.fecha_registro,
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
    WHERE d.id = p_id
    LIMIT 1;
END$$


-- 4. Consultar las imagenes de un departamento (publico)
DROP PROCEDURE IF EXISTS consultar_imagenes_departamento$$
CREATE PROCEDURE consultar_imagenes_departamento(
    IN p_id_departamento INT UNSIGNED
)
BEGIN
    SELECT
        id,
        ruta,
        fecha_registro
    FROM imagenes
    WHERE id_departamento = p_id_departamento
    ORDER BY id;
END$$


-- 5. Insertar un departamento y devolver el ID generado
DROP PROCEDURE IF EXISTS insertar_departamento$$
CREATE PROCEDURE insertar_departamento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_nombre_numero VARCHAR(50),
    IN p_edificio VARCHAR(100),
    IN p_direccion VARCHAR(255),
    IN p_piso VARCHAR(20),
    IN p_habitaciones TINYINT UNSIGNED,
    IN p_banos DECIMAL(3,1) UNSIGNED,
    IN p_descripcion TEXT,
    IN p_precio_renta DECIMAL(10,2) UNSIGNED,
    IN p_deposito DECIMAL(10,2) UNSIGNED,
    IN p_contacto VARCHAR(100)
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF EXISTS (
        SELECT 1 FROM departamentos
        WHERE edificio = p_edificio AND nombre_numero = p_nombre_numero
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un departamento con ese número en ese edificio.';
    END IF;

    INSERT INTO departamentos (
        nombre_numero,
        edificio,
        direccion,
        piso,
        habitaciones,
        banos,
        descripcion,
        precio_renta,
        deposito,
        contacto
    )
    VALUES (
        p_nombre_numero,
        p_edificio,
        p_direccion,
        p_piso,
        p_habitaciones,
        p_banos,
        p_descripcion,
        p_precio_renta,
        p_deposito,
        p_contacto
    );

    SELECT LAST_INSERT_ID() AS nuevo_id;
END$$


-- 6. Actualizar un departamento
DROP PROCEDURE IF EXISTS actualizar_departamento$$
CREATE PROCEDURE actualizar_departamento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED,
    IN p_nombre_numero VARCHAR(50),
    IN p_edificio VARCHAR(100),
    IN p_direccion VARCHAR(255),
    IN p_piso VARCHAR(20),
    IN p_habitaciones TINYINT UNSIGNED,
    IN p_banos DECIMAL(3,1) UNSIGNED,
    IN p_descripcion TEXT,
    IN p_precio_renta DECIMAL(10,2) UNSIGNED,
    IN p_deposito DECIMAL(10,2) UNSIGNED,
    IN p_contacto VARCHAR(100)
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF NOT EXISTS (SELECT 1 FROM departamentos WHERE id = p_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM departamentos
        WHERE edificio = p_edificio
            AND nombre_numero = p_nombre_numero
            AND id <> p_id
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un departamento con ese número en ese edificio.';
    END IF;

    UPDATE departamentos
    SET nombre_numero = p_nombre_numero,
        edificio = p_edificio,
        direccion = p_direccion,
        piso = p_piso,
        habitaciones = p_habitaciones,
        banos = p_banos,
        descripcion = p_descripcion,
        precio_renta = p_precio_renta,
        deposito = p_deposito,
        contacto = p_contacto
    WHERE id = p_id;
END$$


-- 7. Eliminar un departamento y sus imagenes
DROP PROCEDURE IF EXISTS eliminar_departamento$$
CREATE PROCEDURE eliminar_departamento(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF NOT EXISTS (SELECT 1 FROM departamentos WHERE id = p_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    IF EXISTS (SELECT 1 FROM contratos WHERE id_departamento = p_id)
        OR EXISTS (SELECT 1 FROM mantenimientos WHERE id_departamento = p_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede eliminar: el departamento tiene contratos o mantenimientos registrados.';
    END IF;

    DELETE FROM imagenes
    WHERE id_departamento = p_id;

    DELETE FROM departamentos
    WHERE id = p_id;
END$$


-- 8. Insertar una imagen a un departamento
DROP PROCEDURE IF EXISTS insertar_imagen$$
CREATE PROCEDURE insertar_imagen(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_departamento INT UNSIGNED,
    IN p_ruta VARCHAR(500)
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF NOT EXISTS (SELECT 1 FROM departamentos WHERE id = p_id_departamento) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El departamento no existe.';
    END IF;

    INSERT INTO imagenes (
        id_departamento,
        ruta
    )
    VALUES (
        p_id_departamento,
        p_ruta
    );
END$$


-- 9. Eliminar una imagen y devolver su ruta para borrar el archivo
DROP PROCEDURE IF EXISTS eliminar_imagen$$
CREATE PROCEDURE eliminar_imagen(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_imagen INT UNSIGNED
)
BEGIN
    DECLARE v_ruta VARCHAR(500) DEFAULT NULL;

    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT ruta
    INTO v_ruta
    FROM imagenes
    WHERE id = p_id_imagen;

    IF v_ruta IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La imagen no existe.';
    END IF;

    DELETE FROM imagenes
    WHERE id = p_id_imagen;

    SELECT v_ruta AS ruta;
END$$

DELIMITER ;
