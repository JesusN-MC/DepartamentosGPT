-- ---------------------------------------------------------------
-- Quita la columna departamentos.estado (no se usa: el estado se calcula en cada consulta).
-- Se puede ejecutar varias veces: solo la quita si todavia existe.
-- ---------------------------------------------------------------

USE gestion_departamentos;

SET @existe_columna = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'gestion_departamentos'
        AND TABLE_NAME = 'departamentos'
        AND COLUMN_NAME = 'estado'
);

SET @instruccion = IF(
    @existe_columna > 0,
    'ALTER TABLE departamentos DROP COLUMN estado',
    'SELECT 1'
);

PREPARE quitar_columna FROM @instruccion;
EXECUTE quitar_columna;
DEALLOCATE PREPARE quitar_columna;
