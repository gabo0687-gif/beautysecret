-- =====================================================================
-- Importacion: clientes, placas y citas (abril 2026)
-- Ejecutar TODO el archivo de una vez en phpMyAdmin.
-- Reutiliza clientes por telefono+nombre (client_key).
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
SET @svc_xl = (
    SELECT id FROM services
    WHERE vehicle_tier = 'suv_xl' AND category_key = 'lavado_precio_efectivo' AND is_active = 1
    ORDER BY sort_order LIMIT 1
);
SET @dur_sedan = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_sedan), 90);
SET @dur_suv5 = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_suv5), 110);
SET @dur_xl = IFNULL((SELECT duration_minutes FROM services WHERE id = @svc_xl), 130);
SET @pwd_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
SET @email_domain = 'reservas.cronosplaza.local';

DROP TABLE IF EXISTS import_abril_2026;
CREATE TABLE import_abril_2026 (
    import_key VARCHAR(90) NOT NULL,
    client_key VARCHAR(80) NOT NULL,
    svc_date DATE NOT NULL,
    slot_time TIME NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    vehicle_tier VARCHAR(10) NOT NULL,
    vehicle_label VARCHAR(120) NOT NULL,
    service_type VARCHAR(40) NOT NULL,
    custom_amount DECIMAL(10,2) NOT NULL,
    plate_display VARCHAR(32) NULL,
    phone_digits VARCHAR(20) NULL,
    phone_last8 CHAR(8) NULL,
    resolved_user_id INT NULL,
    PRIMARY KEY (import_key),
    KEY idx_import_client_key (client_key),
    KEY idx_import_phone_last8 (phone_last8),
    KEY idx_import_resolved_user (resolved_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO import_abril_2026 (import_key, client_key, svc_date, slot_time, full_name, phone, vehicle_tier, vehicle_label, service_type, custom_amount, plate_display) VALUES
('luis_adolfo_calvo_89693737_20260401_000', 'luis_adolfo_calvo_89693737', '2026-04-01', '09:00:00', 'Luis Adolfo Calvo', '8969-3737', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'LCB-001'),
('alberto_pauly_88846038_20260401_001', 'alberto_pauly_88846038', '2026-04-01', '09:30:00', 'Alberto Pauly', '8884-6038', 'suv_5', 'Suv 5', 'Premium', 12000.00, 'CVT-107'),
('maria_isabel_fernandez_88701174_20260401_002', 'maria_isabel_fernandez_88701174', '2026-04-01', '10:00:00', 'Maria Isabel Fernandez', '8870-1174', 'suv_5', 'Suv 5', 'Premium', 10000.00, '793-319'),
('lyaos_guerrero_87236240_20260401_003', 'lyaos_guerrero_87236240', '2026-04-01', '10:30:00', 'Lyaos Guerrero', '8723-6240', 'suv_5', 'Suv 5', 'Premium', 12000.00, 'LYA-420'),
('fabian_vargas_88989201_20260401_004', 'fabian_vargas_88989201', '2026-04-01', '11:00:00', 'Fabian Vargas', '8898-9201', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'BDJ-517'),
('yerlyn_alcaro_86301327_20260401_005', 'yerlyn_alcaro_86301327', '2026-04-01', '11:30:00', 'Yerlyn Alcaro', '8630-1327', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'ZYT-005'),
('david_coto_86342541_20260401_006', 'david_coto_86342541', '2026-04-01', '12:00:00', 'David Coto', '8634-2541', 'sedan', 'Sedan', 'Premium', 15000.00, 'MDV-316'),
('orlando_arnico_83023125_20260401_007', 'orlando_arnico_83023125', '2026-04-01', '12:30:00', 'Orlando Arnico', '8302-3125', 'suv_5', 'Suv 5', 'Premium', 12000.00, 'LND-689'),
('alfonso_filloy_83501360_20260401_008', 'alfonso_filloy_83501360', '2026-04-01', '13:00:00', 'Alfonso Filloy', '8350-1360', 'sedan', 'Sedan', 'Premium', 15000.00, 'FZB-256'),
('alejandra_vbach_85223755_20260401_009', 'alejandra_vbach_85223755', '2026-04-01', '13:30:00', 'Alejandra Vbach', '8522-3755', 'suv_5', 'Suv 5', 'Premium', 10000.00, 'THX-077'),
('rodrigo_oviedo_87861012_20260401_010', 'rodrigo_oviedo_87861012', '2026-04-01', '14:00:00', 'Rodrigo Oviedo', '8786-1012', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'CCK-492'),
('manuel_leiton_62478002_20260401_011', 'manuel_leiton_62478002', '2026-04-01', '14:30:00', 'Manuel Leiton', '6247-8002', 'suv_5', 'Suv 5', 'Externo', 10000.00, 'MLF-275'),
('mauricio_pelecon_83375660_20260401_012', 'mauricio_pelecon_83375660', '2026-04-01', '15:00:00', 'Mauricio Pelecon', '8337-5660', 'suv_5', 'Suv 5', 'Premium', 10000.00, 'AAA-753'),
('alexis_castro_arias_70766754_20260404_000', 'alexis_castro_arias_70766754', '2026-04-04', '09:00:00', 'Alexis Castro Arias', '7076-6754', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'MJC-247'),
('aileen_ibarra_62884108_20260404_001', 'aileen_ibarra_62884108', '2026-04-04', '09:30:00', 'Aileen Ibarra', '6288-4108', 'suv_5', 'Suv 5', 'Premium', 12000.00, NULL),
('ligia_mesen_83401040_20260404_002', 'ligia_mesen_83401040', '2026-04-04', '10:00:00', 'Ligia Mesen', '8340-1040', 'suv_5', 'Suv 5', 'Premium', 10000.00, 'LMM-199'),
('jessi_reyes_87290359_20260404_003', 'jessi_reyes_87290359', '2026-04-04', '10:30:00', 'Jessi Reyes', '8729-0359', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'ACD-786'),
('sergio_aragon_83133471_20260404_004', 'sergio_aragon_83133471', '2026-04-04', '11:00:00', 'Sergio Aragon', '8313-3471', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'ABM-779'),
('hernan_varela_88443653_20260404_005', 'hernan_varela_88443653', '2026-04-04', '11:30:00', 'Hernan Varela', '8844-3653', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'SPX-508'),
('gilbert_gomez_70127805_20260404_006', 'gilbert_gomez_70127805', '2026-04-04', '12:00:00', 'Gilbert Gomez', '7012-7805', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'BZY-540'),

('joshua_madrigal_61219501_20260404_007', 'joshua_madrigal_61219501', '2026-04-04', '12:30:00', 'Joshua Madrigal', '6121-9501', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'ABE-259'),
('allison_leon_60366779_20260404_008', 'allison_leon_60366779', '2026-04-04', '13:00:00', 'Allison Leon', '6036-6779', 'suv_5', 'Suv 5', 'Premium', 12000.00, 'BGY-411'),
('natalia_flores_87519042_20260404_009', 'natalia_flores_87519042', '2026-04-04', '13:30:00', 'Natalia Flores', '8751-9042', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'BXD-745'),
('maria_jose_alfaro_83223797_20260404_010', 'maria_jose_alfaro_83223797', '2026-04-04', '14:00:00', 'Maria Jose Alfaro', '8322-3797', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'ACC-169'),
('asdrubal_mena_71647053_20260404_011', 'asdrubal_mena_71647053', '2026-04-04', '14:30:00', 'Asdrubal Mena', '7164-7053', 'suv_5', 'Pickup', 'Premium', 13000.00, NULL),
('georgina_garcia_83386907_20260406_000', 'georgina_garcia_83386907', '2026-04-06', '09:00:00', 'Georgina Garcia', '8338-6907', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'CCK-963'),
('alfonso_chavez_86576324_20260406_001', 'alfonso_chavez_86576324', '2026-04-06', '09:30:00', 'Alfonso Chavez', '8657-6324', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'HCC-091'),
('gabriela_madrigal_83461089_20260406_002', 'gabriela_madrigal_83461089', '2026-04-06', '10:00:00', 'Gabriela Madrigal', '8346-1089', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'MMP-770'),
('adrian_vega_83451133_20260406_003', 'adrian_vega_83451133', '2026-04-06', '10:30:00', 'Adrian Vega', '8345-1133', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'BVN-223'),
('juan_felipe_valderrama_89220606_20260406_004', 'juan_felipe_valderrama_89220606', '2026-04-06', '11:00:00', 'Juan felipe Valderrama', '8922-0606', 'sedan', 'Sedan', 'Premium', 15000.00, NULL),
('tatiana_carrillo_85830912_20260406_005', 'tatiana_carrillo_85830912', '2026-04-06', '11:30:00', 'Tatiana Carrillo', '8583-0912', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'AAC-105'),
('monica_tinoco_88210124_20260406_006', 'monica_tinoco_88210124', '2026-04-06', '12:00:00', 'Monica Tinoco', '8821-0124', 'suv_xl', 'Suv7', 'Premium', 17000.00, 'XLT-459'),
('carolina_montoya_88799101_20260406_007', 'carolina_montoya_88799101', '2026-04-06', '12:30:00', 'Carolina Montoya', '8879-9101', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'SPS-278'),
('guillermo_fernandez_85048668_20260406_008', 'guillermo_fernandez_85048668', '2026-04-06', '13:00:00', 'Guillermo Fernandez', '8504-8668', 'suv_5', 'Suv5', 'Premium', 15000.00, 'PVG-888'),
('ingrit_fuentes_88475919_20260406_009', 'ingrit_fuentes_88475919', '2026-04-06', '13:30:00', 'Ingrit Fuentes', '8847-5919', 'suv_5', 'Suv 5', 'Premium', 10000.00, 'LVZ-001'),
('eugenio_maasis_60502700_20260406_010', 'eugenio_maasis_60502700', '2026-04-06', '14:00:00', 'Eugenio Maasis', '6050-2700', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'RGY-129'),
('gabrielavalerin_88875790_20260406_011', 'gabrielavalerin_88875790', '2026-04-06', '14:30:00', 'GabrielaValerin', '8887-5790', 'sedan', 'Sedan', 'Premium', 12000.00, 'CVV-222'),
('farid_leon_61961895_20260406_012', 'farid_leon_61961895', '2026-04-06', '15:00:00', 'Farid Leon', '6196-1895', 'suv_5', 'Suv5', 'Premium', 15000.00, 'CBQ-542'),
('victor_dalife_61226605_20260406_013', 'victor_dalife_61226605', '2026-04-06', '15:30:00', 'Victor Dalife', '6122-6605', 'suv_5', 'Suv5', 'Premium', 15000.00, 'ADG-430'),
('carlos_aguilar_88476213_20260406_014', 'carlos_aguilar_88476213', '2026-04-06', '16:00:00', 'Carlos Aguilar', '8847-6213', 'sedan', 'Sedan', 'Premium', 12000.00, 'DSY-774'),

('maria_mathiew_83813096_20260407_000', 'maria_mathiew_83813096', '2026-04-07', '09:00:00', 'Maria Mathiew', '8381-3096', 'suv_5', 'Suv5', 'Premium', 15000.00, 'MMM-772'),
('betty_canas_84006431_20260407_001', 'betty_canas_84006431', '2026-04-07', '09:30:00', 'Betty Cañas', '8400-6431', 'suv_5', 'Suv5', 'Premium', 15000.00, NULL),
('francheska_calderon_72585982_20260407_002', 'francheska_calderon_72585982', '2026-04-07', '10:00:00', 'Francheska calderon', '7258-5982', 'sedan', 'Sedan', 'Premium', 12000.00, 'FGM-068'),
('margot_vasquez_83412456_20260407_003', 'margot_vasquez_83412456', '2026-04-07', '10:30:00', 'Margot Vasquez', '8341-2456', 'suv_5', 'Suv5', 'Premium', 10000.00, 'CBC-947'),
('diego_soza_rojas_84838445_20260407_004', 'diego_soza_rojas_84838445', '2026-04-07', '11:00:00', 'Diego Soza Rojas', '8483-8445', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('marcela_gonzales_20260407_005', 'marcela_gonzales', '2026-04-07', '11:30:00', 'Marcela Gonzales', NULL, 'sedan', 'Sedan', 'Premium', 10000.00, 'BPW-307'),
('karen_88214600_20260407_006', 'karen_88214600', '2026-04-07', '12:00:00', 'Karen', '8821-4600', 'sedan', 'Sedan', 'Premium', 12000.00, '854-751'),
('gil_con_88419564_20260407_007', 'gil_con_88419564', '2026-04-07', '12:30:00', 'Gil Con', '8841-9564', 'suv_5', 'Suv 5', 'Premium', 15000.00, NULL),
('luis_rodriguez_60500570_20260407_008', 'luis_rodriguez_60500570', '2026-04-07', '13:00:00', 'Luis Rodriguez', '6050-0570', 'sedan', 'Sedan', 'Premium', 20000.00, 'ARS-333'),
('moises_perez_83852605_20260407_009', 'moises_perez_83852605', '2026-04-07', '13:30:00', 'Moises Perez', '8385-2605', 'suv_xl', 'suv 7', 'Premium', 17000.00, 'BTH-411'),
('francisco_gonzales_83803749_20260407_010', 'francisco_gonzales_83803749', '2026-04-07', '14:00:00', 'Francisco Gonzales', '8380-3749', 'suv_5', 'Suv 5', 'Premium', 14000.00, 'FPF-001'),
('felipe_jimenez_61008078_20260408_000', 'felipe_jimenez_61008078', '2026-04-08', '09:00:00', 'Felipe Jimenez', '6100-8078', 'suv_5', 'Suv 5', 'Premium', 15000.00, NULL),
('shirley_portuguez_87012740_20260408_001', 'shirley_portuguez_87012740', '2026-04-08', '09:30:00', 'Shirley Portuguez', '8701-2740', 'sedan', 'Sedan', 'Premium', 60000.00, 'PBM-227'),
('mario_hernandez_71182114_20260408_002', 'mario_hernandez_71182114', '2026-04-08', '10:00:00', 'Mario Hernandez', '7118-2114', 'sedan', 'Sedan', 'Premium', 12000.00, 'MCS-104'),
('valeria_silva_87245917_20260408_003', 'valeria_silva_87245917', '2026-04-08', '10:30:00', 'Valeria Silva', '8724-5917', 'sedan', 'Sedan', 'Premium', 15000.00, 'CBD-327'),
('ricardo_leando_88290643_20260408_004', 'ricardo_leando_88290643', '2026-04-08', '11:00:00', 'Ricardo Leando', '8829-0643', 'suv_5', 'Pickup', 'Premium', 16000.00, '485-609'),
('elena_sobreado_88290643_20260408_005', 'elena_sobreado_88290643', '2026-04-08', '11:30:00', 'Elena Sobreado', '8829-0643', 'suv_5', 'Suv 5', 'Premium', 10000.00, 'BRW-569'),
('ximena_85371883_20260408_006', 'ximena_85371883', '2026-04-08', '12:00:00', 'Ximena', '8537-1883', 'suv_5', 'suv5', 'Premium', 12000.00, 'BTH-877'),
('jose_pablo_camacho_84751403_20260408_007', 'jose_pablo_camacho_84751403', '2026-04-08', '12:30:00', 'Jose Pablo Camacho', '8475-1403', 'suv_5', 'suv5', 'Premium', 15000.00, 'CXV-777'),
('eva_89981112_20260408_008', 'eva_89981112', '2026-04-08', '13:00:00', 'Eva', '8998-1112', 'suv_5', 'Suv 5', 'Premium', 5000.00, NULL),

('milagro_trejos_88173456_20260409_000', 'milagro_trejos_88173456', '2026-04-09', '09:00:00', 'Milagro Trejos', '8817-3456', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'IMG-286'),
('fabian_jimenez_86652022_20260409_001', 'fabian_jimenez_86652022', '2026-04-09', '09:30:00', 'Fabian Jimenez', '8665-2022', 'sedan', 'Sedan', 'Premium', 12000.00, 'MAV-919'),
('ariela_brenes_88143005_20260409_002', 'ariela_brenes_88143005', '2026-04-09', '10:00:00', 'Ariela Brenes', '8814-3005', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'BDR-601'),
('doc_m_fernanda_83361844_20260409_003', 'doc_m_fernanda_83361844', '2026-04-09', '10:30:00', 'Doc M Fernanda', '8336-1844', 'sedan', 'Sedan', 'Premium', 12000.00, 'JYF-146'),
('nicidina_60519843_20260409_004', 'nicidina_60519843', '2026-04-09', '11:00:00', 'Nicidina', '6051-9843', 'sedan', 'Sedan', 'Premium', 12000.00, 'RSF-025'),
('luis_valverde_85306083_20260409_005', 'luis_valverde_85306083', '2026-04-09', '11:30:00', 'Luis Valverde', '8530-6083', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'RAD-469'),
('raquel_torres_61630301_20260409_006', 'raquel_torres_61630301', '2026-04-09', '12:00:00', 'Raquel Torres', '6163-0301', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'YVC-345'),
('mariela_perez_88177660_20260409_007', 'mariela_perez_88177660', '2026-04-09', '12:30:00', 'Mariela Perez', '8817-7660', 'suv_5', 'Suv 5', 'Premium', 15000.00, 'BJL-364'),
('daina_83925197_20260409_008', 'daina_83925197', '2026-04-09', '13:00:00', 'Daina', '8392-5197', 'suv_5', 'Suv 5', 'Premium', 15000.00, NULL),
('sparkles_20260409_009', 'sparkles', '2026-04-09', '13:30:00', 'Sparkles', NULL, 'suv_xl', 'buseta', 'Premium', 8000.00, NULL),
('dorian_torres_84545038_20260409_010', 'dorian_torres_84545038', '2026-04-09', '14:00:00', 'Dorian Torres', '8454-5038', 'sedan', 'Sedan', 'Premium', 10000.00, NULL),
('danny_chaves_20260409_011', 'danny_chaves', '2026-04-09', '14:30:00', 'Danny Chaves', NULL, 'suv_5', 'suv5', 'Premium', 15000.00, NULL),
('milena_campos_88279294_20260409_012', 'milena_campos_88279294', '2026-04-09', '15:00:00', 'Milena Campos', '8827-9294', 'suv_5', 'suv5', 'Premium', 16000.00, 'BZL-919'),
('betty_canas_84006431_20260410_000', 'betty_canas_84006431', '2026-04-10', '09:00:00', 'Betty Cañas', '8400-6431', 'suv_5', 'suv5', 'Premium', 15000.00, 'MVP-529'),
('tatiana_arce_84923733_20260410_001', 'tatiana_arce_84923733', '2026-04-10', '09:30:00', 'Tatiana Arce', '8492-3733', 'suv_5', 'suv5', 'Premium', 15000.00, 'TYL-009'),
('sandra_salazar_89233205_20260410_002', 'sandra_salazar_89233205', '2026-04-10', '10:00:00', 'Sandra Salazar', '8923-3205', 'suv_5', 'suv5', 'Premium', 15000.00, 'SSZ-008'),
('cinthia_salazar_87026557_20260410_003', 'cinthia_salazar_87026557', '2026-04-10', '10:30:00', 'Cinthia Salazar', '8702-6557', 'suv_5', 'Suv5', 'Premium', 15000.00, 'KTY-234'),
('carla_aguero_83200391_20260410_004', 'carla_aguero_83200391', '2026-04-10', '11:00:00', 'Carla Agüero', '8320-0391', 'suv_5', 'Suv5', 'Premium', 15000.00, 'CRL-107'),
('carla_aguero_83200391_20260410_005', 'carla_aguero_83200391', '2026-04-10', '11:30:00', 'Carla Agüero', '8320-0391', 'suv_5', 'Suv5', 'Premium', 15000.00, NULL),
('karla_campos_70700551_20260410_006', 'karla_campos_70700551', '2026-04-10', '12:00:00', 'Karla Campos', '7070-0551', 'suv_5', 'Suv5', 'Premium', 15000.00, 'TEV-222'),

('milena_campos_88279294_20260410_007', 'milena_campos_88279294', '2026-04-10', '12:30:00', 'Milena Campos', '8827-9294', 'suv_5', 'Suv5', 'Premium', 15000.00, NULL),
('diego_zuniga_83163428_20260411_000', 'diego_zuniga_83163428', '2026-04-11', '09:00:00', 'Diego Zuñiga', '8316-3428', 'suv_xl', 'Suv7', 'Premium', 17000.00, 'DKC-253'),
('abraham_alvarado_85496523_20260411_001', 'abraham_alvarado_85496523', '2026-04-11', '09:30:00', 'Abraham Alvarado', '8549-6523', 'sedan', 'Sedan', 'Premium', 12000.00, 'BKD-195'),
('alejandro_badilla_64772646_20260411_002', 'alejandro_badilla_64772646', '2026-04-11', '10:00:00', 'Alejandro Badilla', '6477-2646', 'suv_5', 'Suv5', 'Premium', 15000.00, '864-413'),
('david_morales_89239288_20260411_003', 'david_morales_89239288', '2026-04-11', '10:30:00', 'David Morales', '8923-9288', 'suv_5', 'Suv5', 'Premium', 15000.00, 'DVK-359'),
('saul_fabiola_87100760_20260411_004', 'saul_fabiola_87100760', '2026-04-11', '11:00:00', 'Saul/Fabiola', '8710-0760', 'suv_5', 'Suv5', 'Premium', 15000.00, 'ACZ-457'),
('tatiana_70131699_20260411_005', 'tatiana_70131699', '2026-04-11', '11:30:00', 'Tatiana', '7013-1699', 'suv_5', 'Suv5', 'Premium', 15000.00, 'DMV-345'),
('gonzalo_83501324_20260411_006', 'gonzalo_83501324', '2026-04-11', '12:00:00', 'Gonzalo', '8350-1324', 'suv_5', 'Suv5', 'Premium', 15000.00, 'LCN-974'),
('rolando_chan_83439005_20260411_007', 'rolando_chan_83439005', '2026-04-11', '12:30:00', 'Rolando Chan', '8343-9005', 'suv_5', 'Suv5', 'Premium', 15000.00, 'YZZ-888'),
('luis_rodriguez_60500570_20260411_008', 'luis_rodriguez_60500570', '2026-04-11', '13:00:00', 'Luis Rodriguez', '6050-0570', 'sedan', 'sedan', 'Premium', 9000.00, NULL),
('alexander_robles_88336892_20260411_009', 'alexander_robles_88336892', '2026-04-11', '13:30:00', 'Alexander Robles', '8833-6892', 'suv_5', 'Suv5', 'Premium', 15000.00, '306-707'),
('irene_60597522_20260413_000', 'irene_60597522', '2026-04-13', '09:00:00', 'Irene', '6059-7522', 'suv_5', 'Suv5', 'Premium', 15000.00, 'GNC-182'),
('rodrigo_jimenez_60488903_20260413_001', 'rodrigo_jimenez_60488903', '2026-04-13', '09:30:00', 'Rodrigo Jimenez', '6048-8903', 'sedan', 'Sedan', 'Premium', 12000.00, 'TCR-052'),
('fabiola_hidalgo_85893852_20260413_002', 'fabiola_hidalgo_85893852', '2026-04-13', '10:00:00', 'Fabiola Hidalgo', '8589-3852', 'suv_5', 'Suv5', 'Premium', 15000.00, 'BWT-721'),
('paula_carbajal_87195713_20260413_003', 'paula_carbajal_87195713', '2026-04-13', '10:30:00', 'Paula Carbajal', '8719-5713', 'suv_5', 'Suv5', 'Premium', 15000.00, '690-350'),
('edgar_mendez_88258912_20260413_004', 'edgar_mendez_88258912', '2026-04-13', '11:00:00', 'Edgar Mendez', '8825-8912', 'suv_5', 'Suv5', 'Premium', 15000.00, 'MMV-179'),
('nicolas_rojas_83242599_20260413_005', 'nicolas_rojas_83242599', '2026-04-13', '11:30:00', 'Nicolas Rojas', '8324-2599', 'sedan', 'sedan', 'Premium', 12000.00, '7221-6685'),
('carolina_83277708_20260413_006', 'carolina_83277708', '2026-04-13', '12:00:00', 'Carolina', '8327-7708', 'sedan', 'Sedan', 'Premium', 10000.00, 'CNF-321'),
('ivett_quesada_83765783_20260413_007', 'ivett_quesada_83765783', '2026-04-13', '12:30:00', 'Ivett Quesada', '8376-5783', 'sedan', 'Sedan', 'Premium', 12000.00, 'VTT-141'),
('josue_monge_83326377_20260413_008', 'josue_monge_83326377', '2026-04-13', '13:00:00', 'Josue Monge', '8332-6377', 'suv_5', 'Suv5', 'Premium', 15000.00, 'MDV-037'),

('rafael_viu_88171731_20260414_000', 'rafael_viu_88171731', '2026-04-14', '09:00:00', 'Rafael Viu', '8817-1731', 'suv_5', 'Suv5', 'Premium', 15000.00, 'ABJ-690'),
('fabio_murillo_83198615_20260414_001', 'fabio_murillo_83198615', '2026-04-14', '09:30:00', 'Fabio Murillo', '8319-8615', 'suv_5', 'Suv5', 'Premium', 15000.00, 'FFM-913'),
('alexandra_hernandez_88670320_20260414_002', 'alexandra_hernandez_88670320', '2026-04-14', '10:00:00', 'Alexandra Hernandez', '8867-0320', 'sedan', 'Sedan', 'Premium', 12000.00, 'DPD-029'),
('lorena_lemus_87233808_20260414_003', 'lorena_lemus_87233808', '2026-04-14', '10:30:00', 'Lorena Lemus', '8723-3808', 'suv_xl', 'Suv7', 'Premium', 17000.00, 'FPL-884'),
('monserrat_83887683_20260414_004', 'monserrat_83887683', '2026-04-14', '11:00:00', 'Monserrat', '8388-7683', 'suv_5', 'suv5', 'Premium', 15000.00, 'BYR-441'),
('pablo_castillo_88296527_20260414_005', 'pablo_castillo_88296527', '2026-04-14', '11:30:00', 'Pablo Castillo', '8829-6527', 'suv_5', 'suv5', 'Premium', 15000.00, 'BKJ-207'),
('laura_morera_88463761_20260414_006', 'laura_morera_88463761', '2026-04-14', '12:00:00', 'Laura Morera', '8846-3761', 'suv_5', 'suv5', 'Premium', 15000.00, '843-720'),
('esteban_saborio_88724390_20260414_007', 'esteban_saborio_88724390', '2026-04-14', '12:30:00', 'Esteban Saborio', '8872-4390', 'suv_5', 'suv5', 'Premium', 15000.00, 'BXS-216'),
('toni_gallego_61363944_20260414_008', 'toni_gallego_61363944', '2026-04-14', '13:00:00', 'Toni Gallego', '6136-3944', 'suv_5', 'suv5', 'Premium', 15000.00, '341-862'),
('carlos_romero_72144889_20260415_000', 'carlos_romero_72144889', '2026-04-15', '09:00:00', 'Carlos Romero', '7214-4889', 'sedan', 'sedan', 'Premium', 12000.00, 'RMF-012'),
('andres_gamboa_87439330_20260415_001', 'andres_gamboa_87439330', '2026-04-15', '09:30:00', 'Andres Gamboa', '8743-9330', 'suv_5', 'suv5', 'Premium', 15000.00, 'BTT-158'),
('carolina_chacon_88724369_20260415_002', 'carolina_chacon_88724369', '2026-04-15', '10:00:00', 'Carolina Chacon', '8872-4369', 'sedan', 'sedan', 'Premium', 12000.00, NULL),
('cristian_chavarria_86547557_20260415_003', 'cristian_chavarria_86547557', '2026-04-15', '10:30:00', 'Cristian Chavarria', '8654-7557', 'sedan', 'sedan', 'Premium', 12000.00, 'ACC-112'),
('javier_mayorga_87047376_20260416_000', 'javier_mayorga_87047376', '2026-04-16', '09:00:00', 'Javier Mayorga', '8704-7376', 'sedan', 'sedan', 'Premium', 12000.00, NULL),
('manrique_nieto_dona_olga_20260416_001', 'manrique_nieto_dona_olga', '2026-04-16', '09:30:00', 'Manrique Nieto doña Olga', NULL, 'sedan', 'sedan', 'Premium', 10000.00, NULL),
('julio_esquivel_87073264_20260416_002', 'julio_esquivel_87073264', '2026-04-16', '10:00:00', 'Julio Esquivel', '8707-3264', 'suv_5', 'suv5', 'Premium', 15000.00, NULL),
('silvia_hija_dona_olga_20260416_003', 'silvia_hija_dona_olga', '2026-04-16', '10:30:00', 'Silvia Hija doña Olga', NULL, 'suv_5', 'suv5', 'Premium', 12000.00, NULL),
('natalia_84345449_20260416_004', 'natalia_84345449', '2026-04-16', '11:00:00', 'Natalia', '8434-5449', 'suv_5', 'suv5', 'Premium', 15000.00, 'BVQ-825'),
('elizabeth_villalta_88298934_20260416_005', 'elizabeth_villalta_88298934', '2026-04-16', '11:30:00', 'Elizabeth Villalta', '8829-8934', 'suv_5', 'suv5', 'Premium', 15000.00, 'JLV-127'),
('vanessa_villalobos_84688892_20260417_000', 'vanessa_villalobos_84688892', '2026-04-17', '09:00:00', 'Vanessa Villalobos', '8468-8892', 'suv_5', 'suv5', 'Premium', 12000.00, 'JCV-010'),

('luis_rodriguez_60500570_20260417_001', 'luis_rodriguez_60500570', '2026-04-17', '09:30:00', 'Luis Rodriguez', '6050-0570', 'suv_5', 'suv5', 'Premium', 15000.00, NULL),
('cinthia_guevara_87308128_20260417_002', 'cinthia_guevara_87308128', '2026-04-17', '10:00:00', 'Cinthia Guevara', '8730-8128', 'suv_5', 'suv5', 'Premium', 15000.00, 'TCR-189'),
('luis_rodriguez_60500570_20260417_003', 'luis_rodriguez_60500570', '2026-04-17', '10:30:00', 'Luis Rodriguez', '6050-0570', 'suv_5', 'suv5', 'Premium', 10000.00, NULL),
('aldo_iglesini_88510000_20260417_004', 'aldo_iglesini_88510000', '2026-04-17', '11:00:00', 'Aldo Iglesini', '8851-0000', 'suv_5', 'suv5', 'Premium', 7000.00, NULL),
('ana_victoria_85436818_20260418_000', 'ana_victoria_85436818', '2026-04-18', '09:00:00', 'Ana Victoria', '8543-6818', 'suv_5', 'Suv5', 'Premium', 15000.00, 'BLW-409'),
('esteban_cespedes_89874234_20260418_001', 'esteban_cespedes_89874234', '2026-04-18', '09:30:00', 'Esteban Cespedes', '8987-4234', 'suv_5', 'Suv5', 'Premium', 15000.00, 'BXW-314'),
('marcela_porras_83431889_20260418_002', 'marcela_porras_83431889', '2026-04-18', '10:00:00', 'Marcela Porras', '8343-1889', 'suv_5', 'Suv5', 'Premium', 15000.00, 'PSH-100'),
('rolando_corrales_88420304_20260418_003', 'rolando_corrales_88420304', '2026-04-18', '10:30:00', 'Rolando Corrales', '8842-0304', 'sedan', 'Sedan', 'Premium', 12000.00, 'BMX-767'),
('maria_isabel_88701174_20260418_004', 'maria_isabel_88701174', '2026-04-18', '11:00:00', 'Maria Isabel', '8870-1174', 'sedan', 'Sedan', 'Premium', 10000.00, NULL),
('julia_barrantes_87251305_20260418_005', 'julia_barrantes_87251305', '2026-04-18', '11:30:00', 'Julia Barrantes', '8725-1305', 'sedan', 'Sedan', 'Premium', 12000.00, 'CCT-414'),
('rodrigo_lopez_89440046_20260418_006', 'rodrigo_lopez_89440046', '2026-04-18', '12:00:00', 'Rodrigo Lopez', '8944-0046', 'sedan', 'Sedan', 'Premium', 12000.00, 'RYT-244'),
('aldo_iglesini_88510000_20260418_007', 'aldo_iglesini_88510000', '2026-04-18', '12:30:00', 'Aldo Iglesini', '8851-0000', 'suv_5', 'suv5', 'Premium', 7000.00, NULL),
('francini_lara_88862263_20260418_008', 'francini_lara_88862263', '2026-04-18', '13:00:00', 'Francini Lara', '8886-2263', 'sedan', 'Sedan', 'Premium', 12000.00, 'CC6-217'),
('sebastian_guell_72125610_20260418_009', 'sebastian_guell_72125610', '2026-04-18', '13:30:00', 'Sebastian Guell', '7212-5610', 'suv_5', 'suv 5', 'Premium', 15000.00, 'VVF-007'),
('cristian_jimenez_88409311_20260418_010', 'cristian_jimenez_88409311', '2026-04-18', '14:00:00', 'Cristian Jimenez', '8840-9311', 'suv_5', 'suv 5', 'Premium', 15000.00, 'JJM-323'),
('rolando_chan_83439005_20260418_011', 'rolando_chan_83439005', '2026-04-18', '14:30:00', 'Rolando Chan', '8343-9005', 'suv_5', 'suv 5', 'Premium', 15000.00, 'RCH-886'),
('gabriel_tierras_del_este_20260418_012', 'gabriel_tierras_del_este', '2026-04-18', '15:00:00', 'Gabriel Tierras del Este', NULL, 'suv_5', 'suv5', 'Premium', 12000.00, NULL),
('francheska_calderon_72585982_20260420_000', 'francheska_calderon_72585982', '2026-04-20', '09:00:00', 'Francheska calderon', '7258-5982', 'suv_5', 'suv5', 'Pulido', 100000.00, NULL),
('luis_tenorio_71092500_20260420_001', 'luis_tenorio_71092500', '2026-04-20', '09:30:00', 'Luis Tenorio', '7109-2500', 'suv_5', 'suv5', 'Premium', 15000.00, 'BVQ-022'),
('melissa_sandi_60295192_20260420_002', 'melissa_sandi_60295192', '2026-04-20', '10:00:00', 'Melissa Sandi', '6029-5192', 'sedan', 'sedan', 'Premium', 12000.00, 'BPG-084'),

('ruddy_zuniga_70105389_20260420_003', 'ruddy_zuniga_70105389', '2026-04-20', '10:30:00', 'Ruddy Zuñiga', '7010-5389', 'sedan', 'Sedan', 'Premium', 10000.00, NULL),
('marcela_gonzales_85496868_20260420_004', 'marcela_gonzales_85496868', '2026-04-20', '11:00:00', 'Marcela Gonzales', '8549-6868', 'sedan', 'Sedan', 'Premium', 12000.00, 'BPW-307'),
('luis_garita_87351277_20260420_005', 'luis_garita_87351277', '2026-04-20', '11:30:00', 'Luis Garita', '8735-1277', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('jaqui_figueroa_88069708_20260420_006', 'jaqui_figueroa_88069708', '2026-04-20', '12:00:00', 'Jaqui Figueroa', '8806-9708', 'suv_5', 'suv5', 'Premium', 14000.00, NULL),
('francisco_gonzales_83803749_20260420_007', 'francisco_gonzales_83803749', '2026-04-20', '12:30:00', 'Francisco Gonzales', '8380-3749', 'suv_5', 'suv5', 'Premium', 14000.00, 'FPF-001'),
('julian_salazar_88621679_20260420_008', 'julian_salazar_88621679', '2026-04-20', '13:00:00', 'Julian Salazar', '8862-1679', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('randall_gonzalez_88215357_20260421_000', 'randall_gonzalez_88215357', '2026-04-21', '09:00:00', 'Randall Gonzalez', '8821-5357', 'suv_5', 'suv5', 'Premium', 15000.00, 'BMV-796'),
('ian_laurent_60172806_20260421_001', 'ian_laurent_60172806', '2026-04-21', '09:30:00', 'Ian Laurent', '6017-2806', 'suv_5', 'suv5', 'Premium', 15500.00, 'NLS-286'),
('georgina_garcia_83386907_20260421_002', 'georgina_garcia_83386907', '2026-04-21', '10:00:00', 'Georgina Garcia', '8338-6907', 'suv_5', 'suv5', 'Premium', 15000.00, 'CCK-963'),
('randall_gonzalez_88215357_20260421_003', 'randall_gonzalez_88215357', '2026-04-21', '10:30:00', 'Randall Gonzalez', '8821-5357', 'suv_5', 'suv5', 'Premium', 15000.00, 'FRR-161'),
('julio_esquivel_87073264_20260421_004', 'julio_esquivel_87073264', '2026-04-21', '11:00:00', 'Julio Esquivel', '8707-3264', 'sedan', 'Sedan', 'Premium', 12000.00, 'JAE-007'),
('gonzalo_esposa_83501324_20260421_005', 'gonzalo_esposa_83501324', '2026-04-21', '11:30:00', 'Gonzalo Esposa', '8350-1324', 'suv_5', 'suv5', 'Premium', 15000.00, 'LCN-479'),
('alexandra_lizano_71028983_20260421_006', 'alexandra_lizano_71028983', '2026-04-21', '12:00:00', 'Alexandra Lizano', '7102-8983', 'suv_5', 'suv5', 'Premium', 15000.00, 'LZN-908'),
('javier_leon_89827979_20260422_000', 'javier_leon_89827979', '2026-04-22', '09:00:00', 'Javier Leon', '8982-7979', 'suv_5', 'suv5', 'Premium', 15000.00, 'DFL-110'),
('maikol_maribel_20260422_001', 'maikol_maribel', '2026-04-22', '09:30:00', 'Maikol Maribel', NULL, 'sedan', 'Sedan', 'Premium', 5000.00, NULL),
('maria_jose_gonzales_88747736_20260422_002', 'maria_jose_gonzales_88747736', '2026-04-22', '10:00:00', 'Maria Jose Gonzales', '8874-7736', 'suv_5', 'suv 5', 'Premium', 15000.00, 'RVG-022'),
('daniela_cespedez_72971727_20260422_003', 'daniela_cespedez_72971727', '2026-04-22', '10:30:00', 'Daniela Cespedez', '7297-1727', 'suv_5', 'suv 5', 'Premium', 15000.00, 'BZS-052'),
('daniel_rodriguez_86723000_20260422_004', 'daniel_rodriguez_86723000', '2026-04-22', '11:00:00', 'Daniel Rodriguez', '8672-3000', 'suv_5', 'suv 5', 'Premium', 15000.00, 'ERR-404'),
('gabriela_prado_88794387_20260422_005', 'gabriela_prado_88794387', '2026-04-22', '11:30:00', 'Gabriela Prado', '8879-4387', 'suv_5', 'suv 5', 'Premium', 12000.00, 'GBY-214'),
('tatiana_carrillo_85830912_20260422_006', 'tatiana_carrillo_85830912', '2026-04-22', '12:00:00', 'Tatiana Carrillo', '8583-0912', 'suv_5', 'suv5', 'Premium', 15000.00, 'AAC-105'),

('sofia_mora_88515523_20260422_007', 'sofia_mora_88515523', '2026-04-22', '12:30:00', 'Sofia Mora', '8851-5523', 'sedan', 'Sedan', 'Premium', 12000.00, 'BTX-661'),
('naty_rozzoto_88433109_20260422_008', 'naty_rozzoto_88433109', '2026-04-22', '13:00:00', 'Naty Rozzoto', '8843-3109', 'suv_xl', 'suv7', 'Premium', 17000.00, NULL),
('anayanci_ramirez_88736841_20260422_009', 'anayanci_ramirez_88736841', '2026-04-22', '13:30:00', 'Anayanci Ramirez', '8873-6841', 'sedan', 'Sedan', 'Premium', 10000.00, NULL),
('gustavo_araya_72252207_20260422_010', 'gustavo_araya_72252207', '2026-04-22', '14:00:00', 'Gustavo Araya', '7225-2207', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('monica_chan_83098651_20260422_011', 'monica_chan_83098651', '2026-04-22', '14:30:00', 'Monica Chan', '8309-8651', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('karen_gregory_88214600_20260422_012', 'karen_gregory_88214600', '2026-04-22', '15:00:00', 'Karen Gregory', '8821-4600', 'sedan', 'Sedan', 'Premium', 12000.00, '854-751'),
('edgar_mendez_88258912_20260423_000', 'edgar_mendez_88258912', '2026-04-23', '09:00:00', 'Edgar Mendez', '8825-8912', 'suv_xl', 'suv7', 'Premium', 17000.00, NULL),
('daniel_herrera_84171359_20260423_001', 'daniel_herrera_84171359', '2026-04-23', '09:30:00', 'Daniel Herrera', '8417-1359', 'suv_5', 'suv5', 'Premium', 17000.00, 'DHZ-010'),
('hazel_cerdas_87071119_20260423_002', 'hazel_cerdas_87071119', '2026-04-23', '10:00:00', 'Hazel Cerdas', '8707-1119', 'suv_xl', 'suv7', 'Premium', 15000.00, 'SXL-134'),
('joshua_sanchez_83109971_20260423_003', 'joshua_sanchez_83109971', '2026-04-23', '10:30:00', 'Joshua Sanchez', '8310-9971', 'suv_5', 'suv5', 'Premium', 15000.00, 'JGM-002'),
('justin_20260424_000', 'justin', '2026-04-24', '09:00:00', 'Justin', NULL, 'sedan', 'moti', 'Premium', 5000.00, NULL),
('mary_mendez_89957395_20260424_001', 'mary_mendez_89957395', '2026-04-24', '09:30:00', 'Mary Mendez', '8995-7395', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('catalina_luna_88301539_20260424_002', 'catalina_luna_88301539', '2026-04-24', '10:00:00', 'Catalina Luna', '8830-1539', 'sedan', 'Sedan', 'Premium', 12000.00, 'FFL-138'),
('mario_hernandez_71182114_20260424_003', 'mario_hernandez_71182114', '2026-04-24', '10:30:00', 'Mario Hernandez', '7118-2114', 'sedan', 'Sedan', 'Premium', 12000.00, 'MCS-104'),
('lorena_lemus_87233808_20260424_004', 'lorena_lemus_87233808', '2026-04-24', '11:00:00', 'Lorena Lemus', '8723-3808', 'suv_xl', 'suv7', 'Premium', 17000.00, 'HYQ-168'),
('aldo_iglesini_88510000_20260424_005', 'aldo_iglesini_88510000', '2026-04-24', '11:30:00', 'Aldo Iglesini', '8851-0000', 'suv_5', 'suv5', 'Premium', 13000.00, 'QQQ-171'),
('maritza_segura_89238651_20260424_006', 'maritza_segura_89238651', '2026-04-24', '12:00:00', 'Maritza Segura', '8923-8651', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('dani_chen_84449444_20260424_007', 'dani_chen_84449444', '2026-04-24', '12:30:00', 'Dani Chen', '8444-9444', 'suv_5', 'suv5', 'Premium', 10000.00, NULL),
('geovanny_vindas_20260424_008', 'geovanny_vindas', '2026-04-24', '13:00:00', 'Geovanny Vindas', NULL, 'suv_5', 'suv5', 'Premium', 15000.00, NULL),
('henry_tacsan_20260425_000', 'henry_tacsan', '2026-04-25', '09:00:00', 'Henry Tacsan', NULL, 'suv_5', 'suv5', 'Premium', 15000.00, NULL),

('esteban_martinez_85084691_20260425_001', 'esteban_martinez_85084691', '2026-04-25', '09:30:00', 'Esteban Martinez', '8508-4691', 'sedan', 'Sedan', 'Premium', 12000.00, 'BQF-085'),
('alberto_pauly_88846038_20260425_002', 'alberto_pauly_88846038', '2026-04-25', '10:00:00', 'Alberto Pauly', '8884-6038', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('naty_romano_20260425_003', 'naty_romano', '2026-04-25', '10:30:00', 'Naty Romano', NULL, 'suv_5', 'suv5', 'Premium', 15000.00, NULL),
('selma_pereira_89179989_20260425_004', 'selma_pereira_89179989', '2026-04-25', '11:00:00', 'Selma Pereira', '8917-9989', 'sedan', 'Sedan', 'Premium', 12000.00, NULL),
('hernan_varela_88443653_20260425_005', 'hernan_varela_88443653', '2026-04-25', '11:30:00', 'Hernan Varela', '8844-3653', 'suv_5', 'suv5', 'Premium', 15000.00, 'SPX-508'),
('adrian_guzman_88317449_20260425_006', 'adrian_guzman_88317449', '2026-04-25', '12:00:00', 'Adrian Guzman', '8831-7449', 'suv_5', 'suv5', 'Premium', 15000.00, 'TNM-008'),
('aldo_iglesini_88510000_20260425_007', 'aldo_iglesini_88510000', '2026-04-25', '12:30:00', 'Aldo Iglesini', '8851-0000', 'suv_5', 'suv5', 'Premium', 13000.00, NULL),
('evelyn_salas_88808063_20260425_008', 'evelyn_salas_88808063', '2026-04-25', '13:00:00', 'Evelyn Salas', '8880-8063', 'suv_5', 'suv5', 'Premium', 8500.00, NULL),
('juan_carlos_carvajal_87460545_20260425_009', 'juan_carlos_carvajal_87460545', '2026-04-25', '13:30:00', 'Juan Carlos Carvajal', '8746-0545', 'suv_5', 'suv5', 'Premium', 15000.00, 'RCC-183'),
('julio_sanchez_83972027_20260425_010', 'julio_sanchez_83972027', '2026-04-25', '14:00:00', 'Julio Sanchez', '8397-2027', 'suv_5', 'suv5', 'Premium', 15000.00, 'GSQ-007'),
('gabriela_delgado_84958519_20260427_000', 'gabriela_delgado_84958519', '2026-04-27', '09:00:00', 'Gabriela Delgado', '8495-8519', 'sedan', 'sedan', 'Premium', 12000.00, 'VNG-888'),
('betty_canas_84006431_20260427_001', 'betty_canas_84006431', '2026-04-27', '09:30:00', 'Betty Cañas', '8400-6431', 'suv_xl', 'suv7', 'Premium', 15000.00, 'TPC-283'),
('maikol_maribel_20260427_002', 'maikol_maribel', '2026-04-27', '10:00:00', 'Maikol Maribel', NULL, 'sedan', 'Sedan', 'Premium', 5000.00, NULL),
('juan_diego_cardenas_87125811_20260427_003', 'juan_diego_cardenas_87125811', '2026-04-27', '10:30:00', 'Juan Diego Cardenas', '8712-5811', 'suv_xl', 'suv7', 'Premium', 17000.00, NULL),
('betty_canas_84006431_20260427_004', 'betty_canas_84006431', '2026-04-27', '11:00:00', 'Betty Cañas', '8400-6431', 'suv_5', 'suv5', 'Premium', 15000.00, 'MVP-116'),
('gustavo_jimenez_83883400_20260427_005', 'gustavo_jimenez_83883400', '2026-04-27', '11:30:00', 'Gustavo Jimenez', '8388-3400', 'suv_5', 'suv5', 'Premium', 15000.00, 'GJV-120'),
('alexei_linkiner_85370304_20260427_006', 'alexei_linkiner_85370304', '2026-04-27', '12:00:00', 'Alexei Linkiner', '8537-0304', 'sedan', 'sedan', 'Premium', 12000.00, 'HZL-005'),
('luis_rodriguez_60500570_20260427_007', 'luis_rodriguez_60500570', '2026-04-27', '12:30:00', 'Luis Rodriguez', '6050-0570', 'sedan', 'sedan', 'Premium', 15000.00, NULL),
('emiliano_fernandez_87031964_20260427_008', 'emiliano_fernandez_87031964', '2026-04-27', '13:00:00', 'Emiliano Fernandez', '8703-1964', 'suv_5', 'suv5', 'Premium', 15000.00, '386-631'),
('valentina_rodriguez_70166365_20260428_000', 'valentina_rodriguez_70166365', '2026-04-28', '09:00:00', 'Valentina Rodriguez', '7016-6365', 'suv_5', 'suv5', 'Premium', 15000.00, 'VRN-528'),

('karla_campos_70700551_20260428_001', 'karla_campos_70700551', '2026-04-28', '09:30:00', 'Karla Campos', '7070-0551', 'suv_5', 'suv5', 'Premium', 15000.00, 'TEV-222'),
('juan_pablo_miranda_86519680_20260428_002', 'juan_pablo_miranda_86519680', '2026-04-28', '10:00:00', 'Juan Pablo Miranda', '8651-9680', 'suv_5', 'suv5', 'Premium', 15000.00, 'BCF-821'),
('gabriel_tierras_del_este_20260429_000', 'gabriel_tierras_del_este', '2026-04-29', '09:00:00', 'Gabriel Tierras del Este', NULL, 'suv_5', 'suv5', 'Premium', 14000.00, NULL),
('toni_gallego_61363944_20260429_001', 'toni_gallego_61363944', '2026-04-29', '09:30:00', 'Toni Gallego', '6136-3944', 'sedan', 'Sedan', 'Premium', 9000.00, NULL),
('isabela_alfaro_83511616_20260429_002', 'isabela_alfaro_83511616', '2026-04-29', '10:00:00', 'Isabela Alfaro', '8351-1616', 'suv_5', 'suv5', 'Premium', 15000.00, 'MGC-429'),
('graciela_zuniga_84999430_20260429_003', 'graciela_zuniga_84999430', '2026-04-29', '10:30:00', 'Graciela Zuñiga', '8499-9430', 'sedan', 'moto', 'Premium', 4000.00, NULL),
('maria_fernanda_castillo_83139510_20260429_004', 'maria_fernanda_castillo_83139510', '2026-04-29', '11:00:00', 'Maria Fernanda Castillo', '8313-9510', 'sedan', 'sedan', 'Premium', 12000.00, NULL),
('negly_bonilla_83845878_20260429_005', 'negly_bonilla_83845878', '2026-04-29', '11:30:00', 'Negly Bonilla', '8384-5878', 'suv_5', 'suv5', 'Premium', 10000.00, 'GHY-818'),
('cristopher_guido_83559154_20260429_006', 'cristopher_guido_83559154', '2026-04-29', '12:00:00', 'Cristopher Guido', '8355-9154', 'suv_5', 'suv5', 'Premium', 17000.00, 'GUI-024'),
('luis_20260429_007', 'luis', '2026-04-29', '12:30:00', 'Luis', NULL, 'sedan', 'sedan', 'Premium', 12000.00, 'BLJ-121'),
('marcela_vargil_87146730_20260430_000', 'marcela_vargil_87146730', '2026-04-30', '09:00:00', 'Marcela Vargil', '8714-6730', 'suv_xl', 'suv7', 'Premium', 17000.00, 'CGB-447'),
('maria_isabel_88701174_20260430_001', 'maria_isabel_88701174', '2026-04-30', '09:30:00', 'Maria Isabel', '8870-1174', 'suv_5', 'suv5', 'Premium', 10000.00, NULL),
('daniela_vindas_89614147_20260430_002', 'daniela_vindas_89614147', '2026-04-30', '10:00:00', 'Daniela Vindas', '8961-4147', 'suv_5', 'suv5', 'Premium', 15000.00, '677-901'),
('betty_canas_84006431_20260430_003', 'betty_canas_84006431', '2026-04-30', '10:30:00', 'Betty Cañas', '8400-6431', 'suv_5', 'suv5', 'Premium', 15000.00, 'MVP-529'),
('alejandro_badilla_64772646_20260430_004', 'alejandro_badilla_64772646', '2026-04-30', '11:00:00', 'Alejandro Badilla', '6477-2646', 'suv_5', 'suv5', 'Premium', 15000.00, '864-413'),
('monica_jimenez_20260430_005', 'monica_jimenez', '2026-04-30', '11:30:00', 'Monica Jimenez', NULL, 'suv_5', 'suv5', 'Premium', 15000.00, 'BWF-896'),
('juan_carlos_20260430_006', 'juan_carlos', '2026-04-30', '12:00:00', 'Juan Carlos', NULL, 'suv_5', 'suv5', 'Premium', 16500.00, 'NSD-566'),
('merle_sing_20260430_007', 'merle_sing', '2026-04-30', '12:30:00', 'Merle Sing', NULL, 'suv_5', 'suv5', 'Premium', 10000.00, 'CCP-948');


-- Normalizar telefonos (ultimos 8 digitos, como en la app)
UPDATE import_abril_2026
SET phone_digits = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', '')
WHERE phone IS NOT NULL AND phone <> '';

UPDATE import_abril_2026
SET phone_last8 = CASE
    WHEN phone_digits IS NOT NULL AND LENGTH(phone_digits) >= 8 THEN RIGHT(phone_digits, 8)
    WHEN phone_digits IS NOT NULL AND phone_digits <> '' THEN phone_digits
    ELSE NULL
END;

-- Vincular filas con cliente existente (email o mismo telefono)
UPDATE import_abril_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.client_key, '@', @email_domain);

UPDATE import_abril_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL
  AND i.phone_last8 <> ''
  AND RIGHT(
    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''),
    8
  ) = i.phone_last8;

-- 1) Clientes nuevos (solo si no existe por email ni por telefono)
INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active)
SELECT
    x.full_name,
    CONCAT(x.client_key, '@', @email_domain),
    IFNULL(x.phone, ''),
    @pwd_hash,
    @role_cliente,
    1
FROM (
    SELECT i.client_key, MAX(i.full_name) AS full_name, MAX(IFNULL(i.phone, '')) AS phone, MAX(i.phone_last8) AS phone_last8
    FROM import_abril_2026 i
    WHERE i.resolved_user_id IS NULL
    GROUP BY i.client_key
) x
WHERE NOT EXISTS (
    SELECT 1 FROM users u
    WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND BINARY u.email = BINARY CONCAT(x.client_key, '@', @email_domain)
)
AND NOT EXISTS (
    SELECT 1 FROM users u
    WHERE u.role_id = @role_cliente AND u.is_active = 1
      AND x.phone_last8 IS NOT NULL
      AND x.phone_last8 <> ''
      AND RIGHT(
        REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''),
        8
      ) = x.phone_last8
);

-- Asignar resolved_user_id a todos los registros del import
UPDATE import_abril_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND BINARY u.email = BINARY CONCAT(i.client_key, '@', @email_domain);

UPDATE import_abril_2026 i
INNER JOIN users u ON u.role_id = @role_cliente AND u.is_active = 1
SET i.resolved_user_id = u.id
WHERE i.resolved_user_id IS NULL
  AND i.phone_last8 IS NOT NULL
  AND i.phone_last8 <> ''
  AND RIGHT(
    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(u.phone, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''),
    8
  ) = i.phone_last8;

-- Completar telefono del cliente existente si venia vacio
UPDATE users u
INNER JOIN (
    SELECT resolved_user_id, MAX(IFNULL(phone, '')) AS phone
    FROM import_abril_2026
    WHERE resolved_user_id IS NOT NULL AND phone IS NOT NULL AND phone <> ''
    GROUP BY resolved_user_id
) p ON p.resolved_user_id = u.id
SET u.phone = p.phone
WHERE (u.phone IS NULL OR u.phone = '') AND p.phone <> '';

-- 2) Placas (una fila por placa; evita duplicado en el mismo lote y con marzo)
INSERT INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label, is_active)
SELECT
    d.plate_normalized,
    d.plate_display,
    d.client_id,
    d.vehicle_label,
    1
FROM (
    SELECT
        UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')) AS plate_normalized,
        UPPER(i.plate_display) AS plate_display,
        i.resolved_user_id AS client_id,
        MAX(i.vehicle_label) AS vehicle_label
    FROM import_abril_2026 i
    WHERE i.resolved_user_id IS NOT NULL
      AND i.plate_display IS NOT NULL AND i.plate_display <> ''
    GROUP BY
        UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', '')),
        UPPER(i.plate_display),
        i.resolved_user_id
) d
WHERE NOT EXISTS (
    SELECT 1 FROM client_plates cp
    WHERE BINARY cp.plate_normalized = BINARY d.plate_normalized
);

-- Si la placa ya existia (ej. marzo), vincular al cliente de abril cuando falte
UPDATE client_plates cp
INNER JOIN import_abril_2026 i ON BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(i.plate_display, '-', ''), ' ', ''), '/', ''))
SET cp.client_id = i.resolved_user_id,
    cp.vehicle_label = COALESCE(NULLIF(i.vehicle_label, ''), cp.vehicle_label),
    cp.is_active = 1
WHERE i.resolved_user_id IS NOT NULL
  AND i.plate_display IS NOT NULL AND i.plate_display <> ''
  AND (cp.client_id IS NULL OR cp.client_id = i.resolved_user_id);

-- 3) Citas completadas
INSERT INTO appointments (
    client_id, plate_id, staff_id, service_id, custom_amount,
    start_datetime, end_datetime, status, notes, created_by
)
SELECT
    i.resolved_user_id,
    cp.id,
    @staff_id,
    CASE
        WHEN i.vehicle_tier = 'sedan' THEN @svc_sedan
        WHEN i.vehicle_tier = 'suv_xl' THEN @svc_xl
        ELSE @svc_suv5
    END,
    i.custom_amount,
    CONCAT(i.svc_date, ' ', i.slot_time),
    DATE_ADD(CONCAT(i.svc_date, ' ', i.slot_time), INTERVAL
        CASE
            WHEN i.vehicle_tier = 'sedan' THEN @dur_sedan
            WHEN i.vehicle_tier = 'suv_xl' THEN @dur_xl
            ELSE @dur_suv5
        END MINUTE),
    'completada',
    CONCAT(
        'Importacion historica abril 2026',
        ' | ', i.vehicle_label,
        ' | ', i.service_type,
        ' | Total colones: ', CAST(i.custom_amount AS UNSIGNED),
        CASE WHEN i.plate_display IS NOT NULL AND i.plate_display <> ''
            THEN CONCAT(' | Placa: ', UPPER(i.plate_display)) ELSE '' END
    ),
    @created_by
FROM import_abril_2026 i
LEFT JOIN client_plates cp ON BINARY cp.plate_normalized = BINARY UPPER(REPLACE(REPLACE(REPLACE(IFNULL(i.plate_display, ''), '-', ''), ' ', ''), '/', ''))
WHERE i.resolved_user_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM appointments a
    WHERE a.client_id = i.resolved_user_id
      AND a.start_datetime = CONCAT(i.svc_date, ' ', i.slot_time)
      AND a.status = 'completada'
);

SELECT COUNT(DISTINCT resolved_user_id) AS clientes_vinculados FROM import_abril_2026
WHERE resolved_user_id IS NOT NULL;

SELECT COUNT(*) AS citas_abril FROM appointments a
INNER JOIN import_abril_2026 i ON a.start_datetime = CONCAT(i.svc_date, ' ', i.slot_time)
WHERE a.notes LIKE 'Importacion historica abril 2026%';

DROP TABLE IF EXISTS import_abril_2026;
