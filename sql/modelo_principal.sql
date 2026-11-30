-- Tablas principales del modelo de DescripcionesBD.xlsx.
-- No borra datos y se puede ejecutar más de una vez.
-- Requiere ejecutar antes sql/materiales.sql: "inventario_materiales" hace de tabla Material.
-- No se dan permisos a la página: ninguna pantalla usa todavía estas tablas.

CREATE TABLE IF NOT EXISTS cliente (
    id_cli   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_cli  VARCHAR(40) NOT NULL,
    app_cli  VARCHAR(30) NOT NULL,
    apm_cli  VARCHAR(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empleado (
    id_emp   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_emp  VARCHAR(40) NOT NULL,
    app_emp  VARCHAR(30) NOT NULL,
    apm_emp  VARCHAR(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proveedor (
    id_prov   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_prov  VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- El teléfono es texto: un número entero perdería ceros iniciales y no admite 20 dígitos
CREATE TABLE IF NOT EXISTS telefono (
    id_tel    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    num_tel   VARCHAR(20) NOT NULL UNIQUE,
    desc_tel  VARCHAR(50) NULL,
    CONSTRAINT chk_num_tel CHECK (num_tel REGEXP '^[0-9]+$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cliente_telefono (
    id_cli  INT UNSIGNED NOT NULL,
    id_tel  INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_cli, id_tel),
    FOREIGN KEY (id_cli) REFERENCES cliente (id_cli)  ON DELETE CASCADE,
    FOREIGN KEY (id_tel) REFERENCES telefono (id_tel) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS telefono_prov (
    id_prov  INT UNSIGNED NOT NULL,
    id_tel   INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_prov, id_tel),
    FOREIGN KEY (id_prov) REFERENCES proveedor (id_prov) ON DELETE CASCADE,
    FOREIGN KEY (id_tel)  REFERENCES telefono (id_tel)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS producto (
    id_prod      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    precio_prod  INT UNSIGNED NOT NULL,
    desc_prod    VARCHAR(40)  NOT NULL,
    tamano_prod  INT UNSIGNED NOT NULL,
    m_prod       VARCHAR(30)  NOT NULL,
    dur_prod     DATE         NOT NULL,
    CONSTRAINT chk_precio_prod CHECK (precio_prod <= 9999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- El estatus (Vigente / Vencida) no se guarda: se calcula comparando fv_g con la fecha actual
CREATE TABLE IF NOT EXISTS garantia (
    id_g  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fi_g  DATE NOT NULL,
    fv_g  DATE NOT NULL,
    CONSTRAINT chk_vigencia CHECK (fv_g > fi_g)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- id_pedido y fecha_pedido permiten que un cliente repita el mismo pedido
CREATE TABLE IF NOT EXISTS pedido (
    id_pedido     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha_pedido  DATE         NOT NULL DEFAULT (CURRENT_DATE),
    id_cli        INT UNSIGNED NOT NULL,
    id_mat        INT UNSIGNED NOT NULL,
    id_g          INT UNSIGNED NOT NULL,
    id_emp        INT UNSIGNED NOT NULL,
    id_prod       INT UNSIGNED NOT NULL,
    FOREIGN KEY (id_cli)  REFERENCES cliente (id_cli),
    FOREIGN KEY (id_mat)  REFERENCES inventario_materiales (id_mat),
    FOREIGN KEY (id_g)    REFERENCES garantia (id_g),
    FOREIGN KEY (id_emp)  REFERENCES empleado (id_emp),
    FOREIGN KEY (id_prod) REFERENCES producto (id_prod)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maquinaria (
    id_tool    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom_tool   VARCHAR(30)       NOT NULL,
    cant_tool  SMALLINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mantenimiento (
    id_mante       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tool        INT UNSIGNED NOT NULL,
    descrip_mante  VARCHAR(50)  NOT NULL,
    f_mante        DATE         NOT NULL,
    FOREIGN KEY (id_tool) REFERENCES maquinaria (id_tool)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- id_tool es opcional: no toda compra de material es para una máquina
CREATE TABLE IF NOT EXISTS compra (
    folio         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_prov       INT UNSIGNED      NOT NULL,
    id_mat        INT UNSIGNED      NOT NULL,
    id_tool       INT UNSIGNED      NULL,
    fecha_compra  DATE              NOT NULL,
    cant_compra   SMALLINT UNSIGNED NOT NULL,
    FOREIGN KEY (id_prov) REFERENCES proveedor (id_prov),
    FOREIGN KEY (id_mat)  REFERENCES inventario_materiales (id_mat),
    FOREIGN KEY (id_tool) REFERENCES maquinaria (id_tool),
    CONSTRAINT chk_cant_compra CHECK (cant_compra > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pago (
    id_pago     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_emp      INT UNSIGNED NOT NULL,
    cant_pago   INT UNSIGNED NOT NULL,
    fecha_pago  DATE         NOT NULL,
    FOREIGN KEY (id_emp) REFERENCES empleado (id_emp),
    CONSTRAINT chk_cant_pago CHECK (cant_pago BETWEEN 1 AND 9999999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
