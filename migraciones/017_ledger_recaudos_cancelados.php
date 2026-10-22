<?php
/** DESC: Conserva cobros y deja pagos de reservas canceladas por conciliar. */
declare(strict_types=1);

$migrar = static function (): void {
    Database::query(
        "CREATE TABLE IF NOT EXISTS reserva_pago_movimiento (
            id_movimiento BIGINT NOT NULL AUTO_INCREMENT,
            id_reserva INT NOT NULL,
            tipo ENUM('cobro','reembolso') NOT NULL,
            valor DECIMAL(10,2) NOT NULL,
            fecha_movimiento DATETIME NOT NULL,
            metodo_pago VARCHAR(50) NULL,
            conciliacion ENUM('confirmado','pendiente') NOT NULL DEFAULT 'confirmado',
            clave_origen VARCHAR(120) NOT NULL,
            PRIMARY KEY (id_movimiento),
            UNIQUE KEY uk_pago_clave_origen (clave_origen),
            KEY ix_pago_reserva (id_reserva, tipo, conciliacion),
            CONSTRAINT fk_pago_mov_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_res) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // Las reservas confirmadas son cobros registrados. Las canceladas con
    // fecha_pago conservan evidencia de cobro, pero no de si hubo reembolso.
    Database::query(
        "INSERT IGNORE INTO reserva_pago_movimiento
            (id_reserva, tipo, valor, fecha_movimiento, metodo_pago, conciliacion, clave_origen)
         SELECT id_res, 'cobro', valor_pagado,
                COALESCE(fecha_pago, fech_res), metodo_pago,
                CASE WHEN estado_pago = 'Cancelada' THEN 'pendiente' ELSE 'confirmado' END,
                CONCAT('historico-cobro-', id_res)
           FROM reserva
          WHERE valor_pagado > 0
            AND (estado_pago = 'Confirmada' OR (estado_pago = 'Cancelada' AND fecha_pago IS NOT NULL))"
    );
};
