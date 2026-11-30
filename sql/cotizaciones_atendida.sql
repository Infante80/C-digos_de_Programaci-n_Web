-- Permite marcar cotizaciones como atendidas desde el panel.
-- No borra datos y se puede ejecutar más de una vez. Requiere ejecutar antes sql/panel.sql.

-- Identificador de cada cotización (si la columna "id" ya existe, no se cambia)
ALTER TABLE cotizaciones
    ADD COLUMN IF NOT EXISTS id INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE KEY;

-- La página solo puede modificar la columna "atendida"
GRANT UPDATE (atendida) ON cotizaciones TO 'herreria_app'@'localhost';
