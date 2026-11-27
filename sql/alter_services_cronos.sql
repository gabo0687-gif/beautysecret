-- =====================================================================
-- Autolavado Cronos Plaza: ampliacion de tabla services
-- Ejecutar PRIMERO (phpMyAdmin o CLI). Base: la misma que usa config.php.
-- =====================================================================

USE lavacarcronos;

ALTER TABLE services
    MODIFY COLUMN name VARCHAR(220) NOT NULL;

-- Metadatos de tarifa (orden: nombre -> categoria vehiculo -> duracion/precios)
ALTER TABLE services
    ADD COLUMN category_key VARCHAR(48) NOT NULL DEFAULT 'general' COMMENT 'lavado_tarifa_regular, lavado_precio_efectivo, tapiceria' AFTER name,
    ADD COLUMN vehicle_tier VARCHAR(24) NULL COMMENT 'sedan, suv_5, suv_xl' AFTER category_key;

ALTER TABLE services
    ADD COLUMN reference_price DECIMAL(10,2) NULL COMMENT 'Tarifa regular de referencia (filas efectivo)' AFTER price,
    ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER reference_price;
