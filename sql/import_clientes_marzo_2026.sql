-- =====================================================================
-- Importacion: clientes, placas y ultimo servicio (marzo 2026)
-- Ejecutar TODO el archivo de una vez en phpMyAdmin.
-- Compatible con tablas en latin1 o utf8mb4 (XAMPP).
-- =====================================================================

USE lavacarcronos;

SET @role_cliente = (SELECT id FROM roles WHERE name = 'cliente' LIMIT 1);
SET @staff_id = (
    SELECT u.id FROM users u
    INNER JOIN roles r ON r.id = u.role_id
    WHERE r.name = 'staff' AND u.is_active = 1
    ORDER BY u.id LIMIT 1
);
SET @staff_id = IFNULL(@staff_id, 1);
SET @created_by = @staff_id;

SET @svc_sedan = (
    SELECT id FROM services
    WHERE vehicle_tier = 'sedan' AND category_key = 'lavado_precio_efectivo' AND is_active = 1
    ORDER BY sort_order LIMIT 1
);
SET @svc_suv5 = (
    SELECT id FROM services
    WHERE vehicle_tier = 'suv_5' AND category_key = 'lavado_precio_efectivo' AND is_active = 1
    ORDER BY sort_order LIMIT 1
);
SET @dur_sedan = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_sedan), 90);
SET @dur_suv5 = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_suv5), 110);
SET @pwd_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
SET @email_domain = 'reservas.cronosplaza.local';

DROP TABLE IF EXISTS import_marzo_2026;
CREATE TABLE import_marzo_2026 (
    svc_date DATE NOT NULL,
    slot_time TIME NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    vehicle_tier VARCHAR(10) NOT NULL,
    vehicle_label VARCHAR(120) NOT NULL,
    custom_amount DECIMAL(10,2) NOT NULL,
    plate_display VARCHAR(32) NULL,
    plate2_display VARCHAR(32) NULL,
    email_slug VARCHAR(80) NOT NULL,
    phone_digits VARCHAR(20) NULL,
    phone_last8 CHAR(8) NULL,
    resolved_user_id INT NULL,
    PRIMARY KEY (email_slug),
    KEY idx_import_phone_last8 (phone_last8),
    KEY idx_import_resolved_user (resolved_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO import_marzo_2026 (svc_date, slot_time, full_name, phone, vehicle_tier, vehicle_label, custom_amount, plate_display, plate2_display, email_slug) VALUES
('2026-03-28', '09:00:00', 'Gonzalo', NULL, 'suv_5', 'SUV 5 puestos', 15000.00, NULL, NULL, 'gonzalo_20260328'),
('2026-03-28', '09:30:00', 'Ignacio', NULL, 'suv_5', 'SUV 5 puestos', 12000.00, NULL, NULL, 'ignacio_20260328'),
('2026-03-28', '10:00:00', 'Erik Chavarria', NULL, 'suv_5', 'SUV 5 puestos', 14000.00, NULL, NULL, 'erik_chavarria_20260328'),
('2026-03-28', '10:30:00', 'Maria Luisa', NULL, 'sedan', 'Sedan', 12000.00, NULL, NULL, 'maria_luisa_20260328'),
('2026-03-28', '11:00:00', 'Manuel Venegas', NULL, 'suv_5', 'SUV 5 puestos', 10000.00, NULL, NULL, 'manuel_venegas_20260328'),
('2026-03-28', '11:30:00', 'Wen Chino Plaza Cronos', NULL, 'suv_5', 'SUV 5 puestos', 15000.00, NULL, NULL, 'wen_chino_20260328'),
('2026-03-30', '09:00:00', 'Luis Porras', NULL, 'suv_5', 'SUV 5 puestos', 15000.00, 'BWW-281', NULL, 'luis_porras_20260330'),
('2026-03-30', '09:30:00', 'Kattia Garita', '8918-3665', 'sedan', 'Sedan', 12000.00, 'VGS-068', NULL, 'kattia_garita_20260330'),
('2026-03-30', '10:00:00', 'Rolando Vindas (Ivan Porras)', '8857-5519', 'suv_5', 'SUV 5 puestos', 15000.00, 'BZS-035', NULL, 'rolando_vindas_20260330'),
('2026-03-30', '10:30:00', 'Ian Laurent', '6017-2805', 'suv_5', 'SUV 5 puestos', 17000.00, 'NLS-286', NULL, 'ian_laurent_20260330'),
('2026-03-30', '11:00:00', 'Daniel Rodriguez', '8672-3000', 'suv_5', 'SUV 5 y Pickup', 30000.00, 'ERR-404', 'CL551031', 'daniel_rodriguez_20260330'),
('2026-03-30', '11:30:00', 'Caleb Lopez', '7109-3082', 'suv_5', 'SUV 5 puestos', 12000.00, 'ACE-267', NULL, 'caleb_lopez_20260330'),
('2026-03-30', '12:00:00', 'Adriana Monte', '8304-6953', 'suv_5', 'SUV 5 puestos', 15000.00, 'BKL-505', NULL, 'adriana_monte_20260330'),
('2026-03-30', '12:30:00', 'Mewick Cabalceta', '8349-0158', 'suv_5', 'SUV 5 puestos', 15000.00, NULL, NULL, 'mewick_cabalceta_20260330'),
('2026-03-30', '13:00:00', 'Tomas Jonge (Maria Laura Quesada)', '8343-1223', 'suv_5', 'SUV 5 puestos', 15000.00, 'CBL-069', NULL, 'tomas_jonge_20260330'),
('2026-03-31', '09:00:00', 'Brenda Mora', '8688-3525', 'suv_5', 'SUV 5 puestos', 15000.00, 'KBM-136', NULL, 'brenda_mora_20260331'),
('2026-03-31', '09:30:00', 'Brayan Calvo', '8676-6710', 'sedan', 'Sedan', 10000.00, 'FDM-724', NULL, 'brayan_calvo_20260331'),
('2026-03-31', '10:00:00', 'Tamara Guerrero', '7296-7472', 'suv_5', 'SUV 5 puestos', 15000.00, 'BTC-618', NULL, 'tamara_guerrero_20260331'),
('2026-03-31', '10:30:00', 'Sol Martinez', '8364-0938', 'suv_5', 'SUV 5 puestos', 12000.00, 'BMW-140', NULL, 'sol_martinez_20260331'),
('2026-03-31', '11:00:00', 'Maria Fernanda Castillo', '8313-9510', 'suv_5', 'SUV 5 puestos', 12000.00, 'WYL-021', NULL, 'maria_fernanda_castillo_20260331'),
('2026-03-31', '11:30:00', 'Manuel Leiton', '6247-8002', 'suv_5', 'SUV 5 puestos', 12000.00, 'BRL-100', NULL, 'manuel_leiton_20260331'),
('2026-03-31', '12:00:00', 'Pia Esparrago', '8875-4550', 'suv_5', 'SUV 5 puestos', 22000.00, 'DFN-789', NULL, 'pia_esparrago_20260331'),
('2026-03-31', '12:30:00', 'Fiorella Mendez', '8586-7272', 'suv_5', 'SUV 5 puestos', 15000.00, 'CKF-000', NULL, 'fiorella_mendez_20260331'),
('2026-03-31', '13:00:00', 'Adrian Guzman', NULL, 'suv_5', 'SUV 5 puestos', 16000.00, 'TNM-008', NULL, 'adrian_guzman_20260331'),
('2026-03-31', '13:30:00', 'Manuel Matarrita', '8313-8794', 'sedan', 'Sedan', 10000.00, 'MSY-812', NULL, 'manuel_matarrita_20260331'),
('2026-03-31', '14:00:00', 'Juan Carlos Arredondo', '7133-0001', 'suv_5', 'SUV 5 puestos', 12000.00, 'NSD-566', NULL, 'juan_carlos_arredondo_20260331'),
('2026-03-31', '14:30:00', 'Daniela Jimenez', '8320-9622', 'suv_5', 'SUV 5 puestos', 15000.00, 'CCG-104', NULL, 'daniela_jimenez_20260331');

-- Normalizar telefonos
UPDATE import_marzo_2026
SET phone_digits = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')
WHERE phone IS NOT NULL AND phone <> '';

UPDATE import_marzo_2026
SET phone_last8 = CASE
    WHEN phone_digits IS NOT NULL AND LENGTH(phone_digits) >= 8 THEN RIGHT(phone_digits, 8)
    WHEN phone_digits IS NOT NULL AND phone_digits <> '' THEN phone_digits
    ELSE NULL
END;

UPDATE import_marzo_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.email_slug, '@', @email_domain);

UPDATE import_marzo_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL
  AND i.phone_last8 <> ''
  AND RIGHT(
    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''),
    8
  ) = i.phone_last8;

-- 1) Clientes (no duplicar si ya existe el telefono o el email)
INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active)
SELECT
    x.full_name,
    CONCAT(x.email_slug, '@', @email_domain),
    IFNULL(x.phone, ''),
    @pwd_hash,
    @role_cliente,
    1
FROM (
    SELECT
        MIN(i.email_slug) AS email_slug,
        MAX(i.full_name) AS full_name,
        MAX(IFNULL(i.phone, '')) AS phone,
        MAX(i.phone_last8) AS phone_last8
    FROM import_marzo_2026 AS i
    WHERE i.resolved_user_id IS NULL
    GROUP BY COALESCE(i.phone_last8, i.email_slug)
) AS x
WHERE NOT EXISTS (
    SELECT 1 FROM users AS u
    WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND BINARY u.email = BINARY CONCAT(x.email_slug, '@', @email_domain)
)
AND NOT EXISTS (
    SELECT 1 FROM users AS u
    WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND x.phone_last8 IS NOT NULL
      AND x.phone_last8 <> ''
      AND RIGHT(
        REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''),
        8
      ) = x.phone_last8
);

UPDATE import_marzo_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.email_slug, '@', @email_domain);

UPDATE import_marzo_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL
  AND i.phone_last8 <> ''
  AND RIGHT(
    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''),
    8
  ) = i.phone_last8;

UPDATE users u
INNER JOIN import_marzo_2026 i ON i.resolved_user_id = u.id
SET u.phone = i.phone
WHERE (u.phone IS NULL OR u.phone = '') AND i.phone IS NOT NULL AND i.phone <> '';

-- 2) Placas (principal)
INSERT INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label, is_active)
SELECT
    UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')),
    UPPER(i.plate_display),
    i.resolved_user_id,
    i.vehicle_label,
    1
FROM import_marzo_2026 AS i
WHERE i.resolved_user_id IS NOT NULL
WHERE i.plate_display IS NOT NULL
  AND i.plate_display <> ''
  AND NOT EXISTS (
    SELECT 1 FROM client_plates AS cp
    WHERE BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', ''))
  );

-- Placa secundaria
INSERT INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label, is_active)
SELECT
    UPPER(REPLACE(REPLACE(REPLACE(i.plate2_display, '-', ''), ' ', ''), '/', '')),
    UPPER(i.plate2_display),
    i.resolved_user_id,
    i.vehicle_label,
    1
FROM import_marzo_2026 AS i
WHERE i.resolved_user_id IS NOT NULL
  AND i.plate2_display IS NOT NULL
  AND i.plate2_display <> ''
  AND NOT EXISTS (
    SELECT 1 FROM client_plates AS cp
    WHERE BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(i.plate2_display, '-', ''), ' ', ''), '/', ''))
  );

-- 3) Citas completadas
INSERT INTO appointments (
    client_id,
    plate_id,
    staff_id,
    service_id,
    custom_amount,
    start_datetime,
    end_datetime,
    status,
    notes,
    created_by
)
SELECT
    u.id,
    cp.id,
    @staff_id,
    CASE WHEN i.vehicle_tier = 'sedan' THEN @svc_sedan ELSE @svc_suv5 END,
    i.custom_amount,
    CONCAT(i.svc_date, ' ', i.slot_time),
    DATE_ADD(CONCAT(i.svc_date, ' ', i.slot_time), INTERVAL CASE WHEN i.vehicle_tier = 'sedan' THEN @dur_sedan ELSE @dur_suv5 END MINUTE),
    'completada',
    CONCAT(
        'Importacion historica marzo 2026',
        ' | ', i.vehicle_label,
        ' | Lavado Premium',
        ' | Total colones: ', CAST(i.custom_amount AS UNSIGNED),
        CASE
            WHEN i.plate2_display IS NOT NULL AND i.plate2_display <> ''
            THEN CONCAT(' | Placas: ', UPPER(i.plate_display), ' / ', UPPER(i.plate2_display))
            WHEN i.plate_display IS NOT NULL AND i.plate_display <> ''
            THEN CONCAT(' | Placa: ', UPPER(i.plate_display))
            ELSE ''
        END
    ),
    @created_by
FROM import_marzo_2026 AS i
LEFT JOIN client_plates AS cp ON cp.client_id = i.resolved_user_id
    AND BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(IFNULL(i.plate_display, ''), '-', ''), ' ', ''), '/', ''))
WHERE i.resolved_user_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM appointments AS a
    WHERE a.client_id = i.resolved_user_id
      AND a.start_datetime = CONCAT(i.svc_date, ' ', i.slot_time)
      AND a.status = 'completada'
);

-- Verificacion
SELECT COUNT(DISTINCT resolved_user_id) AS clientes_vinculados FROM import_marzo_2026
WHERE resolved_user_id IS NOT NULL;

SELECT u.full_name, u.phone, a.start_datetime, a.custom_amount, cp.plate_display, i.vehicle_label
FROM appointments AS a
INNER JOIN users AS u ON u.id = a.client_id
INNER JOIN import_marzo_2026 AS i ON i.resolved_user_id = u.id
LEFT JOIN client_plates AS cp ON cp.id = a.plate_id
ORDER BY a.start_datetime, u.full_name;

DROP TABLE IF EXISTS import_marzo_2026;
