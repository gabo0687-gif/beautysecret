-- Placas de clientes e historial de interacciones (Cronos Plaza)
USE lavacarcronos;

CREATE TABLE IF NOT EXISTS client_plates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_normalized VARCHAR(16) NOT NULL,
    plate_display VARCHAR(24) NOT NULL,
    client_id INT NULL,
    vehicle_label VARCHAR(120) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_plate_normalized (plate_normalized),
    KEY idx_client_plates_client (client_id),
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS plate_interactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_id INT NOT NULL,
    kind ENUM('acercamiento','contacto','nota','redes_sociales') NOT NULL DEFAULT 'acercamiento',
    notes TEXT NULL,
    interaction_at DATETIME NOT NULL,
    appointment_id INT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_plate_interactions_plate (plate_id),
    KEY idx_plate_interactions_at (interaction_at),
    FOREIGN KEY (plate_id) REFERENCES client_plates(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Opcional si la columna no existe aún:
-- ALTER TABLE appointments ADD COLUMN plate_id INT NULL AFTER client_id;
-- ALTER TABLE appointments ADD CONSTRAINT fk_appt_plate FOREIGN KEY (plate_id) REFERENCES client_plates(id) ON DELETE SET NULL;
