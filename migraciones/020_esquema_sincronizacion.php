<?php
/** DESC: Completa tablas requeridas por web, recaudo y autenticación móvil. */
declare(strict_types=1);

$migrar = static function (): void {
    $tablas = [
        "CREATE TABLE IF NOT EXISTS sget_tokens_movil (
            id_tok INT NOT NULL AUTO_INCREMENT,
            id_usu INT NOT NULL,
            token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            refresh_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            dispositivo VARCHAR(100) NULL,
            device_id VARCHAR(100) NULL,
            ip_origen VARCHAR(45) NULL,
            expira_en DATETIME NOT NULL,
            refresh_expira_en DATETIME NOT NULL,
            revocado_en DATETIME NULL,
            creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id_tok),
            UNIQUE KEY uq_tok_hash (token_hash),
            UNIQUE KEY uq_tok_refresh (refresh_hash),
            KEY ix_tok_usuario (id_usu, revocado_en),
            KEY ix_tok_device (id_usu, device_id),
            CONSTRAINT fk_tok_usuario FOREIGN KEY (id_usu) REFERENCES usuario (id_usu) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS sget_sesiones_compartidas (
            id_sesion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_usu INT NOT NULL,
            cliente ENUM('web','cli') NOT NULL,
            token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            iniciada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ultima_actividad DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            cerrada_en DATETIME NULL,
            PRIMARY KEY (id_sesion), UNIQUE KEY uq_sget_sesion_token (token_hash),
            KEY idx_sget_sesion_usuario_cliente (id_usu, cliente, cerrada_en, ultima_actividad),
            CONSTRAINT fk_sget_sesion_usuario FOREIGN KEY (id_usu) REFERENCES usuario (id_usu) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS sget_login_intentos (
            clave CHAR(64) NOT NULL, documento VARCHAR(20) NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '',
            intentos INT NOT NULL DEFAULT 0, ventana_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ultimo_intento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (clave), KEY idx_login_intentos_doc (documento)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS reserva_pago_movimiento (
            id_movimiento BIGINT NOT NULL AUTO_INCREMENT, id_reserva INT NOT NULL,
            tipo ENUM('cobro','reembolso') NOT NULL, valor DECIMAL(10,2) NOT NULL,
            fecha_movimiento DATETIME NOT NULL, metodo_pago VARCHAR(50) NULL,
            conciliacion ENUM('confirmado','pendiente') NOT NULL DEFAULT 'confirmado', clave_origen VARCHAR(120) NOT NULL,
            PRIMARY KEY (id_movimiento), UNIQUE KEY uk_pago_clave_origen (clave_origen), KEY ix_pago_reserva (id_reserva,tipo,conciliacion),
            CONSTRAINT fk_pago_mov_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_res) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS reserva_devolucion (
            id_devolucion BIGINT NOT NULL AUTO_INCREMENT, id_reserva INT NOT NULL,
            nombre_solicitante VARCHAR(100) NOT NULL, documento_solicitante VARCHAR(30) NOT NULL,
            motivo_solicitud VARCHAR(255) NOT NULL, motivo_no_abordo VARCHAR(255) NOT NULL,
            valor DECIMAL(10,2) NOT NULL, estado ENUM('confirmada') NOT NULL DEFAULT 'confirmada',
            registrada_por INT NOT NULL, fecha_registro DATETIME NOT NULL, PRIMARY KEY (id_devolucion),
            UNIQUE KEY uq_devolucion_reserva (id_reserva), KEY ix_devolucion_fecha (fecha_registro),
            CONSTRAINT fk_devolucion_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_res) ON DELETE RESTRICT,
            CONSTRAINT fk_devolucion_usuario FOREIGN KEY (registrada_por) REFERENCES usuario (id_usu) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];
    foreach ($tablas as $sql) Database::query($sql);

    $columnas = Database::all('SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?', ['reserva']);
    $presentes = array_column($columnas, 'column_name');
    if (!in_array('cantidad_puestos', $presentes, true)) {
        Database::query('ALTER TABLE reserva ADD COLUMN cantidad_puestos INT NOT NULL DEFAULT 1 COMMENT "Total de puestos reservados en este registro agrupado"');
    }
    if (!in_array('asientos_asignados', $presentes, true)) {
        Database::query('ALTER TABLE reserva ADD COLUMN asientos_asignados VARCHAR(255) DEFAULT NULL COMMENT "Lista de asientos asignados"');
    }

    Database::query(
        "INSERT IGNORE INTO reserva_pago_movimiento (id_reserva,tipo,valor,fecha_movimiento,metodo_pago,conciliacion,clave_origen)
         SELECT id_res,'cobro',valor_pagado,COALESCE(fecha_pago,fech_res),metodo_pago,
                CASE WHEN estado_pago='Cancelada' THEN 'pendiente' ELSE 'confirmado' END,CONCAT('historico-cobro-',id_res)
         FROM reserva WHERE valor_pagado>0 AND (estado_pago='Confirmada' OR (estado_pago='Cancelada' AND fecha_pago IS NOT NULL))"
    );
};
