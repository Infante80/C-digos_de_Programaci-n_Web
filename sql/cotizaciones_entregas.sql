-- Al atender una cotización, el panel crea el trabajo en "Por entregar".
-- No borra datos y se puede ejecutar más de una vez.
-- Requiere ejecutar antes sql/panel.sql y sql/cotizaciones_atendida.sql.

-- Cotización de la que salió el trabajo (vacío en trabajos capturados a mano)
ALTER TABLE trabajos
    ADD COLUMN IF NOT EXISTS id_cotizacion INT UNSIGNED NULL UNIQUE KEY;

-- La página puede crear trabajos y corregir descripción y fecha; no puede borrarlos
GRANT INSERT, UPDATE (trabajo, fecha_entrega) ON trabajos TO 'herreria_app'@'localhost';
