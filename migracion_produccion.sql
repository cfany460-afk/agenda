-- Migración para actualizar la base de datos que YA está en línea.
-- Ejecutar UNA sola vez en phpMyAdmin de InfinityFree (base de datos del sitio).
-- Es seguro volver a ejecutarlo: las columnas existentes se ignoran.

-- Cuentas de empleados: estado activo y último acceso.
ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS activo TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS ultimo_acceso DATETIME NULL;

-- Citas: estado del trabajo (Pendiente / En proceso / Listo para recoger).
ALTER TABLE citas
    ADD COLUMN IF NOT EXISTS estado VARCHAR(30) NOT NULL DEFAULT 'Pendiente';

-- Asegurar que las cuentas actuales queden activas.
UPDATE usuarios SET activo = 1 WHERE activo IS NULL;
UPDATE citas SET estado = 'Pendiente' WHERE estado IS NULL OR estado = '';
