-- Migración: agregar device_id a sget_tokens_movil para sesión única por dispositivo
-- Ejecutar una sola vez en XAMPP MariaDB

ALTER TABLE sget_tokens_movil
  ADD COLUMN IF NOT EXISTS device_id VARCHAR(100) NULL COMMENT 'UUID único del dispositivo físico' AFTER dispositivo;

CREATE INDEX IF NOT EXISTS idx_tokens_device ON sget_tokens_movil (id_usu, device_id, revocado_en);
