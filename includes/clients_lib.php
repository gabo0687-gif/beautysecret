<?php
declare(strict_types=1);

function clientsRoleId(mysqli $conn): ?int
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $row = $conn->query("SELECT id FROM roles WHERE name = 'cliente' LIMIT 1")?->fetch_assoc();
    $cached = $row ? (int) $row['id'] : null;
    return $cached;
}

function clientPhoneGroupKey(?string $phone): string
{
    $digits = normalizePhoneDigits((string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) >= 8) {
        return substr($digits, -8);
    }
    return $digits;
}

/** @return list<int> */
function clientFindIdsByPhoneGroup(mysqli $conn, string $phoneRef, bool $includeInactive = true): array
{
    $roleId = clientsRoleId($conn);
    if ($roleId === null || clientPhoneGroupKey($phoneRef) === '') {
        return [];
    }

    $sql = 'SELECT id, phone FROM users WHERE role_id = ? AND phone IS NOT NULL AND TRIM(phone) <> ""';
    if (!$includeInactive) {
        $sql .= ' AND is_active = 1';
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $roleId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $ids = [];
    foreach ($rows as $row) {
        if (phonesMatch($phoneRef, (string) ($row['phone'] ?? ''))) {
            $ids[] = (int) $row['id'];
        }
    }

    $ids = array_values(array_unique($ids));
    sort($ids);
    return $ids;
}

/**
 * Une cuentas cliente duplicadas con el mismo celular (ultimos 8 digitos).
 * Reasigna placas, citas y boletas al usuario principal y desactiva duplicados.
 */
function clientMergePhoneDuplicates(mysqli $conn, int $clientId): int
{
    $client = clientGetById($conn, $clientId);
    if (!$client) {
        return $clientId;
    }

    $ids = clientFindIdsByPhoneGroup($conn, (string) ($client['phone'] ?? ''), true);
    if (count($ids) <= 1) {
        return $clientId;
    }

    $primaryId = $ids[0];
    $bestName = (string) $client['full_name'];
    $bestPhone = (string) ($client['phone'] ?? '');
    $bestEmail = (string) $client['email'];

    foreach ($ids as $uid) {
        $row = clientGetById($conn, $uid);
        if (!$row) {
            continue;
        }
        if (strlen((string) $row['full_name']) > strlen($bestName)) {
            $bestName = (string) $row['full_name'];
        }
        if (strlen(normalizePhoneDigits((string) ($row['phone'] ?? ''))) > strlen(normalizePhoneDigits($bestPhone))) {
            $bestPhone = (string) $row['phone'];
        }
        $email = (string) ($row['email'] ?? '');
        $isSynthetic = str_ends_with($email, '@reservas.cronosplaza.local');
        if ($email !== '' && (!$isSynthetic || str_ends_with($bestEmail, '@reservas.cronosplaza.local'))) {
            if (!str_ends_with($email, '@reservas.cronosplaza.local')) {
                $bestEmail = $email;
            }
        }
    }

    $conn->begin_transaction();
    try {
        foreach ($ids as $dupId) {
            if ($dupId === $primaryId) {
                continue;
            }

            $mvPlates = $conn->prepare('UPDATE client_plates SET client_id = ? WHERE client_id = ?');
            $mvPlates->bind_param('ii', $primaryId, $dupId);
            $mvPlates->execute();

            $mvAppt = $conn->prepare('UPDATE appointments SET client_id = ? WHERE client_id = ?');
            $mvAppt->bind_param('ii', $primaryId, $dupId);
            $mvAppt->execute();

            if (dbTableExists($conn, 'vehicle_intake_tickets')) {
                $mvBol = $conn->prepare('UPDATE vehicle_intake_tickets SET client_id = ? WHERE client_id = ?');
                $mvBol->bind_param('ii', $primaryId, $dupId);
                $mvBol->execute();
            }

            $deact = $conn->prepare('UPDATE users SET is_active = 0 WHERE id = ? LIMIT 1');
            $deact->bind_param('i', $dupId);
            $deact->execute();
        }

        $upd = $conn->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = 1 WHERE id = ? LIMIT 1');
        $upd->bind_param('sssi', $bestName, $bestEmail, $bestPhone, $primaryId);
        $upd->execute();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('clientMergePhoneDuplicates: ' . $e->getMessage());
        return $clientId;
    }

    return $primaryId;
}

/** @return array<int, array<string, mixed>> */
function clientsSearch(mysqli $conn, string $query = '', bool $includeInactive = false, int $limit = 200): array
{
    $roleId = clientsRoleId($conn);
    if ($roleId === null) {
        return [];
    }

    $q = trim($query);
    $plateNorm = $q !== '' ? normalizePlate($q) : '';
    $like = $q !== '' ? '%' . $q . '%' : '';

    $sql = "
        SELECT DISTINCT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at,
            (SELECT COUNT(*) FROM client_plates cp2 WHERE cp2.client_id = u.id AND cp2.is_active = 1) AS plate_count,
            (SELECT COUNT(*) FROM appointments a WHERE a.client_id = u.id) AS appt_count,
            (SELECT COUNT(*) FROM vehicle_intake_tickets t
                INNER JOIN client_plates cp3 ON cp3.id = t.plate_id
                WHERE cp3.client_id = u.id) AS boleta_count
        FROM users u
        LEFT JOIN client_plates cp ON cp.client_id = u.id AND cp.is_active = 1
        WHERE u.role_id = ?
    ";
    if (!$includeInactive) {
        $sql .= ' AND u.is_active = 1';
    }

    $params = [$roleId];
    $types = 'i';

    if ($q !== '') {
        $sql .= ' AND (
            u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?
            OR cp.plate_display LIKE ?
        )';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'ssss';
        if ($plateNorm !== '') {
            $sql .= ' OR cp.plate_normalized = ?';
            $params[] = $plateNorm;
            $types .= 's';
        }
        $phoneKey = clientPhoneGroupKey($q);
        if ($phoneKey !== '') {
            $sql .= ' OR REPLACE(REPLACE(REPLACE(REPLACE(u.phone, " ", ""), "-", ""), "+", ""), ".", "") LIKE ?';
            $params[] = '%' . $phoneKey;
            $types .= 's';
        }
    }

    $sql .= ' ORDER BY u.full_name ASC LIMIT ' . (int) $limit;

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    return clientsListGroupByPhone($rows);
}

/**
 * @param array<int, array<string, mixed>> $rows
 * @return array<int, array<string, mixed>>
 */
function clientsListGroupByPhone(array $rows): array
{
    $groups = [];
    foreach ($rows as $row) {
        $phoneKey = clientPhoneGroupKey($row['phone'] ?? '');
        $groupKey = $phoneKey !== '' ? 'p_' . $phoneKey : 'id_' . ($row['id'] ?? 0);

        if (!isset($groups[$groupKey])) {
            $row['merged_count'] = 1;
            $row['merged_ids'] = [(int) ($row['id'] ?? 0)];
            $groups[$groupKey] = $row;
            continue;
        }

        $g = &$groups[$groupKey];
        $g['merged_count'] = (int) ($g['merged_count'] ?? 1) + 1;
        $g['merged_ids'][] = (int) ($row['id'] ?? 0);
        $g['plate_count'] = (int) ($g['plate_count'] ?? 0) + (int) ($row['plate_count'] ?? 0);
        $g['appt_count'] = (int) ($g['appt_count'] ?? 0) + (int) ($row['appt_count'] ?? 0);
        $g['boleta_count'] = (int) ($g['boleta_count'] ?? 0) + (int) ($row['boleta_count'] ?? 0);

        if ((int) ($row['id'] ?? 0) < (int) ($g['id'] ?? 0)) {
            $g['id'] = (int) $row['id'];
        }
        if (strlen((string) ($row['full_name'] ?? '')) > strlen((string) ($g['full_name'] ?? ''))) {
            $g['full_name'] = $row['full_name'];
        }
        if (strlen(normalizePhoneDigits((string) ($row['phone'] ?? ''))) > strlen(normalizePhoneDigits((string) ($g['phone'] ?? '')))) {
            $g['phone'] = $row['phone'];
        }
        if (!empty($row['is_active'])) {
            $g['is_active'] = 1;
        }
    }

    return array_values($groups);
}

/** @return array<string, mixed>|null */
function clientGetById(mysqli $conn, int $clientId): ?array
{
    $roleId = clientsRoleId($conn);
    if ($roleId === null || $clientId <= 0) {
        return null;
    }
    $stmt = $conn->prepare('
        SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at
        FROM users u
        WHERE u.id = ? AND u.role_id = ?
        LIMIT 1
    ');
    $stmt->bind_param('ii', $clientId, $roleId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}

/** @return array{ok: bool, error?: string, client_id?: int} */
function clientCreate(mysqli $conn, array $data): array
{
    $roleId = clientsRoleId($conn);
    if ($roleId === null) {
        return ['ok' => false, 'error' => 'Rol cliente no configurado.'];
    }

    $fullName = trim((string) ($data['full_name'] ?? ''));
    $email = trim(mb_strtolower((string) ($data['email'] ?? '')));
    $phone = trim((string) ($data['phone'] ?? ''));

    if ($fullName === '') {
        return ['ok' => false, 'error' => 'Nombre requerido.'];
    }
    if ($email === '' && $phone === '') {
        return ['ok' => false, 'error' => 'Indica email o telefono.'];
    }

    $existingId = findOrCreateClient($conn, $fullName, $email, $phone);
    if ($existingId === null) {
        return ['ok' => false, 'error' => 'No se pudo crear el cliente.'];
    }

    return ['ok' => true, 'client_id' => clientMergePhoneDuplicates($conn, $existingId)];
}

/** @return array{ok: bool, error?: string} */
function clientUpdate(mysqli $conn, int $clientId, array $data): array
{
    $client = clientGetById($conn, $clientId);
    if (!$client) {
        return ['ok' => false, 'error' => 'Cliente no encontrado.'];
    }

    $fullName = trim((string) ($data['full_name'] ?? ''));
    $email = trim(mb_strtolower((string) ($data['email'] ?? '')));
    $phone = trim((string) ($data['phone'] ?? ''));

    if ($fullName === '') {
        return ['ok' => false, 'error' => 'Nombre requerido.'];
    }
    if ($email === '') {
        return ['ok' => false, 'error' => 'Email requerido.'];
    }

    $dup = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    $dup->bind_param('si', $email, $clientId);
    $dup->execute();
    if ($dup->get_result()->fetch_assoc()) {
        return ['ok' => false, 'error' => 'Ese email ya pertenece a otro usuario.'];
    }

    $stmt = $conn->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ? LIMIT 1');
    $stmt->bind_param('sssi', $fullName, $email, $phone, $clientId);
    $stmt->execute();

    clientMergePhoneDuplicates($conn, $clientId);

    return ['ok' => true];
}

/** @return array{ok: bool, error?: string} */
function clientSetActive(mysqli $conn, int $clientId, bool $active): array
{
    if (!clientGetById($conn, $clientId)) {
        return ['ok' => false, 'error' => 'Cliente no encontrado.'];
    }
    $flag = $active ? 1 : 0;
    $stmt = $conn->prepare('UPDATE users SET is_active = ? WHERE id = ? LIMIT 1');
    $stmt->bind_param('ii', $flag, $clientId);
    $stmt->execute();
    return ['ok' => true];
}

/** @return array<int, array<string, mixed>> */
function clientPlatesList(mysqli $conn, int $clientId): array
{
    return getPlatesForClient($conn, $clientId);
}

/** @return array<int, array<string, mixed>> */
function clientAppointmentsList(mysqli $conn, int $clientId, int $limit = 80): array
{
    $stmt = $conn->prepare("
        SELECT a.id, a.start_datetime, a.end_datetime, a.status, a.custom_amount, a.notes,
               s.name AS service_name, s.price AS service_price,
               p.plate_display, st.full_name AS staff_name
        FROM appointments a
        JOIN services s ON s.id = a.service_id
        JOIN users st ON st.id = a.staff_id
        LEFT JOIN client_plates p ON p.id = a.plate_id
        WHERE a.client_id = ?
        ORDER BY a.start_datetime DESC
        LIMIT " . (int) $limit . "
    ");
    $stmt->bind_param('i', $clientId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** @return array<int, array<string, mixed>> */
function clientBoletasList(mysqli $conn, int $clientId, int $limit = 80): array
{
    $stmt = $conn->prepare("
        SELECT t.id, t.ticket_number, t.intake_datetime, t.checkout_datetime,
               t.agreed_price, t.payment_method, t.status, t.client_full_name,
               p.plate_display
        FROM vehicle_intake_tickets t
        INNER JOIN client_plates p ON p.id = t.plate_id
        WHERE p.client_id = ? OR t.client_id = ?
        ORDER BY t.intake_datetime DESC
        LIMIT " . (int) $limit . "
    ");
    $stmt->bind_param('ii', $clientId, $clientId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** @return array{plates: int, appointments: int, boletas: int, spent: float} */
function clientSummaryStats(mysqli $conn, int $clientId): array
{
    $plates = count(clientPlatesList($conn, $clientId));

    $apptStmt = $conn->prepare('SELECT COUNT(*) AS c FROM appointments WHERE client_id = ?');
    $apptStmt->bind_param('i', $clientId);
    $apptStmt->execute();
    $apptCount = (int) ($apptStmt->get_result()->fetch_assoc()['c'] ?? 0);

    $bolStmt = $conn->prepare("
        SELECT COUNT(*) AS c, COALESCE(SUM(t.agreed_price), 0) AS spent
        FROM vehicle_intake_tickets t
        INNER JOIN client_plates p ON p.id = t.plate_id
        WHERE p.client_id = ? OR t.client_id = ?
    ");
    $bolStmt->bind_param('ii', $clientId, $clientId);
    $bolStmt->execute();
    $bolRow = $bolStmt->get_result()->fetch_assoc();

    return [
        'plates' => $plates,
        'appointments' => $apptCount,
        'boletas' => (int) ($bolRow['c'] ?? 0),
        'spent' => (float) ($bolRow['spent'] ?? 0),
    ];
}

/** @return array{ok: bool, error?: string, plate_id?: int} */
function clientAddPlate(mysqli $conn, int $clientId, string $plate, ?string $vehicleLabel = null): array
{
    if (!clientGetById($conn, $clientId)) {
        return ['ok' => false, 'error' => 'Cliente no encontrado.'];
    }
    $normalized = normalizePlate($plate);
    if ($normalized === '') {
        return ['ok' => false, 'error' => 'Placa invalida.'];
    }

    $existing = findPlateByNormalized($conn, $normalized);
    if ($existing && (int) ($existing['client_id'] ?? 0) > 0 && (int) $existing['client_id'] !== $clientId) {
        return ['ok' => false, 'error' => 'Esa placa ya pertenece a otro cliente.'];
    }

    $plateId = findOrCreatePlate($conn, $plate, $clientId, $vehicleLabel);
    if ($plateId === null) {
        return ['ok' => false, 'error' => 'No se pudo registrar la placa.'];
    }

    if ($vehicleLabel !== null && trim($vehicleLabel) !== '') {
        $upd = $conn->prepare('UPDATE client_plates SET vehicle_label = ? WHERE id = ? AND client_id = ?');
        $label = trim($vehicleLabel);
        $upd->bind_param('sii', $label, $plateId, $clientId);
        $upd->execute();
    }

    return ['ok' => true, 'plate_id' => $plateId];
}

/** @return array{ok: bool, error?: string} */
function clientRemovePlate(mysqli $conn, int $clientId, int $plateId): array
{
    $stmt = $conn->prepare('SELECT id FROM client_plates WHERE id = ? AND client_id = ? AND is_active = 1 LIMIT 1');
    $stmt->bind_param('ii', $plateId, $clientId);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_assoc()) {
        return ['ok' => false, 'error' => 'Placa no encontrada para este cliente.'];
    }
    $upd = $conn->prepare('UPDATE client_plates SET is_active = 0 WHERE id = ? LIMIT 1');
    $upd->bind_param('i', $plateId);
    $upd->execute();
    return ['ok' => true];
}

function clientAppointmentStatusLabel(string $status): string
{
    return match ($status) {
        'pendiente' => 'Pendiente',
        'confirmada' => 'Confirmada',
        'completada' => 'Completada',
        'cancelada' => 'Cancelada',
        default => ucfirst($status),
    };
}
