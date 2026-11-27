-- =====================================================================
-- IMPORTAR DESDE CSV (recomendado: import_paste.php + plantilla_import_servicios.csv)
--
-- OPCION A: subir CSV en import_paste.php (coma o punto y coma, encabezado obligatorio)
-- OPCION B: agregar filas en INSERT de import_paste_staging (abajo) y ejecutar todo
--
-- Reglas:
--   staff_id = 5, created_by = 1
--   start_datetime = fecha + hora del slot
--   end_datetime   = start + 1 hora
--   Telefono y placa sin guiones ni espacios
--   Crea: users, client_plates, appointments, appointment_payments
-- =====================================================================

USE lavacarcronos;

SET @role_cliente = (SELECT id FROM roles WHERE name = 'cliente' LIMIT 1);
SET @staff_id = 5;
SET @created_by = 1;

SET @svc_sedan = (SELECT id FROM services WHERE vehicle_tier = 'sedan' AND category_key = 'lavado_precio_efectivo' AND is_active = 1 ORDER BY sort_order LIMIT 1);
SET @svc_suv5  = (SELECT id FROM services WHERE vehicle_tier = 'suv_5' AND category_key = 'lavado_precio_efectivo' AND is_active = 1 ORDER BY sort_order LIMIT 1);
SET @svc_xl    = (SELECT id FROM services WHERE vehicle_tier = 'suv_xl' AND category_key = 'lavado_precio_efectivo' AND is_active = 1 ORDER BY sort_order LIMIT 1);
SET @pwd_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
SET @email_domain = 'reservas.cronosplaza.local';

DROP TABLE IF EXISTS import_paste_staging;
CREATE TABLE import_paste_staging (
    import_key VARCHAR(100) NOT NULL,
    client_key VARCHAR(80) NOT NULL,
    svc_date DATE NOT NULL,
    slot_time TIME NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    phone_digits VARCHAR(20) NULL,
    phone_last8 CHAR(8) NULL,
    vehicle_tier VARCHAR(10) NOT NULL,
    vehicle_label VARCHAR(120) NOT NULL,
    service_type VARCHAR(60) NOT NULL,
    extras VARCHAR(120) NULL,
    payment_method VARCHAR(80) NOT NULL,
    custom_amount DECIMAL(10,2) NOT NULL,
    notes TEXT NULL,
    staff_attended VARCHAR(255) NULL,
    plate_display VARCHAR(32) NULL,
    plate2_display VARCHAR(32) NULL,
    resolved_user_id INT NULL,
    appointment_id INT NULL,
    PRIMARY KEY (import_key),
    KEY idx_ips_client_key (client_key),
    KEY idx_ips_phone_last8 (phone_last8)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- ===== PEGAR FILAS AQUI (o usar import_paste.php para generarlas) =====
INSERT INTO import_paste_staging (
    import_key, client_key, svc_date, slot_time, full_name, phone,
    vehicle_tier, vehicle_label, service_type, extras, payment_method,
    custom_amount, notes, staff_attended, plate_display, plate2_display
) VALUES
('gonzalo_20260328_000', 'gonzalo_20260328', '2026-03-28', '09:00:00', 'Gonzalo', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Glen, Over y Francini', NULL, NULL),
('ignacio_20260328_001', 'ignacio_20260328', '2026-03-28', '09:30:00', 'Ignacio', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Glen, Over y Francini', NULL, NULL),
('erik_chavarria_20260328_002', 'erik_chavarria_20260328', '2026-03-28', '10:00:00', 'Erik Chavarria', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 14000.00, NULL, 'Glen, Over y Francini', NULL, NULL),
('maria_luisa_20260328_003', 'maria_luisa_20260328', '2026-03-28', '10:30:00', 'Maria Luisa', NULL, 'sedan', 'Sedan', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Glen, Jimmy y Jafet', NULL, NULL),
('manuel_venegas_20260328_004', 'manuel_venegas_20260328', '2026-03-28', '11:00:00', 'Manuel Venegas', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 10000.00, NULL, 'Glen, Jimmy y Jafet', NULL, NULL),
('wen_chino_20260328_005', 'wen_chino_20260328', '2026-03-28', '11:30:00', 'Wen Chino Plaza Cronos', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Glen, Over y Francini', NULL, NULL),
('luis_porras_20260330_000', 'luis_porras_20260330', '2026-03-30', '09:00:00', 'Luis Porras', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado', 'BWW281', NULL),
('kattia_garita_89183665_20260330_001', 'kattia_garita_89183665', '2026-03-30', '09:30:00', 'Kattia Garita', '89183665', 'sedan', 'Sedan', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Over, Steven Picado', 'VGS068', NULL),
('rolando_vindas_88575519_20260330_002', 'rolando_vindas_88575519', '2026-03-30', '10:00:00', 'Rolando Vindas (Ivan Porras)', '88575519', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'BZS035', NULL),
('ian_laurent_60172805_20260330_003', 'ian_laurent_60172805', '2026-03-30', '10:30:00', 'Ian Laurent', '60172805', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 17000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'NLS286', NULL),
('daniel_rodriguez_86723000_20260330_004a', 'daniel_rodriguez_86723000', '2026-03-30', '11:00:00', 'Daniel Rodriguez', '86723000', 'suv_5', 'Suv 5 y Pickup', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'ERR404', NULL),
('daniel_rodriguez_86723000_20260330_004b', 'daniel_rodriguez_86723000', '2026-03-30', '11:30:00', 'Daniel Rodriguez', '86723000', 'suv_5', 'Suv 5 y Pickup', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'CL551031', NULL),
('caleb_lopez_71093082_20260330_005', 'caleb_lopez_71093082', '2026-03-30', '12:00:00', 'Caleb Lopez', '71093082', 'suv_5', 'Suv5', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'ACE267', NULL),
('adriana_monte_83046953_20260330_006', 'adriana_monte_83046953', '2026-03-30', '12:30:00', 'Adriana Monte', '83046953', 'suv_5', 'Suv5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'BKL505', NULL),
('mewick_cabalceta_83490158_20260330_007', 'mewick_cabalceta_83490158', '2026-03-30', '13:00:00', 'Mewick Cabalceta', '83490158', 'suv_5', 'Suv5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado y Axel Jimenez', NULL, NULL),
('tomas_jonge_83431223_20260330_008', 'tomas_jonge_83431223', '2026-03-30', '13:30:00', 'Tomas Jonge (Maria Laura Quesada)', '83431223', 'suv_5', 'Suv5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Over, Steven Picado y Axel Jimenez', 'CBL069', NULL),
('brenda_mora_86883525_20260331_000', 'brenda_mora_86883525', '2026-03-31', '09:00:00', 'Brenda Mora', '86883525', 'suv_5', 'Suv5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Jimmy y Axel', 'KBM136', NULL),
('brayan_calvo_86766710_20260331_001', 'brayan_calvo_86766710', '2026-03-31', '09:30:00', 'Brayan Calvo', '86766710', 'sedan', 'Sedan', 'Lavado Premium', NULL, 'Sinpe con foto', 10000.00, NULL, 'Jimmy y Axel', 'FDM724', NULL),
('tamara_guerrero_72967472_20260331_002', 'tamara_guerrero_72967472', '2026-03-31', '10:00:00', 'Tamara Guerrero', '72967472', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Jimmy y Axel', 'BTC618', NULL),
('sol_martinez_83640938_20260331_003', 'sol_martinez_83640938', '2026-03-31', '10:30:00', 'Sol Martinez', '83640938', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Jimmy y Axel', 'BMW140', NULL),
('maria_fernanda_83139510_20260331_004', 'maria_fernanda_castillo_83139510', '2026-03-31', '11:00:00', 'Maria Fernanda Castillo', '83139510', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Jimmy y Axel', 'WYL021', NULL),
('manuel_leiton_62478002_20260331_005', 'manuel_leiton_62478002', '2026-03-31', '11:30:00', 'Manuel Leiton', '62478002', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Jimmy y Axel', 'BRL100', NULL),
('pia_esparrago_88754550_20260331_006', 'pia_esparrago_88754550', '2026-03-31', '12:00:00', 'Pia Esparrago', '88754550', 'suv_5', 'Suv 5', 'Lavado Premium', 'Cuero', 'Sinpe con foto', 22000.00, NULL, 'Jimmy y Axel', 'DFN789', NULL),
('fiorella_mendez_85867272_20260331_007', 'fiorella_mendez_85867272', '2026-03-31', '12:30:00', 'Fiorella Mendez', '85867272', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Jimmy y Axel', 'CKF000', NULL),
('adrian_guzman_20260331_008', 'adrian_guzman_20260331', '2026-03-31', '13:00:00', 'Adrian Guzman', NULL, 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 16000.00, NULL, 'Jimmy y Axel', 'TNM008', NULL),
('manuel_matarrita_83138794_20260331_009', 'manuel_matarrita_83138794', '2026-03-31', '13:30:00', 'Manuel Matarrita', '83138794', 'sedan', 'Sedan', 'Lavado Premium', NULL, 'Sinpe con foto', 10000.00, NULL, 'Jimmy y Axel', 'MSY812', NULL),
('juan_carlos_71330001_20260331_010', 'juan_carlos_arredondo_71330001', '2026-03-31', '14:00:00', 'Juan Carlos Arredondo', '71330001', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 12000.00, NULL, 'Jimmy y Axel', 'NSD566', NULL),
('daniela_jimenez_83209622_20260331_011', 'daniela_jimenez_83209622', '2026-03-31', '14:30:00', 'Daniela Jimenez', '83209622', 'suv_5', 'Suv 5', 'Lavado Premium', NULL, 'Sinpe con foto', 15000.00, NULL, 'Jimmy y Axel', 'CCG104', NULL);

-- ===== PROCESAMIENTO (no editar salvo staff_id / created_by arriba) =====

UPDATE import_paste_staging
SET phone_digits = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')
WHERE phone IS NOT NULL AND phone <> '';

UPDATE import_paste_staging
SET phone = phone_digits
WHERE phone_digits IS NOT NULL AND phone_digits <> '';

UPDATE import_paste_staging
SET phone_last8 = CASE
    WHEN phone_digits IS NOT NULL AND LENGTH(phone_digits) >= 8 THEN RIGHT(phone_digits, 8)
    WHEN phone_digits IS NOT NULL AND phone_digits <> '' THEN phone_digits
    ELSE NULL END;

-- Placa ya registrada: reutilizar su cliente (no crear usuario duplicado)
UPDATE import_paste_staging i
INNER JOIN client_plates cp ON BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(IFNULL(i.plate_display, ''), '-', ''), ' ', ''), '/', ''))
SET i.resolved_user_id = COALESCE(cp.client_id, i.resolved_user_id)
WHERE i.plate_display IS NOT NULL AND i.plate_display <> ''
  AND cp.client_id IS NOT NULL;

UPDATE import_paste_staging i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = COALESCE(i.resolved_user_id, u.id)
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.client_key, '@', @email_domain);

UPDATE import_paste_staging i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = COALESCE(i.resolved_user_id, u.id)
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL AND i.phone_last8 <> ''
  AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = i.phone_last8;

INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active)
SELECT x.full_name, CONCAT(x.client_key, '@', @email_domain), IFNULL(x.phone, ''), @pwd_hash, @role_cliente, 1
FROM (
    SELECT client_key, MAX(full_name) AS full_name, MAX(IFNULL(phone, '')) AS phone, MAX(phone_last8) AS phone_last8
    FROM import_paste_staging
    WHERE resolved_user_id IS NULL
    GROUP BY client_key
) x
WHERE NOT EXISTS (
    SELECT 1 FROM users u WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND BINARY u.email = BINARY CONCAT(x.client_key, '@', @email_domain)
)
AND NOT EXISTS (
    SELECT 1 FROM users u WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND x.phone_last8 IS NOT NULL AND x.phone_last8 <> ''
      AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = x.phone_last8
);

UPDATE import_paste_staging i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = COALESCE(i.resolved_user_id, u.id)
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.client_key, '@', @email_domain);

UPDATE import_paste_staging i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = COALESCE(i.resolved_user_id, u.id)
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL AND i.phone_last8 <> ''
  AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = i.phone_last8;

-- Reutilizar telefono o placa existente antes de citas (no bloquea nueva cita/pago)
UPDATE import_paste_staging i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = COALESCE(i.resolved_user_id, u.id)
WHERE i.phone_last8 IS NOT NULL AND i.phone_last8 <> ''
  AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone,''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8) = i.phone_last8;

UPDATE import_paste_staging i
INNER JOIN client_plates cp ON BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(IFNULL(i.plate_display, ''), '-', ''), ' ', ''), '/', ''))
SET i.resolved_user_id = COALESCE(i.resolved_user_id, cp.client_id)
WHERE i.plate_display IS NOT NULL AND i.plate_display <> ''
  AND cp.client_id IS NOT NULL;

UPDATE users u
INNER JOIN (
    SELECT resolved_user_id, MAX(IFNULL(phone, '')) AS phone
    FROM import_paste_staging
    WHERE resolved_user_id IS NOT NULL AND phone IS NOT NULL AND phone <> ''
    GROUP BY resolved_user_id
) p ON p.resolved_user_id = u.id
SET u.phone = p.phone
WHERE (u.phone IS NULL OR u.phone = '') AND p.phone <> '';

-- Placa nueva solamente (si ya existe, no insertar ni modificar)
INSERT IGNORE INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label, is_active)
SELECT
    d.plate_normalized,
    d.plate_display,
    d.uid,
    d.vehicle_label,
    1
FROM (
    SELECT
        UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')) AS plate_normalized,
        UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')) AS plate_display,
        i.resolved_user_id AS uid,
        MAX(i.vehicle_label) AS vehicle_label
    FROM import_paste_staging i
    WHERE i.resolved_user_id IS NOT NULL
      AND i.plate_display IS NOT NULL AND i.plate_display <> ''
      AND NOT EXISTS (
          SELECT 1 FROM client_plates cp
          WHERE BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', ''))
      )
    GROUP BY 1, 2, 3
) d;

INSERT INTO appointments (
    client_id, plate_id, staff_id, service_id, custom_amount,
    start_datetime, end_datetime, status, notes, created_by, created_at
)
SELECT
    COALESCE(cp.client_id, i.resolved_user_id),
    cp.id,
    @staff_id,
    CASE
        WHEN i.vehicle_tier = 'sedan' THEN @svc_sedan
        WHEN i.vehicle_tier = 'suv_xl' THEN @svc_xl
        ELSE @svc_suv5
    END,
    i.custom_amount,
    CONCAT(i.svc_date, ' ', i.slot_time),
    DATE_ADD(CONCAT(i.svc_date, ' ', i.slot_time), INTERVAL 1 HOUR),
    'completada',
    CONCAT(
        'Import paste | ', i.import_key,
        ' | ', i.vehicle_label,
        ' | ', i.service_type,
        CASE WHEN i.extras IS NOT NULL AND i.extras <> '' THEN CONCAT(' | Extra: ', i.extras) ELSE '' END,
        ' | Total: ', CAST(i.custom_amount AS UNSIGNED),
        CASE WHEN i.plate_display IS NOT NULL AND i.plate_display <> ''
            THEN CONCAT(' | Placa: ', i.plate_display) ELSE '' END,
        CASE WHEN i.staff_attended IS NOT NULL AND i.staff_attended <> ''
            THEN CONCAT(' | Atendio: ', i.staff_attended) ELSE '' END,
        CASE WHEN i.notes IS NOT NULL AND i.notes <> ''
            THEN CONCAT(' | Obs: ', i.notes) ELSE '' END
    ),
    @created_by,
    CONCAT(i.svc_date, ' ', i.slot_time)
FROM import_paste_staging i
LEFT JOIN client_plates cp ON BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(IFNULL(i.plate_display, ''), '-', ''), ' ', ''), '/', ''))
WHERE COALESCE(cp.client_id, i.resolved_user_id) IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM appointments a
    WHERE a.notes LIKE CONCAT('Import paste | ', i.import_key, '%')
      AND a.status IN ('pendiente','confirmada','completada')
  );

UPDATE import_paste_staging i
INNER JOIN appointments a ON a.notes LIKE CONCAT('Import paste | ', i.import_key, '%')
SET i.appointment_id = a.id
WHERE i.appointment_id IS NULL;

INSERT INTO appointment_payments (appointment_id, amount, method, paid_at, created_at)
SELECT
    i.appointment_id,
    i.custom_amount,
    CASE
        WHEN LOWER(i.payment_method) LIKE '%sinpe%' THEN 'sinpe'
        WHEN LOWER(i.payment_method) LIKE '%tarjeta%' OR LOWER(i.payment_method) LIKE '%card%' THEN 'tarjeta'
        WHEN LOWER(i.payment_method) LIKE '%transfer%' THEN 'transferencia'
        WHEN LOWER(i.payment_method) LIKE '%efectivo%' OR LOWER(i.payment_method) LIKE '%cash%' THEN 'efectivo'
        WHEN LOWER(i.payment_method) LIKE '%regalia%' OR LOWER(i.payment_method) LIKE '%regal%' THEN 'regalia'
        WHEN LOWER(i.payment_method) LIKE '%pendiente%' THEN 'pendiente'
        ELSE 'sinpe'
    END,
    CONCAT(i.svc_date, ' ', i.slot_time),
    CONCAT(i.svc_date, ' ', i.slot_time)
FROM import_paste_staging i
WHERE i.appointment_id IS NOT NULL
  AND LOWER(i.payment_method) NOT LIKE '%pendiente%'
  AND NOT EXISTS (
    SELECT 1 FROM appointment_payments ap
    INNER JOIN appointments a ON a.id = ap.appointment_id
    WHERE a.notes LIKE CONCAT('Import paste | ', i.import_key, '%')
  );

SELECT COUNT(DISTINCT resolved_user_id) AS clientes FROM import_paste_staging;
SELECT COUNT(*) AS citas FROM import_paste_staging WHERE appointment_id IS NOT NULL;
SELECT COUNT(*) AS pagos FROM appointment_payments ap
INNER JOIN import_paste_staging i ON i.appointment_id = ap.appointment_id;

-- DROP TABLE IF EXISTS import_paste_staging;
