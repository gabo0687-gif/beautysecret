<?php
declare(strict_types=1);

function moneyAppointmentContext(?string $serviceName, ?string $notes): string
{
    $serviceName = trim((string) $serviceName);
    $notes = trim((string) $notes);
    if ($notes !== '') {
        return appointmentServicesSummary($notes, $serviceName);
    }
    return $serviceName;
}

function moneyBoletaServicesContext(?string $servicesJson, ?string $serviceOther): string
{
    $parts = [];
    $serviceOther = trim((string) $serviceOther);
    if ($serviceOther !== '') {
        $parts[] = $serviceOther;
    }
    if ($servicesJson !== null && $servicesJson !== '') {
        $services = json_decode($servicesJson, true);
        if (is_array($services)) {
            foreach ($services as $service) {
                if (empty($service['checked'])) {
                    continue;
                }
                $parts[] = (string) ($service['label'] ?? '');
                $parts[] = (string) ($service['key'] ?? '');
            }
        }
    }
    return trim(implode(' ', $parts));
}

/** @return array{service_name: string, notes: string} */
function moneyPaymentContext(
    ?string $serviceName,
    ?string $notes,
    ?string $boletaServicesJson = null,
    ?string $serviceOther = null
): array {
    $serviceName = trim((string) $serviceName);
    $notes = trim((string) $notes);
    $extra = moneyBoletaServicesContext($boletaServicesJson, $serviceOther);
    if ($extra !== '') {
        $notes = trim($notes . ' ' . $extra);
    }
    return [
        'service_name' => $serviceName,
        'notes' => $notes,
    ];
}

function moneyIsRegaliaOrCanje(?string $serviceName, ?string $notes): bool
{
    $hay = strtolower(moneyAppointmentContext($serviceName, $notes));
    if ($hay === '') {
        return false;
    }
    if (str_contains($hay, 'canje') || str_contains($hay, 'regalia') || str_contains($hay, 'regalía')) {
        return true;
    }
    return preg_match('/\bregal/i', $hay) === 1;
}

function moneyAllowsZeroAmount(string $method, ?string $serviceName, ?string $notes): bool
{
    if (in_array($method, ['regalia', 'canje'], true)) {
        return true;
    }
    return moneyIsRegaliaOrCanje($serviceName, $notes);
}

function moneyResolveMethod(string $method, float $amount, ?string $serviceName, ?string $notes): string
{
    if ($amount > 0) {
        return $method;
    }
    if (in_array($method, ['regalia', 'canje'], true)) {
        return $method;
    }
    $hay = strtolower(moneyAppointmentContext($serviceName, $notes));
    if (str_contains($hay, 'canje')) {
        return 'canje';
    }
    if (str_contains($hay, 'regalia') || str_contains($hay, 'regalía') || preg_match('/\bregal/i', $hay) === 1) {
        return 'regalia';
    }
    return $method;
}

function moneySuggestedMethod(float $amount, ?string $serviceName, ?string $notes): string
{
    if ($amount > 0) {
        return 'efectivo';
    }
    $hay = strtolower(moneyAppointmentContext($serviceName, $notes));
    if (str_contains($hay, 'canje')) {
        return 'canje';
    }
    if (str_contains($hay, 'regalia') || str_contains($hay, 'regalía') || preg_match('/\bregal/i', $hay) === 1) {
        return 'regalia';
    }
    return 'efectivo';
}

function moneyFormatPendingAmount(float $amount, ?string $serviceName, ?string $notes): string
{
    if ($amount > 0) {
        return '₡' . number_format($amount, 2);
    }
    if (moneyIsRegaliaOrCanje($serviceName, $notes)) {
        $hay = strtolower(moneyAppointmentContext($serviceName, $notes));
        if (str_contains($hay, 'canje')) {
            return 'Canje · ₡0';
        }
        return 'Regalia · ₡0';
    }
    return '₡0,00';
}

/**
 * Al aplicar un pago: paid_at = created_at (Costa Rica) y la fecha de
 * start/end se alinea a created_at conservando la hora de cada uno.
 *
 * @return array{ok: bool, error?: string, service_name?: string, notes?: string, paid_at?: string}
 */
function moneyLoadAppointmentPaymentContext(mysqli $conn, int $appointmentId): array
{
    $ctxStmt = $conn->prepare('
        SELECT a.start_datetime, a.end_datetime, a.created_at, a.notes, sv.name AS service_name
        FROM appointments a
        JOIN services sv ON sv.id = a.service_id
        WHERE a.id = ?
        LIMIT 1
    ');
    $ctxStmt->bind_param('i', $appointmentId);
    $ctxStmt->execute();
    $ctxRow = $ctxStmt->get_result()->fetch_assoc();
    if (!$ctxRow) {
        return ['ok' => false, 'error' => 'Cita no encontrada.'];
    }

    $createdAt = trim((string) ($ctxRow['created_at'] ?? ''));
    if ($createdAt === '' || $createdAt === '0000-00-00 00:00:00') {
        $createdAt = appCostaRicaNow();
    }
    $paidAt = $createdAt;

    $startRaw = trim((string) ($ctxRow['start_datetime'] ?? ''));
    $endRaw = trim((string) ($ctxRow['end_datetime'] ?? ''));
    if ($startRaw === '') {
        $startRaw = $createdAt;
    }
    if ($endRaw === '') {
        $endRaw = $startRaw;
    }

    $startAligned = appCombineDateKeepTime($createdAt, $startRaw);
    $endAligned = appCombineDateKeepTime($createdAt, $endRaw);
    if (strtotime($endAligned) <= strtotime($startAligned)) {
        try {
            $endAligned = (new DateTime($startAligned, new DateTimeZone('America/Costa_Rica')))
                ->modify('+1 hour')
                ->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            $endAligned = $startAligned;
        }
    }

    if ($startAligned !== $startRaw || $endAligned !== $endRaw) {
        $upd = $conn->prepare('UPDATE appointments SET start_datetime = ?, end_datetime = ? WHERE id = ? LIMIT 1');
        $upd->bind_param('ssi', $startAligned, $endAligned, $appointmentId);
        $upd->execute();
    }

    return [
        'ok' => true,
        'service_name' => (string) ($ctxRow['service_name'] ?? ''),
        'notes' => (string) ($ctxRow['notes'] ?? ''),
        'paid_at' => $paidAt,
        'start_datetime' => $startAligned,
        'end_datetime' => $endAligned,
        'created_at' => $createdAt,
    ];
}

/**
 * @return array{ok: bool, error?: string}
 */
function moneyInsertAppointmentPayment(
    mysqli $conn,
    int $appointmentId,
    float $amount,
    string $method,
    ?string $receiptPath = null,
    ?string $serviceName = null,
    ?string $notes = null
): array {
    if ($appointmentId <= 0) {
        return ['ok' => false, 'error' => 'Falta la cita: selecciona una cita del listado.'];
    }
    if ($method === '') {
        return ['ok' => false, 'error' => 'Falta el metodo de pago (efectivo, SINPE, regalia, etc.).'];
    }
    if ($amount < 0) {
        return ['ok' => false, 'error' => 'Monto invalido: no puede ser negativo.'];
    }

    if ($serviceName === null || $notes === null) {
        $loaded = moneyLoadAppointmentPaymentContext($conn, $appointmentId);
        if (!$loaded['ok']) {
            return ['ok' => false, 'error' => $loaded['error'] ?? 'Cita no encontrada.'];
        }
        $serviceName = $loaded['service_name'] ?? '';
        $notes = $loaded['notes'] ?? '';
        $paidAt = $loaded['paid_at'] ?? appCostaRicaNow();
    } else {
        $loaded = moneyLoadAppointmentPaymentContext($conn, $appointmentId);
        if (!$loaded['ok']) {
            return ['ok' => false, 'error' => $loaded['error'] ?? 'Cita no encontrada.'];
        }
        $paidAt = $loaded['paid_at'] ?? appCostaRicaNow();
    }

    $method = moneyResolveMethod($method, $amount, $serviceName, $notes);
    if ($amount === 0.0 && !moneyAllowsZeroAmount($method, $serviceName, $notes)) {
        return [
            'ok' => false,
            'error' => 'Monto en 0: solo se permite si la cita es Regalia o Canje, o si eliges metodo Regalia/Canje.',
        ];
    }

    $alreadyPaidStmt = $conn->prepare('SELECT id FROM appointment_payments WHERE appointment_id = ? LIMIT 1');
    $alreadyPaidStmt->bind_param('i', $appointmentId);
    $alreadyPaidStmt->execute();
    if ($alreadyPaidStmt->get_result()->fetch_assoc()) {
        return ['ok' => false, 'error' => 'Esa cita ya tiene un pago registrado.'];
    }

    $stmt = $conn->prepare('INSERT INTO appointment_payments (appointment_id, amount, method, paid_at, receipt_path) VALUES (?,?,?,?,?)');
    $stmt->bind_param('idsss', $appointmentId, $amount, $method, $paidAt, $receiptPath);
    $stmt->execute();

    return ['ok' => true];
}

/**
 * Registra o actualiza el pago de una cita (misma logica que Caja / money.php).
 *
 * @return array{ok: bool, error?: string, skipped?: bool}
 */
function moneySyncAppointmentPayment(
    mysqli $conn,
    int $appointmentId,
    float $amount,
    string $method,
    ?string $receiptPath = null,
    ?string $boletaServicesJson = null,
    ?string $serviceOther = null
): array {
    if ($appointmentId <= 0) {
        return ['ok' => false, 'error' => 'Cita no valida.'];
    }

    $method = strtolower(trim($method));
    if ($method === '' || $method === 'pendiente') {
        return ['ok' => true, 'skipped' => true];
    }
    if ($amount < 0) {
        return ['ok' => false, 'error' => 'Monto invalido.'];
    }

    $loaded = moneyLoadAppointmentPaymentContext($conn, $appointmentId);
    if (!$loaded['ok']) {
        return ['ok' => false, 'error' => $loaded['error'] ?? 'Cita no encontrada.'];
    }

    $ctx = moneyPaymentContext(
        $loaded['service_name'] ?? '',
        $loaded['notes'] ?? '',
        $boletaServicesJson,
        $serviceOther
    );
    $method = moneyResolveMethod($method, $amount, $ctx['service_name'], $ctx['notes']);
    if ($amount === 0.0 && !moneyAllowsZeroAmount($method, $ctx['service_name'], $ctx['notes'])) {
        return [
            'ok' => false,
            'error' => 'Monto en 0: solo se permite si la cita es Regalia o Canje, o si eliges metodo Regalia/Canje.',
        ];
    }

    $paidAt = $loaded['paid_at'] ?? appCostaRicaNow();

    $existingStmt = $conn->prepare('SELECT id, receipt_path FROM appointment_payments WHERE appointment_id = ? LIMIT 1');
    $existingStmt->bind_param('i', $appointmentId);
    $existingStmt->execute();
    $existing = $existingStmt->get_result()->fetch_assoc();

    if ($existing) {
        $finalReceipt = $receiptPath ?? ($existing['receipt_path'] ?? null);
        $upd = $conn->prepare('UPDATE appointment_payments SET amount = ?, method = ?, paid_at = ?, receipt_path = ? WHERE appointment_id = ?');
        $upd->bind_param('dsssi', $amount, $method, $paidAt, $finalReceipt, $appointmentId);
        $upd->execute();
        return ['ok' => true];
    }

    $stmt = $conn->prepare('INSERT INTO appointment_payments (appointment_id, amount, method, paid_at, receipt_path) VALUES (?,?,?,?,?)');
    $stmt->bind_param('idsss', $appointmentId, $amount, $method, $paidAt, $receiptPath);
    $stmt->execute();

    return ['ok' => true];
}

/**
 * Borra el pago de una cita si existe.
 *
 * @return array{ok: bool, deleted: int, error?: string}
 */
function moneyDeleteAppointmentPayment(mysqli $conn, int $appointmentId): array
{
    if ($appointmentId <= 0) {
        return ['ok' => false, 'deleted' => 0, 'error' => 'Cita invalida.'];
    }
    if (!dbTableExists($conn, 'appointment_payments')) {
        return ['ok' => true, 'deleted' => 0];
    }
    $stmt = $conn->prepare('DELETE FROM appointment_payments WHERE appointment_id = ?');
    $stmt->bind_param('i', $appointmentId);
    if (!$stmt->execute()) {
        return ['ok' => false, 'deleted' => 0, 'error' => 'No se pudo borrar el pago.'];
    }
    return ['ok' => true, 'deleted' => $stmt->affected_rows];
}

/**
 * Quita citas de la lista de pagos pendientes sin registrar cobro.
 * La cita sigue en el calendario.
 *
 * @param array<int, int> $appointmentIds vacio = todas las pendientes
 * @return array{ok: bool, error?: string, dismissed: int}
 */
function moneyDismissPendingPayments(mysqli $conn, array $appointmentIds = []): array
{
    if (!dbColumnExists($conn, 'appointments', 'payment_dismissed')) {
        return ['ok' => false, 'error' => 'Falta la columna de pagos descartados.', 'dismissed' => 0];
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $appointmentIds), static fn(int $id): bool => $id > 0)));
    if ($ids === []) {
        $result = $conn->query("
            UPDATE appointments a
            LEFT JOIN appointment_payments ap ON ap.appointment_id = a.id
            SET a.payment_dismissed = 1
            WHERE ap.id IS NULL AND a.payment_dismissed = 0 AND a.status <> 'cancelada'
        ");
        if ($result === false) {
            return ['ok' => false, 'error' => 'No se pudieron quitar los pagos pendientes.', 'dismissed' => 0];
        }
        return ['ok' => true, 'dismissed' => $conn->affected_rows];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("
        UPDATE appointments a
        LEFT JOIN appointment_payments ap ON ap.appointment_id = a.id
        SET a.payment_dismissed = 1
        WHERE a.id IN ($placeholders)
          AND ap.id IS NULL
          AND a.payment_dismissed = 0
    ");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    if (!$stmt->execute()) {
        return ['ok' => false, 'error' => 'No se pudo quitar el pago pendiente.', 'dismissed' => 0];
    }
    return ['ok' => true, 'dismissed' => $stmt->affected_rows];
}
