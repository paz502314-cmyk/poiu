<?php
/** DESC: Registra identidad, motivos y trazabilidad de devoluciones por no-presentación. */
declare(strict_types=1);

$migrar = static function (): void {
    Database::query(
        "CREATE TABLE IF NOT EXISTS reserva_devolucion (
            id_devolucion BIGINT NOT NULL AUTO_INCREMENT,
            id_reserva INT NOT NULL,
            nombre_solicitante VARCHAR(100) NOT NULL,
            documento_solicitante VARCHAR(30) NOT NULL,
            motivo_solicitud VARCHAR(255) NOT NULL,
            motivo_no_abordo VARCHAR(255) NOT NULL,
            valor DECIMAL(10,2) NOT NULL,
            estado ENUM('confirmada') NOT NULL DEFAULT 'confirmada',
            registrada_por INT NOT NULL,
            fecha_registro DATETIME NOT NULL,
            PRIMARY KEY (id_devolucion),
            UNIQUE KEY uq_devolucion_reserva (id_reserva),
            KEY ix_devolucion_fecha (fecha_registro),
            CONSTRAINT fk_devolucion_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_res) ON DELETE RESTRICT,
            CONSTRAINT fk_devolucion_usuario FOREIGN KEY (registrada_por) REFERENCES usuario (id_usu) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
};
