-- Requerimiento 2: Modelo de Cuenta Única
-- Ejecutar en phpMyAdmin sobre la base de datos del proyecto (ej. proyecto1)

ALTER TABLE `clientes`
  ADD COLUMN `tipo_usuario` ENUM('comprador', 'vendedor') NOT NULL DEFAULT 'comprador'
  COMMENT 'Modo activo: comprar o vender'
  AFTER `rol`;

-- Migrar usuarios existentes según su rol actual
UPDATE `clientes`
  SET `tipo_usuario` = 'vendedor'
  WHERE `rol` = 'vendedor';

UPDATE `clientes`
  SET `tipo_usuario` = 'comprador'
  WHERE `rol` IN ('comprador', 'admin');
