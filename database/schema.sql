SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS gestion_departamentos CHARACTER SET utf8mb4;
USE gestion_departamentos;

CREATE TABLE departamentos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_numero VARCHAR(50) NOT NULL,
    edificio VARCHAR(100) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    piso VARCHAR(20) NOT NULL,
    habitaciones TINYINT UNSIGNED NOT NULL,
    banos DECIMAL(3,1) UNSIGNED NOT NULL,
    descripcion TEXT NULL,
    precio_renta DECIMAL(10,2) UNSIGNED NOT NULL,
    deposito DECIMAL(10,2) UNSIGNED NOT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    contacto VARCHAR(100) NOT NULL,
    estado ENUM(
        'Disponible',
        'En renta',
        'En Mantenimiento'
    ) NOT NULL DEFAULT 'Disponible',
    PRIMARY KEY (id),
    KEY idx_departamentos_direccion (direccion)
);


CREATE TABLE imagenes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_departamento INT UNSIGNED NOT NULL,
    ruta VARCHAR(500) NOT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_imagenes_departamento (id_departamento),
    FOREIGN KEY (id_departamento) REFERENCES departamentos(id)
);


CREATE TABLE usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(100) NULL,
    correo VARCHAR(254) NOT NULL,
    contrasena VARCHAR(255) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    rol TINYINT UNSIGNED NOT NULL DEFAULT 1,
    estado TINYINT UNSIGNED NOT NULL DEFAULT 1,
    token_usuario VARCHAR(255) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_correo (correo),
    UNIQUE KEY uq_usuarios_token (token_usuario),

    CHECK (rol IN (1, 2, 3)),
    CHECK (estado IN (0, 1))
);

CREATE TABLE contratos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    folio VARCHAR(30) NOT NULL,
    id_departamento INT UNSIGNED NOT NULL,
    id_inquilino INT UNSIGNED NOT NULL,
    fecha_inicio DATE NOT NULL,
    cantidad_meses SMALLINT UNSIGNED NOT NULL,
    fecha_salida DATE NULL,
    renta_mensual DECIMAL(10,2) UNSIGNED NOT NULL,
    dia_pago TINYINT UNSIGNED NOT NULL,
    deposito DECIMAL(10,2) UNSIGNED NOT NULL,
    fecha_firma DATE NULL,
    estado ENUM(
        'borrador',
        'pendiente_firma',
        'vigente',
        'vencido',
        'terminado',
        'cancelado'
    ) NOT NULL DEFAULT 'borrador',
    observaciones TEXT NULL,
    ruta_archivo VARCHAR(500) NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contratos_folio (folio),
    KEY idx_contratos_departamento (id_departamento),
    KEY idx_contratos_inquilino (id_inquilino),
    FOREIGN KEY (id_departamento) REFERENCES departamentos(id),
    FOREIGN KEY (id_inquilino) REFERENCES usuarios(id),
    CHECK (cantidad_meses > 0),
    CHECK (dia_pago BETWEEN 1 AND 31)
);


CREATE TABLE rentas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_contrato INT UNSIGNED NOT NULL,
    numero_renta SMALLINT UNSIGNED NOT NULL,
    periodo CHAR(7) NOT NULL,
    estado ENUM('pendiente', 'vencido', 'completado')
        NOT NULL DEFAULT 'pendiente',
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rentas_contrato_numero (id_contrato, numero_renta),
    UNIQUE KEY uq_rentas_contrato_periodo (id_contrato, periodo),
    FOREIGN KEY (id_contrato) REFERENCES contratos(id),
    CHECK (numero_renta > 0)
);


CREATE TABLE pagos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_renta INT UNSIGNED NOT NULL,
    fecha_pago DATE NOT NULL,
    monto DECIMAL(10,2) UNSIGNED NOT NULL,
    metodo_pago ENUM('efectivo', 'transferencia') NOT NULL,
    referencia VARCHAR(100) NULL,
    comprobante VARCHAR(500) NULL,
    estado ENUM('pendiente', 'rechazado', 'aprobado')
        NOT NULL DEFAULT 'pendiente',
    id_usuario_revisor INT UNSIGNED NULL,
    observaciones TEXT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pagos_renta (id_renta),
    KEY idx_pagos_usuario_revisor (id_usuario_revisor),
    FOREIGN KEY (id_renta) REFERENCES rentas(id),
    FOREIGN KEY (id_usuario_revisor) REFERENCES usuarios(id)
);


CREATE TABLE mantenimientos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_departamento INT UNSIGNED NOT NULL,
    id_usuario_registro INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_reporte DATETIME NOT NULL,
    fecha_inicio DATETIME NULL,
    fecha_finalizacion DATETIME NULL,
    estado ENUM(
        'pendiente',
        'programado',
        'en_proceso',
        'finalizado',
        'cancelado'
    ) NOT NULL DEFAULT 'pendiente',
    responsable VARCHAR(150) NULL,
    costo DECIMAL(10,2) UNSIGNED NULL,
    observaciones TEXT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_mantenimientos_departamento (id_departamento),
    KEY idx_mantenimientos_usuario_registro (id_usuario_registro),
    FOREIGN KEY (id_departamento) REFERENCES departamentos(id),
    FOREIGN KEY (id_usuario_registro) REFERENCES usuarios(id)
);


CREATE TABLE logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    mensaje TEXT NOT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_usuario INT UNSIGNED NULL,

    PRIMARY KEY (id),
    KEY idx_logs_usuario (id_usuario),

    CONSTRAINT fk_logs_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id)
        ON DELETE SET NULL
);

-- ---------------------------------------------------------------
-- Procedimientos almacenados
-- Todo el acceso a datos de la aplicacion pasa por estos procedimientos.
-- ---------------------------------------------------------------

DELIMITER $$

-- ===============================================================
-- Modulo auth
-- ===============================================================

-- 1. Buscar un usuario por su correo (inicio de sesion con Google)
CREATE PROCEDURE buscar_usuario(
    IN p_correo VARCHAR(254)
)
BEGIN
    SELECT
        id,
        nombre,
        correo,
        rol,
        estado,
        fecha_registro
    FROM usuarios
    WHERE correo = p_correo
    LIMIT 1;
END$$


-- 2. Insertar un registro en la tabla logs
CREATE PROCEDURE insertar_log(
    IN p_mensaje TEXT,
    IN p_id_usuario INT UNSIGNED
)
BEGIN
    INSERT INTO logs (
        mensaje,
        fecha_hora,
        id_usuario
    )
    VALUES (
        p_mensaje,
        NOW(),
        p_id_usuario
    );
END$$


-- 3. Insertar un usuario de Google y devolver el ID generado
CREATE PROCEDURE insertar_usuario(
    IN p_nombre VARCHAR(100),
    IN p_correo VARCHAR(254),
    IN p_token_usuario VARCHAR(255)
)
BEGIN
    INSERT INTO usuarios (
        nombre,
        correo,
        token_usuario
    )
    VALUES (
        p_nombre,
        p_correo,
        p_token_usuario
    );

    SELECT LAST_INSERT_ID() AS nuevo_id;
END$$


-- 4. Buscar las credenciales de un usuario (inicio de sesion con contrasena)
CREATE PROCEDURE buscar_credenciales(
    IN p_correo VARCHAR(254)
)
BEGIN
    SELECT
        id,
        nombre,
        correo,
        contrasena,
        rol,
        estado
    FROM usuarios
    WHERE correo = p_correo
    LIMIT 1;
END$$


-- 5. Registrar un usuario con contrasena y devolver el ID generado
CREATE PROCEDURE registrar_usuario(
    IN p_nombre VARCHAR(100),
    IN p_correo VARCHAR(254),
    IN p_contrasena VARCHAR(255),
    IN p_token_usuario VARCHAR(255)
)
BEGIN
    IF EXISTS (SELECT 1 FROM usuarios WHERE correo = p_correo) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El correo ya está registrado.';
    END IF;

    INSERT INTO usuarios (
        nombre,
        correo,
        contrasena,
        token_usuario
    )
    VALUES (
        p_nombre,
        p_correo,
        p_contrasena,
        p_token_usuario
    );

    SELECT LAST_INSERT_ID() AS nuevo_id;
END$$


-- ===============================================================
-- Validacion de roles
-- Roles: 1 = cliente, 2 = arrendador, 3 = administrador
-- ===============================================================

-- 6. Confirmar que el usuario existe, esta activo y que su rol es igual
--    o superior al rol que exige el procedimiento que lo llama.
--    Si no cumple, detiene el procedimiento que lo llamo con un error.
CREATE PROCEDURE validar_rol(
    IN p_id_usuario INT UNSIGNED,
    IN p_rol_requerido TINYINT UNSIGNED
)
BEGIN
    DECLARE v_rol INT DEFAULT NULL;
    DECLARE v_estado INT DEFAULT NULL;

    SELECT rol, estado
    INTO v_rol, v_estado
    FROM usuarios
    WHERE id = p_id_usuario;

    IF v_rol IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El usuario de la sesión no existe.';
    END IF;

    IF v_estado = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tu cuenta está desactivada.';
    END IF;

    IF v_rol < p_rol_requerido THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No tienes permisos para realizar esta acción.';
    END IF;
END$$


-- ===============================================================
-- Modulo usuarios (solo administrador)
-- El primer parametro siempre es el ID del usuario que hace la accion.
-- ===============================================================

-- 7. Consultar todos los usuarios
CREATE PROCEDURE consultar_usuarios(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 3);

    SELECT
        id,
        nombre,
        correo,
        rol,
        estado,
        fecha_registro
    FROM usuarios
    ORDER BY fecha_registro DESC;
END$$


-- 8. Ascender (+1) o descender (-1) el rol de un usuario
CREATE PROCEDURE cambiar_rol_usuario(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_usuario INT UNSIGNED,
    IN p_cambio INT
)
BEGIN
    DECLARE v_rol_actual INT DEFAULT NULL;
    DECLARE v_rol_nuevo INT DEFAULT NULL;

    CALL validar_rol(p_id_usuario_sesion, 3);

    IF p_id_usuario = p_id_usuario_sesion THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No puedes modificar tu propia cuenta.';
    END IF;

    SELECT rol
    INTO v_rol_actual
    FROM usuarios
    WHERE id = p_id_usuario;

    IF v_rol_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El usuario no existe.';
    END IF;

    SET v_rol_nuevo = v_rol_actual + p_cambio;

    IF v_rol_nuevo < 1 OR v_rol_nuevo > 3 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El usuario ya tiene el rol más alto o el más bajo.';
    END IF;

    UPDATE usuarios
    SET rol = v_rol_nuevo
    WHERE id = p_id_usuario;

    SELECT v_rol_nuevo AS rol_nuevo;
END$$


-- 9. Activar (1) o desactivar (0) el acceso de un usuario
CREATE PROCEDURE cambiar_estado_usuario(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_usuario INT UNSIGNED,
    IN p_estado TINYINT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 3);

    IF p_id_usuario = p_id_usuario_sesion THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No puedes modificar tu propia cuenta.';
    END IF;

    IF p_estado NOT IN (0, 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El estado no es válido.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM usuarios WHERE id = p_id_usuario) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El usuario no existe.';
    END IF;

    UPDATE usuarios
    SET estado = p_estado
    WHERE id = p_id_usuario;
END$$


-- 10. Eliminar un usuario
CREATE PROCEDURE eliminar_usuario(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_id_usuario INT UNSIGNED
)
BEGIN
    -- Si el usuario tiene contratos, pagos o mantenimientos no se puede borrar
    DECLARE EXIT HANDLER FOR SQLSTATE '23000'
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede eliminar: el usuario tiene registros relacionados. Desactiva su acceso en su lugar.';

    CALL validar_rol(p_id_usuario_sesion, 3);

    IF p_id_usuario = p_id_usuario_sesion THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No puedes modificar tu propia cuenta.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM usuarios WHERE id = p_id_usuario) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El usuario no existe.';
    END IF;

    DELETE FROM usuarios
    WHERE id = p_id_usuario;
END$$

DELIMITER ;
