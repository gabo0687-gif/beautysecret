<?php
declare(strict_types=1);

function ensurePlateNotesSchema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS plate_notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            plate_id INT NOT NULL,
            note TEXT NOT NULL,
            remind_on DATE NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            resolved_at DATETIME NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_plate_notes_plate (plate_id),
            KEY idx_plate_notes_due (is_active, remind_on),
            FOREIGN KEY (plate_id) REFERENCES client_plates(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS plate_note_services (
            note_id INT NOT NULL,
            service_id INT NOT NULL,
            PRIMARY KEY (note_id, service_id),
            KEY idx_plate_note_services_service (service_id),
            FOREIGN KEY (note_id) REFERENCES plate_notes(id) ON DELETE CASCADE,
            FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function plateNoteNormalizeDate(string $date): ?string
{
    $date = trim($date);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return null;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    return checkdate($m, $d, $y) ? $date : null;
}

/**
 * Servicios activos disponibles para asociar a una nota.
 *
 * @return array<int, array{id: int, name: string, price: float}>
 */
function plateNoteServicesCatalog(mysqli $conn): array
{
    if (!dbTableExists($conn, 'services')) {
        return [];
    }
    $rows = $conn->query('SELECT id, name, price FROM services WHERE is_active = 1 ORDER BY name ASC');
    $catalog = [];
    foreach ($rows ? $rows->fetch_all(MYSQLI_ASSOC) : [] as $row) {
        $catalog[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'price' => (float) $row['price'],
        ];
    }
    return $catalog;
}

/**
 * @param array<int, int> $noteIds
 * @return array<int, array<int, array{id: int, name: string}>>
 */
function plateNoteServicesByNote(mysqli $conn, array $noteIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $noteIds), static fn(int $id): bool => $id > 0)));
    if ($ids === [] || !dbTableExists($conn, 'plate_note_services')) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare('
        SELECT ns.note_id, s.id AS service_id, s.name
        FROM plate_note_services ns
        JOIN services s ON s.id = ns.service_id
        WHERE ns.note_id IN (' . $placeholders . ')
        ORDER BY s.name ASC
    ');
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $map = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $map[(int) $row['note_id']][] = [
            'id' => (int) $row['service_id'],
            'name' => (string) $row['name'],
        ];
    }
    return $map;
}

/**
 * @param array<int, array<string, mixed>> $rows
 * @return array<int, array<string, mixed>>
 */
function plateNotesHydrate(mysqli $conn, array $rows): array
{
    $today = date('Y-m-d');
    $serviceMap = plateNoteServicesByNote($conn, array_map(static fn(array $r): int => (int) $r['id'], $rows));
    $notes = [];
    foreach ($rows as $row) {
        $note = plateNoteShape($row, $today);
        $note['services'] = $serviceMap[(int) $row['id']] ?? [];
        foreach (['plate_display', 'vehicle_label', 'client_name', 'client_phone', 'plate_id'] as $extra) {
            if (array_key_exists($extra, $row)) {
                $note[$extra] = $extra === 'plate_id' ? (int) $row[$extra] : (string) ($row[$extra] ?? '');
            }
        }
        $notes[] = $note;
    }
    return $notes;
}

/** @return array<int, array<string, mixed>> */
function plateNotesForPlate(mysqli $conn, int $plateId): array
{
    if (!dbTableExists($conn, 'plate_notes')) {
        return [];
    }
    $stmt = $conn->prepare('
        SELECT id, note, remind_on, is_active, resolved_at, created_at
        FROM plate_notes
        WHERE plate_id = ?
        ORDER BY is_active DESC, remind_on ASC, id ASC
    ');
    $stmt->bind_param('i', $plateId);
    $stmt->execute();
    return plateNotesHydrate($conn, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/** SQL comun para listados con placa y cliente. */
function plateNotesBaseSelect(): string
{
    return '
        SELECT n.id, n.plate_id, n.note, n.remind_on, n.is_active, n.resolved_at, n.created_at,
               p.plate_display, p.vehicle_label,
               u.full_name AS client_name, u.phone AS client_phone
        FROM plate_notes n
        JOIN client_plates p ON p.id = n.plate_id
        LEFT JOIN users u ON u.id = p.client_id
    ';
}

/**
 * Notas activas cuya fecha es hoy.
 *
 * @return array<int, array<string, mixed>>
 */
function plateNotesDue(mysqli $conn, int $limit = 60): array
{
    if (!dbTableExists($conn, 'plate_notes')) {
        return [];
    }
    $today = date('Y-m-d');
    $limit = max(1, min($limit, 200));
    $stmt = $conn->prepare(plateNotesBaseSelect() . '
        WHERE n.is_active = 1 AND n.remind_on = ?
        ORDER BY n.id ASC
        LIMIT ' . $limit
    );
    $stmt->bind_param('s', $today);
    $stmt->execute();
    return plateNotesHydrate($conn, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/**
 * Notas activas de hoy hacia adelante. Las vencidas quedan fuera.
 *
 * @return array<int, array<string, mixed>>
 */
function plateNotesUpcoming(mysqli $conn, int $limit = 200): array
{
    if (!dbTableExists($conn, 'plate_notes')) {
        return [];
    }
    $today = date('Y-m-d');
    $limit = max(1, min($limit, 500));
    $stmt = $conn->prepare(plateNotesBaseSelect() . '
        WHERE n.is_active = 1 AND n.remind_on >= ?
        ORDER BY n.remind_on ASC, n.id ASC
        LIMIT ' . $limit
    );
    $stmt->bind_param('s', $today);
    $stmt->execute();
    return plateNotesHydrate($conn, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/**
 * Notas activas con fecha dentro de un rango.
 *
 * @return array<int, array<string, mixed>>
 */
function plateNotesInRange(mysqli $conn, string $from, string $to, int $limit = 1000): array
{
    if (!dbTableExists($conn, 'plate_notes')) {
        return [];
    }
    $start = plateNoteNormalizeDate($from) ?? date('Y-m-d');
    $end = plateNoteNormalizeDate($to) ?? $start;
    if ($end < $start) {
        $end = $start;
    }
    $limit = max(1, min($limit, 5000));
    $stmt = $conn->prepare(plateNotesBaseSelect() . '
        WHERE n.is_active = 1 AND n.remind_on BETWEEN ? AND ?
        ORDER BY n.remind_on ASC, n.id ASC
        LIMIT ' . $limit
    );
    $stmt->bind_param('ss', $start, $end);
    $stmt->execute();
    return plateNotesHydrate($conn, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/**
 * Notas registradas en una fecha dada (quien creo la nota ese dia).
 *
 * @return array<int, array<string, mixed>>
 */
function plateNotesCreatedOn(mysqli $conn, string $date, int $limit = 200): array
{
    if (!dbTableExists($conn, 'plate_notes')) {
        return [];
    }
    $day = plateNoteNormalizeDate($date) ?? date('Y-m-d');
    $limit = max(1, min($limit, 500));
    $stmt = $conn->prepare(plateNotesBaseSelect() . '
        WHERE DATE(n.created_at) = ?
        ORDER BY n.created_at DESC, n.id DESC
        LIMIT ' . $limit
    );
    $stmt->bind_param('s', $day);
    $stmt->execute();
    return plateNotesHydrate($conn, $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/**
 * Interacciones (personas que pidieron informacion) en una fecha dada.
 *
 * @return array<int, array<string, mixed>>
 */
function plateInteractionsOn(mysqli $conn, string $date, int $limit = 200): array
{
    if (!dbTableExists($conn, 'plate_interactions')) {
        return [];
    }
    $day = plateNoteNormalizeDate($date) ?? date('Y-m-d');
    $limit = max(1, min($limit, 500));
    $stmt = $conn->prepare('
        SELECT i.id, i.kind, i.notes, i.interaction_at,
               p.plate_display, p.vehicle_label,
               u.full_name AS client_name, u.phone AS client_phone
        FROM plate_interactions i
        JOIN client_plates p ON p.id = i.plate_id
        LEFT JOIN users u ON u.id = p.client_id
        WHERE DATE(i.interaction_at) = ?
        ORDER BY i.interaction_at DESC, i.id DESC
        LIMIT ' . $limit
    );
    $stmt->bind_param('s', $day);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function plateInteractionKindLabel(string $kind): string
{
    return [
        'acercamiento' => 'Pidio informacion / acercamiento',
        'contacto' => 'Contacto / seguimiento',
        'redes_sociales' => 'Redes sociales',
        'nota' => 'Nota general',
    ][$kind] ?? 'Interaccion';
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function plateNoteShape(array $row, string $today): array
{
    $remindOn = (string) $row['remind_on'];
    $isActive = (int) $row['is_active'] === 1;
    $isDue = $remindOn <= $today;
    return [
        'id' => (int) $row['id'],
        'note' => (string) $row['note'],
        'remind_on' => $remindOn,
        'is_active' => $isActive,
        'is_due' => $isDue,
        'is_overdue' => $isDue && $remindOn < $today,
        'can_deactivate' => $isActive && $isDue,
        'days_left' => (int) floor((strtotime($remindOn) - strtotime($today)) / 86400),
        'resolved_at' => $row['resolved_at'],
        'created_at' => $row['created_at'],
        'services' => [],
    ];
}

/**
 * @param array<int, int|string> $serviceIds
 * @return array<int, int>
 */
function plateNoteFilterServiceIds(mysqli $conn, array $serviceIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $serviceIds), static fn(int $id): bool => $id > 0)));
    if ($ids === [] || !dbTableExists($conn, 'services')) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare('SELECT id FROM services WHERE id IN (' . $placeholders . ')');
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $valid = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $valid[] = (int) $row['id'];
    }
    return $valid;
}

/**
 * @param array<int, int|string> $serviceIds
 * @return array{ok: bool, error?: string, id?: int}
 */
function plateNoteAdd(
    mysqli $conn,
    int $plateId,
    string $note,
    string $remindOn,
    ?int $userId = null,
    array $serviceIds = []
): array {
    $note = trim($note);
    if ($note === '') {
        return ['ok' => false, 'error' => 'Escribe el detalle de la nota.'];
    }
    $date = plateNoteNormalizeDate($remindOn);
    if ($date === null) {
        return ['ok' => false, 'error' => 'Selecciona una fecha valida para la nota.'];
    }
    $stmt = $conn->prepare('
        INSERT INTO plate_notes (plate_id, note, remind_on, created_by)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->bind_param('issi', $plateId, $note, $date, $userId);
    if (!$stmt->execute()) {
        return ['ok' => false, 'error' => 'No se pudo guardar la nota.'];
    }
    $noteId = (int) $stmt->insert_id;

    $validServices = plateNoteFilterServiceIds($conn, $serviceIds);
    if ($validServices !== []) {
        $link = $conn->prepare('INSERT IGNORE INTO plate_note_services (note_id, service_id) VALUES (?, ?)');
        foreach ($validServices as $serviceId) {
            $link->bind_param('ii', $noteId, $serviceId);
            $link->execute();
        }
    }

    return ['ok' => true, 'id' => $noteId];
}

/**
 * Solo permite desactivar cuando la fecha asociada ya llego.
 *
 * @return array{ok: bool, error?: string}
 */
function plateNoteDeactivate(mysqli $conn, int $noteId): array
{
    if ($noteId <= 0) {
        return ['ok' => false, 'error' => 'Nota invalida.'];
    }
    $stmt = $conn->prepare('SELECT id, remind_on, is_active FROM plate_notes WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $noteId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return ['ok' => false, 'error' => 'La nota ya no existe.'];
    }
    if ((int) $row['is_active'] !== 1) {
        return ['ok' => true];
    }
    if ((string) $row['remind_on'] > date('Y-m-d')) {
        return ['ok' => false, 'error' => 'Esta nota solo se puede desactivar a partir del ' . $row['remind_on'] . '.'];
    }
    $upd = $conn->prepare('UPDATE plate_notes SET is_active = 0, resolved_at = NOW() WHERE id = ? LIMIT 1');
    $upd->bind_param('i', $noteId);
    if (!$upd->execute()) {
        return ['ok' => false, 'error' => 'No se pudo desactivar la nota.'];
    }
    return ['ok' => true];
}

/** @return array{ok: bool, error?: string} */
function plateNoteReactivate(mysqli $conn, int $noteId): array
{
    if ($noteId <= 0) {
        return ['ok' => false, 'error' => 'Nota invalida.'];
    }
    $stmt = $conn->prepare('UPDATE plate_notes SET is_active = 1, resolved_at = NULL WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $noteId);
    if (!$stmt->execute()) {
        return ['ok' => false, 'error' => 'No se pudo reactivar la nota.'];
    }
    return ['ok' => true];
}

/** @param array<int, array<string, mixed>> $services */
function plateNoteServicesLabel(array $services): string
{
    $names = array_map(static fn(array $s): string => (string) ($s['name'] ?? ''), $services);
    $names = array_values(array_filter($names, static fn(string $n): bool => $n !== ''));
    return $names === [] ? '' : implode(', ', $names);
}
