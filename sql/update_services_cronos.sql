-- =====================================================================
-- Autolavado Cronos Plaza: desactivar servicios viejos e insertar tarifarios
-- Ejecutar DESPUES de alter_services_cronos.sql
-- =====================================================================

USE lavacarcronos;

-- Catalogo anterior (mani / demo)
UPDATE services
SET is_active = 0, sort_order = 100
WHERE name LIKE '%Manicure%' OR name LIKE '%Gelish%' OR name LIKE '%Esculpido%';

INSERT INTO services
    (name, duration_minutes, price, category_key, vehicle_tier, reference_price, sort_order, is_active)
VALUES
(
    'Limpieza profesional de tapiceria (combo premium) — Sedán',
    300,
    50000,
    'tapiceria',
    'sedan',
    NULL,
    10,
    1
),
(
    'Limpieza profesional de tapiceria (combo premium) — SUV 5 puestos',
    360,
    60000,
    'tapiceria',
    'suv_5',
    NULL,
    11,
    1
),
(
    'Limpieza profesional de tapiceria (combo premium) — SUV XL / 7 puestos',
    420,
    70000,
    'tapiceria',
    'suv_xl',
    NULL,
    12,
    1
),
(
    'Autolavado Premium By Lavadítico — Sedán · tarifa regular',
    90,
    13500,
    'lavado_tarifa_regular',
    'sedan',
    NULL,
    20,
    1
),
(
    'Autolavado Premium By Lavadítico — SUV 5 puestos · tarifa regular',
    110,
    16500,
    'lavado_tarifa_regular',
    'suv_5',
    NULL,
    21,
    1
),
(
    'Autolavado Premium By Lavadítico — SUV XL / 7 puestos · tarifa regular',
    130,
    18500,
    'lavado_tarifa_regular',
    'suv_xl',
    NULL,
    22,
    1
),
(
    'Autolavado Premium By Lavadítico — Sedán · efectivo / SINPE movil / transferencia',
    90,
    12000,
    'lavado_precio_efectivo',
    'sedan',
    13500,
    30,
    1
),
(
    'Autolavado Premium By Lavadítico — SUV 5 puestos · efectivo / SINPE movil / transferencia',
    110,
    15000,
    'lavado_precio_efectivo',
    'suv_5',
    16500,
    31,
    1
),
(
    'Autolavado Premium By Lavadítico — SUV XL / 7 puestos · efectivo / SINPE movil / transferencia',
    130,
    17000,
    'lavado_precio_efectivo',
    'suv_xl',
    18500,
    32,
    1
);
