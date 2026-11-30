-- Inventario de materiales. No borra datos y se puede ejecutar más de una vez.
-- La tabla anterior "materiales" no se modifica.

CREATE TABLE IF NOT EXISTS inventario_materiales (
    id_mat       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_mat     VARCHAR(60)  NOT NULL,
    calibre_mat  VARCHAR(20)  NOT NULL,
    cant_mate    INT UNSIGNED NOT NULL,
    ubi_mat      VARCHAR(80)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La página solo puede consultar y agregar; no puede modificar ni borrar
GRANT SELECT, INSERT ON inventario_materiales TO 'herreria_app'@'localhost';
