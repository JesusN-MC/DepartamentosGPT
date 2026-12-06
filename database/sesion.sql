-- ---------------------------------------------------------------
-- Revision de la sesion en cada pagina protegida.
-- Lo usa exigir_rol() para saber si la cuenta sigue activa y cual es su rol actual.
-- Se puede ejecutar varias veces.
-- ---------------------------------------------------------------

SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

-- Devuelve el rol y el estado actuales del usuario de la sesion.
-- No usa validar_rol porque debe poder informar que la cuenta esta desactivada.
-- Solo recibe el ID que viene de la sesion, no un dato del formulario.
DROP PROCEDURE IF EXISTS consultar_sesion_usuario$$
CREATE PROCEDURE consultar_sesion_usuario(
    IN p_id_usuario INT UNSIGNED
)
BEGIN
    SELECT rol, estado
    FROM usuarios
    WHERE id = p_id_usuario;
END$$

DELIMITER ;
