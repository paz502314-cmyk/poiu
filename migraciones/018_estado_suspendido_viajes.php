<?php
/** DESC: Agrega el estado Suspendido conservando todos los viajes existentes. */
declare(strict_types=1);

$migrar = static function (): void {
    Database::query(
        "ALTER TABLE viaje MODIFY COLUMN est_via ENUM('Programado','En curso','Suspendido','Finalizado','Cancelado') NOT NULL DEFAULT 'Programado'"
    );
};
