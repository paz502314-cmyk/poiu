<?php
/**
 * migraciones/012_sesiones_compartidas.php
 * DESC: Registra presencia de sesiones web y CLI
 */
declare(strict_types=1);

$migrar = static function (): void {
    Database::query("CREATE TABLE IF NOT EXISTS sget_sesiones_compartidas (
        id_sesion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        id_usu INT NOT NULL,
        cliente ENUM('web', 'cli') NOT NULL,
        token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        iniciada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        ultima_actividad DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        cerrada_en DATETIME NULL DEFAULT NULL,
        PRIMARY KEY (id_sesion),
        UNIQUE KEY uq_sget_sesion_token (token_hash),
        KEY idx_sget_sesion_usuario_cliente (id_usu, cliente, cerrada_en, ultima_actividad),
        CONSTRAINT fk_sget_sesion_usuario FOREIGN KEY (id_usu)
            REFERENCES usuario (id_usu) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
};