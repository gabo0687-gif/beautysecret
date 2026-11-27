<?php
declare(strict_types=1);

function boletaExtraServiceOptions(): array
{
    return [
        ['key' => 'otro', 'label' => 'Otro', 'custom_price' => true, 'other_text' => true],
        ['key' => 'regalia', 'label' => 'Regalia', 'custom_price' => true],
        ['key' => 'canje', 'label' => 'Canje', 'custom_price' => true],
    ];
}

/** Opciones fijas (regalia/canje). Los servicios del negocio vienen de la tabla `services`. */
function boletaServiceCatalog(): array
{
    return boletaExtraServiceOptions();
}

/** @return list<array<string, mixed>> */
function boletaDbServicesActive(mysqli $conn): array
{
    $result = $conn->query("
        SELECT id, name, price, category_key, vehicle_tier, duration_minutes,
               COALESCE(sort_order, 0) AS sort_order
        FROM services
        WHERE is_active = 1
        ORDER BY COALESCE(sort_order, 0) ASC, name ASC
    ");
    if ($result === false) {
        return [];
    }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $services = [];
    foreach ($rows as $row) {
        $services[] = [
            'key' => 'db_' . (int) $row['id'],
            'service_id' => (int) $row['id'],
            'label' => (string) $row['name'],
            'default_price' => (float) $row['price'],
            'editable_price' => true,
            'category_key' => (string) ($row['category_key'] ?? ''),
            'vehicle_tier' => (string) ($row['vehicle_tier'] ?? ''),
        ];
    }
    return $services;
}

function boletaServiceIsChecked(array $services, string $key): bool
{
    foreach ($services as $s) {
        if (($s['key'] ?? '') === $key) {
            return !empty($s['checked']);
        }
    }
    return false;
}

function boletaServiceSelectedPrice(array $services, string $key): ?float
{
    foreach ($services as $s) {
        if (($s['key'] ?? '') === $key && !empty($s['checked']) && isset($s['price'])) {
            return (float) $s['price'];
        }
    }
    return null;
}

/** @return array{ok: bool, error?: string, datetime?: string, date?: string, time?: string} */
function boletaParseIntakeDatetime(array $data): array
{
    $intakeDate = trim((string) ($data['intake_date'] ?? ''));
    $intakeTime = trim((string) ($data['intake_time'] ?? ''));
    if ($intakeDate === '' || $intakeTime === '') {
        return ['ok' => false, 'error' => 'Fecha y hora de ingreso requeridas.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $intakeDate)) {
        return ['ok' => false, 'error' => 'Fecha de ingreso invalida.'];
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $intakeTime)) {
        return ['ok' => false, 'error' => 'Hora de ingreso invalida.'];
    }
    $time = strlen($intakeTime) === 5 ? $intakeTime . ':00' : $intakeTime;
    try {
        $dt = new DateTime($intakeDate . ' ' . $time, new DateTimeZone('America/Costa_Rica'));
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Fecha u hora de ingreso invalida.'];
    }
    return [
        'ok' => true,
        'datetime' => $dt->format('Y-m-d H:i:s'),
        'date' => $intakeDate,
        'time' => substr($time, 0, 5),
    ];
}

function boletaBuildEstimatedDelivery(string $intakeDate, string $estDate, string $estTime): ?string
{
    if ($estTime === '') {
        return null;
    }
    $date = $estDate !== '' ? $estDate : $intakeDate;
    if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return null;
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $estTime)) {
        return null;
    }
    $time = strlen($estTime) === 5 ? $estTime . ':00' : $estTime;
    try {
        $dt = new DateTime($date . ' ' . $time, new DateTimeZone('America/Costa_Rica'));
    } catch (Throwable $e) {
        return null;
    }
    return $dt->format('Y-m-d H:i:s');
}

function boletaPaymentMethods(): array
{
    return ['efectivo', 'sinpe', 'tarjeta', 'transferencia', 'regalia', 'canje', 'pendiente'];
}

/** @return array<string, string> */
function boletaAromaTypes(): array
{
    return [
        'carro_nuevo' => 'Carro Nuevo',
        'negro' => 'Negro',
    ];
}

function boletaAromaLabel(?string $type): string
{
    if ($type === null || $type === '') {
        return '';
    }
    return boletaAromaTypes()[$type] ?? ucfirst(str_replace('_', ' ', $type));
}

function boletaAromaDisplayText(array $ticket): string
{
    $type = trim((string) ($ticket['aroma_type'] ?? ''));
    $wants = (int) ($ticket['wants_aroma'] ?? 0) === 1;
    $label = boletaAromaLabel($type !== '' ? $type : null);
    if (!$wants && $label === '') {
        return 'No';
    }
    $text = 'Si';
    if ($label !== '') {
        $text .= ' · ' . $label;
    }
    return $text;
}

function boletaParseAromaType(array $data, bool $wantsAroma): ?string
{
    if (!$wantsAroma) {
        return null;
    }
    $type = trim((string) ($data['aroma_type'] ?? ''));
    return array_key_exists($type, boletaAromaTypes()) ? $type : null;
}

function boletaPaymentMethodLabels(): array
{
    return [
        'efectivo' => 'Efectivo',
        'sinpe' => 'SINPE',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'regalia' => 'Regalia',
        'canje' => 'Canje',
        'pendiente' => 'Pendiente',
    ];
}

function boletaPaymentMethodSelectHtml(?string $selected = null, string $name = 'payment_method', string $id = ''): string
{
    $labels = boletaPaymentMethodLabels();
    $html = '';
    foreach (boletaPaymentMethods() as $key) {
        $label = $labels[$key] ?? ucfirst($key);
        $isSelected = ($selected ?? 'efectivo') === $key ? ' selected' : '';
        $html .= '<option value="' . e($key) . '"' . $isSelected . '>' . e($label) . '</option>';
    }
    $idAttr = $id !== '' ? ' id="' . e($id) . '"' : '';
    return '<select name="' . e($name) . '"' . $idAttr . ' required>' . $html . '</select>';
}

/** @return array{payment_method: string, agreed_price: float} */
function boletaParseCheckoutPayment(array $data, array $ticket): array
{
    $paymentMethod = strtolower(trim((string) ($data['payment_method'] ?? $ticket['payment_method'] ?? 'efectivo')));
    if (!in_array($paymentMethod, boletaPaymentMethods(), true)) {
        $paymentMethod = (string) ($ticket['payment_method'] ?? 'efectivo');
    }
    if (!in_array($paymentMethod, boletaPaymentMethods(), true)) {
        $paymentMethod = 'efectivo';
    }
    $agreedPrice = array_key_exists('agreed_price', $data)
        ? (float) $data['agreed_price']
        : (float) ($ticket['agreed_price'] ?? 0);
    if ($agreedPrice < 0) {
        $agreedPrice = 0.0;
    }
    return [
        'payment_method' => $paymentMethod,
        'agreed_price' => $agreedPrice,
    ];
}

function canManageBoletas(): bool
{
    if (!isLoggedIn() || hasRole('cliente')) {
        return false;
    }
    return isAdmin() || canAccessModule('appointments') || canAccessModule('calendar');
}

/** Historial.php es publico (sin login): recepcion puede crear boletas desde ahi. */
function canUseBoletaHistorial(): bool
{
    return true;
}

function boletaPublicShareUrl(int $ticketId): string
{
    return rtrim(appBaseUrl(), '/') . '/boleta_view.php?id=' . $ticketId . '&resumen=1';
}

function boletaWhatsappShareHref(?string $phone, string $message): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
    if ($digits !== '') {
        if (strlen($digits) === 8) {
            $digits = '506' . $digits;
        }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
    return 'https://wa.me/?text=' . rawurlencode($message);
}

function canBoletaApi(string $action): bool
{
    if (canManageBoletas()) {
        return true;
    }
    $publicActions = ['catalog', 'list', 'search', 'get', 'create', 'checkout'];
    return canUseBoletaHistorial() && in_array($action, $publicActions, true);
}

function ensureBoletaSchema(mysqli $conn): void
{
    if (!dbTableExists($conn, 'client_plates')) {
        return;
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS vehicle_intake_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_number VARCHAR(24) NOT NULL,
            appointment_id INT NULL,
            plate_id INT NOT NULL,
            client_id INT NULL,
            intake_datetime DATETIME NOT NULL,
            estimated_delivery_datetime DATETIME NULL,
            checkout_datetime DATETIME NULL,
            client_full_name VARCHAR(120) NOT NULL,
            client_phone VARCHAR(30) NULL,
            vehicle_brand VARCHAR(80) NULL,
            vehicle_model VARCHAR(80) NULL,
            vehicle_color VARCHAR(60) NULL,
            vehicle_type VARCHAR(80) NULL,
            services_json TEXT NOT NULL,
            service_other VARCHAR(120) NULL,
            agreed_price DECIMAL(10,2) NOT NULL DEFAULT 0,
            payment_method VARCHAR(24) NOT NULL DEFAULT 'efectivo',
            wants_aroma TINYINT(1) NOT NULL DEFAULT 0,
            aroma_type VARCHAR(24) NULL,
            wants_invoice TINYINT(1) NOT NULL DEFAULT 0,
            exterior_status VARCHAR(32) NOT NULL DEFAULT 'sin_danos',
            interior_status VARCHAR(32) NOT NULL DEFAULT 'sin_observaciones',
            media_recorded TINYINT(1) NOT NULL DEFAULT 0,
            preexisting_notes TEXT NULL,
            valuables_left TINYINT(1) NOT NULL DEFAULT 0,
            valuables_detail VARCHAR(255) NULL,
            received_by_name VARCHAR(120) NULL,
            sig_intake_client VARCHAR(255) NULL,
            sig_intake_staff VARCHAR(255) NULL,
            sig_checkout_client VARCHAR(255) NULL,
            sig_checkout_staff VARCHAR(255) NULL,
            photo_path VARCHAR(255) NULL,
            status ENUM('ingreso','en_proceso','listo','entregado','cancelado') NOT NULL DEFAULT 'ingreso',
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_ticket_number (ticket_number),
            KEY idx_vit_plate (plate_id),
            KEY idx_vit_client (client_id),
            KEY idx_vit_appt (appointment_id),
            KEY idx_vit_status (status),
            KEY idx_vit_intake (intake_datetime)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    if (!dbColumnExists($conn, 'vehicle_intake_tickets', 'aroma_type')) {
        $conn->query('ALTER TABLE vehicle_intake_tickets ADD COLUMN aroma_type VARCHAR(24) NULL AFTER wants_aroma');
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS vehicle_intake_attachments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_id INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            kind ENUM('intake','checkout','otro') NOT NULL DEFAULT 'intake',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_via_ticket (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function boletaUploadDir(): string
{
    $dir = __DIR__ . '/../uploads/boletas';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

function boletaSaveDataUrl(?string $dataUrl, string $prefix): ?string
{
    if ($dataUrl === null || $dataUrl === '' || !str_starts_with($dataUrl, 'data:image')) {
        return null;
    }
    if (!preg_match('#^data:image/(png|jpeg|jpg|webp);base64,(.+)$#', $dataUrl, $m)) {
        return null;
    }
    $bin = base64_decode($m[2], true);
    if ($bin === false) {
        return null;
    }
    $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $path = boletaUploadDir() . '/' . $name;
    if (file_put_contents($path, $bin) === false) {
        return null;
    }
    return 'uploads/boletas/' . $name;
}

function boletaSaveUploadedFile(?array $file, string $prefix): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
    if (!in_array($ext, $allowed, true)) {
        return null;
    }
    $name = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = boletaUploadDir() . '/' . $name;
    if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
        return null;
    }
    return 'uploads/boletas/' . $name;
}

/**
 * Acepta un archivo suelto o el arreglo de input multiple (photo[]).
 *
 * @return list<array<string, mixed>>
 */
function boletaNormalizeUploadedFiles(?array $file): array
{
    if ($file === null || !isset($file['name'])) {
        return [];
    }
    if (!is_array($file['name'])) {
        return [$file];
    }
    $files = [];
    $count = count($file['name']);
    for ($i = 0; $i < $count; $i++) {
        $files[] = [
            'name' => $file['name'][$i] ?? '',
            'type' => $file['type'][$i] ?? '',
            'tmp_name' => $file['tmp_name'][$i] ?? '',
            'error' => $file['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $file['size'][$i] ?? 0,
        ];
    }
    return $files;
}

/**
 * @return array{ok: bool, error?: string, paths: list<string>}
 */
function boletaSaveUploadedFiles(?array $file, string $prefix): array
{
    $toSave = [];
    foreach (boletaNormalizeUploadedFiles($file) as $one) {
        $err = (int) ($one['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => 'Una de las fotos supera el tamano maximo permitido.', 'paths' => []];
        }
        if ($err !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'No se pudo subir una de las fotos.', 'paths' => []];
        }
        $ext = strtolower(pathinfo((string) ($one['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'], true)) {
            $label = trim((string) ($one['name'] ?? 'archivo'));
            return ['ok' => false, 'error' => 'Formato no permitido (' . $label . '). Usa jpg, png, webp, gif o pdf.', 'paths' => []];
        }
        $toSave[] = $one;
    }

    $paths = [];
    foreach ($toSave as $one) {
        $saved = boletaSaveUploadedFile($one, $prefix);
        if ($saved === null) {
            return ['ok' => false, 'error' => 'No se pudo guardar una de las fotos.', 'paths' => $paths];
        }
        $paths[] = $saved;
    }
    return ['ok' => true, 'paths' => $paths];
}

function boletaNextTicketNumber(mysqli $conn): string
{
    $year = date('Y');
    $stmt = $conn->prepare("
        SELECT ticket_number FROM vehicle_intake_tickets
        WHERE ticket_number LIKE ?
        ORDER BY id DESC LIMIT 1
    ");
    $like = 'BO-' . $year . '-%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $seq = 1;
    if ($row && preg_match('/BO-\d{4}-(\d+)/', (string) $row['ticket_number'], $m)) {
        $seq = (int) $m[1] + 1;
    }
    return sprintf('BO-%s-%05d', $year, $seq);
}

function boletaMapVehicleTier(string $vehicleType): string
{
    $vl = strtolower(preg_replace('/\s+/', '', $vehicleType) ?? '');
    if (str_contains($vl, 'suv7') || str_contains($vl, 'suvxl') || str_contains($vl, '7')) {
        return 'suv_xl';
    }
    if (str_contains($vl, 'sedan')) {
        return 'sedan';
    }
    return 'suv_5';
}

/** @return array<string, mixed> */
function boletaCatalogPayload(mysqli $conn, string $vehicleTypeInput, ?int $plateId = null): array
{
    $tier = boletaMapVehicleTier($vehicleTypeInput);
    $services = boletaDbServicesActive($conn);
    foreach (boletaExtraServiceOptions() as $extra) {
        $services[] = [
            'key' => (string) $extra['key'],
            'label' => (string) $extra['label'],
            'default_price' => 0.0,
            'editable_price' => true,
            'custom_price' => !empty($extra['custom_price']),
            'other_text' => !empty($extra['other_text']),
        ];
    }

    usort($services, static function (array $a, array $b): int {
        return strcasecmp((string) ($a['label'] ?? ''), (string) ($b['label'] ?? ''));
    });

    $pending = null;
    if ($plateId !== null && $plateId > 0) {
        $plateRow = $conn->prepare('SELECT client_id FROM client_plates WHERE id = ? LIMIT 1');
        $plateRow->bind_param('i', $plateId);
        $plateRow->execute();
        $pr = $plateRow->get_result()->fetch_assoc();
        $clientId = $pr ? (int) ($pr['client_id'] ?? 0) : null;
        $appt = boletaFindLinkableAppointment($conn, $plateId, $clientId ?: null);
        if ($appt) {
            $pending = [
                'id' => (int) $appt['id'],
                'start_datetime' => $appt['start_datetime'],
                'status' => $appt['status'],
                'custom_amount' => (float) ($appt['custom_amount'] ?? 0),
            ];
        }
    }

    return [
        'services' => $services,
        'payment_methods' => boletaPaymentMethods(),
        'pending_appointment' => $pending,
        'vehicle_tier' => $tier,
    ];
}

/** @return array<string, mixed>|null */
function boletaFindLinkableAppointment(mysqli $conn, int $plateId, ?int $clientId): ?array
{
    $stmt = $conn->prepare("
        SELECT a.id, a.start_datetime, a.end_datetime, a.status, a.custom_amount, a.notes, a.service_id
        FROM appointments a
        LEFT JOIN vehicle_intake_tickets t ON t.appointment_id = a.id
        WHERE t.id IS NULL
          AND a.status IN ('pendiente', 'confirmada')
          AND (
            a.plate_id = ?
            OR (? IS NOT NULL AND a.plate_id IS NULL AND a.client_id = ?)
          )
          AND DATE(a.start_datetime) >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
        ORDER BY
          CASE WHEN DATE(a.start_datetime) = CURDATE() THEN 0 ELSE 1 END,
          a.start_datetime ASC
        LIMIT 1
    ");
    $stmt->bind_param('iii', $plateId, $clientId, $clientId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}

function boletaAppointmentHasPayment(mysqli $conn, int $appointmentId): bool
{
    $stmt = $conn->prepare('SELECT id FROM appointment_payments WHERE appointment_id = ? LIMIT 1');
    $stmt->bind_param('i', $appointmentId);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_assoc();
}

/** Usuario valido para created_by / staff_id cuando historial es publico (sin login). */
function boletaResolveActorUserId(mysqli $conn, int $preferredUserId): int
{
    if ($preferredUserId > 0) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->bind_param('i', $preferredUserId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            return (int) $row['id'];
        }
    }

    $staffQ = $conn->query("
        SELECT u.id FROM users u
        INNER JOIN roles r ON r.id = u.role_id
        WHERE r.name IN ('staff', 'admin') AND u.is_active = 1
        ORDER BY u.id ASC LIMIT 1
    ");
    if ($staffQ && ($sr = $staffQ->fetch_assoc())) {
        return (int) $sr['id'];
    }

    $any = $conn->query('SELECT id FROM users WHERE is_active = 1 ORDER BY id ASC LIMIT 1');
    if ($any && ($ar = $any->fetch_assoc())) {
        return (int) $ar['id'];
    }

    throw new RuntimeException('No hay usuarios activos para registrar la cita.');
}

function boletaResolveServiceId(mysqli $conn, string $vehicleTier, array $services): int
{
    foreach ($services as $s) {
        if (empty($s['checked'])) {
            continue;
        }
        if (!empty($s['service_id'])) {
            $sid = (int) $s['service_id'];
            $stmt = $conn->prepare('SELECT id FROM services WHERE id = ? AND is_active = 1 LIMIT 1');
            $stmt->bind_param('i', $sid);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                return (int) $row['id'];
            }
        }
        $key = (string) ($s['key'] ?? '');
        if (preg_match('/^db_(\d+)$/', $key, $m)) {
            return (int) $m[1];
        }
    }

    foreach ($services as $s) {
        if (($s['key'] ?? '') === 'tapiceria' && !empty($s['checked'])) {
            $stmt = $conn->prepare("
                SELECT id FROM services
                WHERE category_key = 'tapiceria' AND vehicle_tier = ? AND is_active = 1
                ORDER BY sort_order LIMIT 1
            ");
            $stmt->bind_param('s', $vehicleTier);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                return (int) $row['id'];
            }
            break;
        }
    }

    $stmt = $conn->prepare("
        SELECT id FROM services
        WHERE category_key = 'lavado_precio_efectivo' AND vehicle_tier = ? AND is_active = 1
        ORDER BY sort_order LIMIT 1
    ");
    $stmt->bind_param('s', $vehicleTier);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        return (int) $row['id'];
    }

    $fallback = $conn->query('SELECT id FROM services WHERE is_active = 1 ORDER BY id LIMIT 1');
    $fr = $fallback ? $fallback->fetch_assoc() : null;
    return $fr ? (int) $fr['id'] : 1;
}

function boletaServicesSummary(array $services, ?string $other): string
{
    $labels = [];
    foreach ($services as $s) {
        if (empty($s['checked'])) {
            continue;
        }
        $key = (string) ($s['key'] ?? '');
        $label = (string) ($s['label'] ?? $key ?: 'Servicio');
        if ($key === 'otro' && $other !== null && $other !== '') {
            $label = 'Otro: ' . $other;
        } elseif (isset($s['price']) && (float) $s['price'] > 0) {
            $label .= ' (₡' . number_format((float) $s['price'], 0, ',', '.') . ')';
        }
        $labels[] = $label;
    }
    return $labels !== [] ? implode(', ', $labels) : 'Servicio en boleta';
}

/**
 * @param array<string, mixed> $data
 * @return array{ok: bool, error?: string, ticket_id?: int, ticket_number?: string, appointment_id?: int, appointment_linked?: bool}
 */
function boletaCreate(mysqli $conn, array $data, int $createdBy): array
{
    $plateRaw = trim((string) ($data['plate'] ?? ''));
    $clientName = trim((string) ($data['client_full_name'] ?? ''));
    $clientPhone = trim((string) ($data['client_phone'] ?? ''));

    if (normalizePlate($plateRaw) === '') {
        return ['ok' => false, 'error' => 'Placa requerida.'];
    }
    if ($clientName === '') {
        return ['ok' => false, 'error' => 'Nombre del cliente requerido.'];
    }

    $intakeParsed = boletaParseIntakeDatetime($data);
    if (!$intakeParsed['ok']) {
        return ['ok' => false, 'error' => $intakeParsed['error'] ?? 'Fecha de ingreso invalida.'];
    }
    $intakeDatetime = $intakeParsed['datetime'];
    $intakeDate = $intakeParsed['date'];

    $estDate = trim((string) ($data['estimated_date'] ?? ''));
    $estTime = trim((string) ($data['estimated_time'] ?? ''));
    $estimatedDelivery = boletaBuildEstimatedDelivery($intakeDate, $estDate, $estTime);

    $services = is_array($data['services'] ?? null) ? $data['services'] : [];
    if ($services === [] && !empty($data['services_json'])) {
        $decoded = json_decode((string) $data['services_json'], true);
        if (is_array($decoded)) {
            $services = $decoded;
        }
    }
    $hasService = false;
    foreach ($services as $s) {
        if (!empty($s['checked'])) {
            $hasService = true;
            break;
        }
    }
    if (!$hasService) {
        return ['ok' => false, 'error' => 'Selecciona al menos un servicio.'];
    }
    $serviceOther = trim((string) ($data['service_other'] ?? ''));
    if (boletaServiceIsChecked($services, 'otro') && $serviceOther === '') {
        return ['ok' => false, 'error' => 'Indica que servicio se realizo en Otro.'];
    }

    $agreedPrice = (float) ($data['agreed_price'] ?? 0);
    $paymentMethod = strtolower(trim((string) ($data['payment_method'] ?? 'efectivo')));
    if (!in_array($paymentMethod, boletaPaymentMethods(), true)) {
        $paymentMethod = 'efectivo';
    }

    $vehicleType = trim((string) ($data['vehicle_type'] ?? ''));
    $vehicleBrand = trim((string) ($data['vehicle_brand'] ?? ''));
    $vehicleModel = trim((string) ($data['vehicle_model'] ?? ''));
    $vehicleColor = trim((string) ($data['vehicle_color'] ?? ''));
    $vehicleLabel = trim(implode(' ', array_filter([$vehicleBrand, $vehicleModel, $vehicleColor, $vehicleType])));

    $clientId = findOrCreateClient($conn, $clientName, '', $clientPhone);
    if ($clientId === null) {
        $clientId = findOrCreateClient(
            $conn,
            $clientName,
            'boleta' . time() . '@reservas.cronosplaza.local',
            $clientPhone
        );
    }
    if ($clientId === null) {
        return ['ok' => false, 'error' => 'No se pudo registrar el cliente.'];
    }

    $plateId = findOrCreatePlate($conn, $plateRaw, $clientId, $vehicleLabel !== '' ? $vehicleLabel : null);
    if ($plateId === null) {
        return ['ok' => false, 'error' => 'No se pudo registrar la placa.'];
    }

    $tier = boletaMapVehicleTier($vehicleType);
    $serviceId = boletaResolveServiceId($conn, $tier, $services);
    $servicesSummary = boletaServicesSummary($services, trim((string) ($data['service_other'] ?? '')));

    $startObj = new DateTime($intakeDatetime, new DateTimeZone('America/Costa_Rica'));
    $endObj = clone $startObj;
    if ($estimatedDelivery !== null) {
        $endObj = new DateTime($estimatedDelivery, new DateTimeZone('America/Costa_Rica'));
        if ($endObj <= $startObj) {
            $endObj = (clone $startObj)->modify('+1 hour');
        }
    } else {
        $endObj->modify('+1 hour');
    }
    $startSql = $startObj->format('Y-m-d H:i:s');
    $endSql = $endObj->format('Y-m-d H:i:s');

    $staffId = boletaResolveActorUserId($conn, $createdBy);
    $actorUserId = $staffId;

    $ticketNumber = boletaNextTicketNumber($conn);
    $notes = 'Boleta ' . $ticketNumber . ' | ' . $servicesSummary;

    $linkedAppt = boletaFindLinkableAppointment($conn, $plateId, $clientId);
    $appointmentLinked = false;

    $conn->begin_transaction();
    try {
        $status = 'confirmada';
        if ($linkedAppt) {
            $appointmentId = (int) $linkedAppt['id'];
            $appointmentLinked = true;
            $apptUpd = $conn->prepare('
                UPDATE appointments SET
                    client_id = ?,
                    plate_id = ?,
                    staff_id = ?,
                    service_id = ?,
                    custom_amount = ?,
                    start_datetime = ?,
                    end_datetime = ?,
                    status = ?,
                    notes = ?
                WHERE id = ?
            ');
            $apptUpd->bind_param(
                'iiiidssssi',
                $clientId,
                $plateId,
                $staffId,
                $serviceId,
                $agreedPrice,
                $startSql,
                $endSql,
                $status,
                $notes,
                $appointmentId
            );
            $apptUpd->execute();
        } else {
            $createdAtSql = appCostaRicaNow();
            $apptStmt = $conn->prepare('
                INSERT INTO appointments (
                    client_id, plate_id, staff_id, service_id, custom_amount,
                    start_datetime, end_datetime, status, notes, created_by, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $apptStmt->bind_param(
                'iiiidssssis',
                $clientId,
                $plateId,
                $staffId,
                $serviceId,
                $agreedPrice,
                $startSql,
                $endSql,
                $status,
                $notes,
                $actorUserId,
                $createdAtSql
            );
            $apptStmt->execute();
            $appointmentId = (int) $conn->insert_id;
        }

        $servicesJson = json_encode($services, JSON_UNESCAPED_UNICODE) ?: '[]';
        $sigClient = boletaSaveDataUrl($data['sig_intake_client'] ?? null, 'sig_in_c_' . $ticketNumber);
        $sigStaff = boletaSaveDataUrl($data['sig_intake_staff'] ?? null, 'sig_in_s_' . $ticketNumber);
        $savedPhotos = boletaSaveUploadedFiles($data['photo_file'] ?? null, 'photo_' . $ticketNumber);
        if (!$savedPhotos['ok']) {
            $conn->rollback();
            return ['ok' => false, 'error' => $savedPhotos['error'] ?? 'No se pudieron guardar las fotos.'];
        }
        $photoPaths = $savedPhotos['paths'];
        $photoPath = $photoPaths[0] ?? null;

        $wantsAroma = !empty($data['wants_aroma']) ? 1 : 0;
        $aromaType = boletaParseAromaType($data, (bool) $wantsAroma);
        if ($wantsAroma && $aromaType === null) {
            $conn->rollback();
            return ['ok' => false, 'error' => 'Selecciona el tipo de aroma (Carro Nuevo o Negro).'];
        }
        $wantsInvoice = !empty($data['wants_invoice']) ? 1 : 0;
        $exterior = in_array($data['exterior_status'] ?? '', ['sin_danos', 'con_observaciones'], true)
            ? $data['exterior_status'] : 'sin_danos';
        $interior = in_array($data['interior_status'] ?? '', ['sin_observaciones', 'con_observaciones'], true)
            ? $data['interior_status'] : 'sin_observaciones';
        $mediaRecorded = ((string) ($data['media_recorded'] ?? '0')) === '1' ? 1 : 0;
        $preexisting = trim((string) ($data['preexisting_notes'] ?? ''));
        $valuablesLeft = ((string) ($data['valuables_left'] ?? '0')) === '1' ? 1 : 0;
        $valuablesDetail = trim((string) ($data['valuables_detail'] ?? ''));
        $receivedBy = trim((string) ($data['received_by_name'] ?? ''));
        $serviceOther = trim((string) ($data['service_other'] ?? ''));
        if (!boletaServiceIsChecked($services, 'otro')) {
            $serviceOther = '';
        }

        $ticketStatus = 'ingreso';
        $ticketStmt = $conn->prepare('
            INSERT INTO vehicle_intake_tickets (
                ticket_number, appointment_id, plate_id, client_id,
                intake_datetime, estimated_delivery_datetime,
                client_full_name, client_phone,
                vehicle_brand, vehicle_model, vehicle_color, vehicle_type,
                services_json, service_other, agreed_price, payment_method,
                wants_aroma, aroma_type, wants_invoice, exterior_status, interior_status,
                media_recorded, preexisting_notes, valuables_left, valuables_detail,
                received_by_name, sig_intake_client, sig_intake_staff, photo_path,
                status, created_by
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ');
        $ticketStmt->bind_param(
            'siiissssssssssdsisissisissssssi',
            $ticketNumber,
            $appointmentId,
            $plateId,
            $clientId,
            $intakeDatetime,
            $estimatedDelivery,
            $clientName,
            $clientPhone,
            $vehicleBrand,
            $vehicleModel,
            $vehicleColor,
            $vehicleType,
            $servicesJson,
            $serviceOther,
            $agreedPrice,
            $paymentMethod,
            $wantsAroma,
            $aromaType,
            $wantsInvoice,
            $exterior,
            $interior,
            $mediaRecorded,
            $preexisting,
            $valuablesLeft,
            $valuablesDetail,
            $receivedBy,
            $sigClient,
            $sigStaff,
            $photoPath,
            $ticketStatus,
            $actorUserId
        );
        $ticketStmt->execute();
        $ticketId = (int) $conn->insert_id;

        if ($photoPaths !== []) {
            $att = $conn->prepare('INSERT INTO vehicle_intake_attachments (ticket_id, file_path, kind) VALUES (?, ?, ?)');
            $kind = 'intake';
            foreach ($photoPaths as $path) {
                $att->bind_param('iss', $ticketId, $path, $kind);
                $att->execute();
            }
        }

        $conn->commit();

        return [
            'ok' => true,
            'ticket_id' => $ticketId,
            'ticket_number' => $ticketNumber,
            'appointment_id' => $appointmentId,
            'appointment_linked' => $appointmentLinked,
        ];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => 'Error al guardar: ' . $e->getMessage()];
    }
}

/** @return array{ok: bool, error?: string} */
function boletaCheckout(mysqli $conn, int $ticketId, array $data, int $userId): array
{
    $stmt = $conn->prepare('SELECT * FROM vehicle_intake_tickets WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $ticketId);
    $stmt->execute();
    $ticket = $stmt->get_result()->fetch_assoc();
    if (!$ticket) {
        return ['ok' => false, 'error' => 'Boleta no encontrada.'];
    }

    $checkoutDate = trim((string) ($data['checkout_date'] ?? '')) ?: date('Y-m-d');
    $checkoutTime = trim((string) ($data['checkout_time'] ?? '')) ?: date('H:i');
    $checkoutDatetime = $checkoutDate . ' ' . (strlen($checkoutTime) === 5 ? $checkoutTime . ':00' : $checkoutTime);

    $sigClient = boletaSaveDataUrl($data['sig_checkout_client'] ?? null, 'sig_out_c_' . $ticket['ticket_number']);
    $sigStaff = boletaSaveDataUrl($data['sig_checkout_staff'] ?? null, 'sig_out_s_' . $ticket['ticket_number']);
    $photoPath = boletaSaveUploadedFile($data['checkout_photo'] ?? null, 'cout_' . $ticket['ticket_number']);
    $payment = boletaParseCheckoutPayment($data, $ticket);

    $conn->begin_transaction();
    try {
        $status = 'entregado';
        $upd = $conn->prepare('
            UPDATE vehicle_intake_tickets SET
                checkout_datetime = ?,
                sig_checkout_client = COALESCE(?, sig_checkout_client),
                sig_checkout_staff = COALESCE(?, sig_checkout_staff),
                agreed_price = ?,
                payment_method = ?,
                status = ?
            WHERE id = ?
        ');
        $upd->bind_param(
            'sssdssi',
            $checkoutDatetime,
            $sigClient,
            $sigStaff,
            $payment['agreed_price'],
            $payment['payment_method'],
            $status,
            $ticketId
        );
        $upd->execute();

        if ($photoPath !== null) {
            $att = $conn->prepare('INSERT INTO vehicle_intake_attachments (ticket_id, file_path, kind) VALUES (?, ?, ?)');
            $kind = 'checkout';
            $att->bind_param('iss', $ticketId, $photoPath, $kind);
            $att->execute();
        }

        if (!empty($ticket['appointment_id'])) {
            $apptId = (int) $ticket['appointment_id'];
            $apptUpd = $conn->prepare("UPDATE appointments SET status = 'completada', custom_amount = ? WHERE id = ?");
            $apptUpd->bind_param('di', $payment['agreed_price'], $apptId);
            $apptUpd->execute();

            $payResult = moneySyncAppointmentPayment(
                $conn,
                $apptId,
                $payment['agreed_price'],
                $payment['payment_method'],
                null,
                (string) ($ticket['services_json'] ?? ''),
                (string) ($ticket['service_other'] ?? '')
            );
            if (!$payResult['ok']) {
                throw new RuntimeException($payResult['error'] ?? 'No se pudo registrar el pago.');
            }
        }

        $conn->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

/** @return array<int, array<string, mixed>> */
function boletaList(mysqli $conn, ?string $plate = null, int $limit = 100): array
{
    if ($plate !== null && normalizePlate($plate) !== '') {
        $norm = normalizePlate($plate);
        $stmt = $conn->prepare('
            SELECT t.*, p.plate_display, a.status AS appt_status
            FROM vehicle_intake_tickets t
            INNER JOIN client_plates p ON p.id = t.plate_id
            LEFT JOIN appointments a ON a.id = t.appointment_id
            WHERE p.plate_normalized = ?
            ORDER BY t.intake_datetime DESC
            LIMIT ' . (int) $limit . '
        ');
        $stmt->bind_param('s', $norm);
    } else {
        $stmt = $conn->prepare('
            SELECT t.*, p.plate_display, a.status AS appt_status
            FROM vehicle_intake_tickets t
            INNER JOIN client_plates p ON p.id = t.plate_id
            LEFT JOIN appointments a ON a.id = t.appointment_id
            ORDER BY t.intake_datetime DESC
            LIMIT ' . (int) $limit . '
        ');
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** @return array<string, mixed>|null */
function boletaGet(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('
        SELECT t.*, p.plate_display, p.plate_normalized, u.full_name AS client_linked_name
        FROM vehicle_intake_tickets t
        INNER JOIN client_plates p ON p.id = t.plate_id
        LEFT JOIN users u ON u.id = t.client_id
        WHERE t.id = ?
        LIMIT 1
    ');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return null;
    }
    $row['services'] = json_decode((string) ($row['services_json'] ?? '[]'), true) ?: [];
    $att = $conn->prepare('SELECT id, file_path, kind, created_at FROM vehicle_intake_attachments WHERE ticket_id = ?');
    $att->bind_param('i', $id);
    $att->execute();
    $row['attachments'] = $att->get_result()->fetch_all(MYSQLI_ASSOC);
    return $row;
}

/**
 * Servicios para el formulario de edicion: catalogo activo mas los que ya trae la boleta.
 *
 * @param list<array<string, mixed>> $existing
 * @return list<array<string, mixed>>
 */
function boletaEditServiceOptions(mysqli $conn, array $existing): array
{
    $options = [];
    foreach (boletaDbServicesActive($conn) as $svc) {
        $options[(string) $svc['key']] = $svc;
    }
    foreach (boletaExtraServiceOptions() as $extra) {
        $key = (string) $extra['key'];
        $options[$key] = [
            'key' => $key,
            'label' => (string) $extra['label'],
            'default_price' => 0.0,
            'editable_price' => true,
            'other_text' => !empty($extra['other_text']),
        ];
    }
    foreach ($existing as $svc) {
        $key = (string) ($svc['key'] ?? '');
        if ($key === '' || isset($options[$key])) {
            continue;
        }
        $options[$key] = [
            'key' => $key,
            'label' => (string) ($svc['label'] ?? $key),
            'default_price' => (float) ($svc['price'] ?? 0),
            'editable_price' => true,
            'service_id' => isset($svc['service_id']) ? (int) $svc['service_id'] : null,
        ];
    }
    uasort($options, static function (array $a, array $b): int {
        return strcasecmp((string) ($a['label'] ?? ''), (string) ($b['label'] ?? ''));
    });
    return array_values($options);
}

/**
 * Actualiza solo la boleta. No toca la cita, el pago ni la placa.
 *
 * @param array<string, mixed> $data
 * @return array{ok: bool, error?: string}
 */
function boletaUpdateTicket(mysqli $conn, int $ticketId, array $data): array
{
    $ticket = boletaGet($conn, $ticketId);
    if (!$ticket) {
        return ['ok' => false, 'error' => 'La boleta no existe.'];
    }

    $clientName = trim((string) ($data['client_full_name'] ?? ''));
    if ($clientName === '') {
        return ['ok' => false, 'error' => 'El nombre del cliente es requerido.'];
    }

    $intakeParsed = boletaParseIntakeDatetime($data);
    if (!$intakeParsed['ok']) {
        return ['ok' => false, 'error' => $intakeParsed['error'] ?? 'Fecha de ingreso invalida.'];
    }
    $intakeDatetime = (string) $intakeParsed['datetime'];
    $intakeDate = (string) $intakeParsed['date'];
    $estimatedDelivery = boletaBuildEstimatedDelivery(
        $intakeDate,
        trim((string) ($data['estimated_date'] ?? '')),
        trim((string) ($data['estimated_time'] ?? ''))
    );

    $options = boletaEditServiceOptions($conn, $ticket['services'] ?? []);
    $checkedKeys = $data['service_keys'] ?? [];
    if (!is_array($checkedKeys)) {
        $checkedKeys = [];
    }
    $checkedMap = array_fill_keys(array_map('strval', $checkedKeys), true);
    $prices = is_array($data['service_price'] ?? null) ? $data['service_price'] : [];
    $services = [];
    $hasService = false;
    foreach ($options as $opt) {
        $key = (string) ($opt['key'] ?? '');
        if ($key === '') {
            continue;
        }
        $isChecked = isset($checkedMap[$key]);
        if ($isChecked) {
            $hasService = true;
        }
        $item = [
            'key' => $key,
            'label' => (string) ($opt['label'] ?? $key),
            'checked' => $isChecked,
            'custom_price' => true,
            'price' => max(0, (float) ($prices[$key] ?? $opt['default_price'] ?? 0)),
        ];
        if (!empty($opt['service_id'])) {
            $item['service_id'] = (int) $opt['service_id'];
        }
        $services[] = $item;
    }
    if (!$hasService) {
        return ['ok' => false, 'error' => 'Selecciona al menos un servicio.'];
    }

    $serviceOther = trim((string) ($data['service_other'] ?? ''));
    if (!isset($checkedMap['otro'])) {
        $serviceOther = '';
    } elseif ($serviceOther === '') {
        return ['ok' => false, 'error' => 'Indica que servicio se realizo en Otro.'];
    }

    $paymentMethod = strtolower(trim((string) ($data['payment_method'] ?? 'efectivo')));
    if (!in_array($paymentMethod, boletaPaymentMethods(), true)) {
        $paymentMethod = 'efectivo';
    }
    $agreedPrice = max(0, (float) ($data['agreed_price'] ?? 0));
    $wantsAroma = !empty($data['wants_aroma']) ? 1 : 0;
    $aromaType = boletaParseAromaType($data, (bool) $wantsAroma);
    if ($wantsAroma && $aromaType === null) {
        return ['ok' => false, 'error' => 'Selecciona el tipo de aroma (Carro Nuevo o Negro).'];
    }
    $wantsInvoice = !empty($data['wants_invoice']) ? 1 : 0;
    $exterior = in_array($data['exterior_status'] ?? '', ['sin_danos', 'con_observaciones'], true)
        ? (string) $data['exterior_status'] : 'sin_danos';
    $interior = in_array($data['interior_status'] ?? '', ['sin_observaciones', 'con_observaciones'], true)
        ? (string) $data['interior_status'] : 'sin_observaciones';
    $mediaRecorded = ((string) ($data['media_recorded'] ?? '0')) === '1' ? 1 : 0;
    $valuablesLeft = ((string) ($data['valuables_left'] ?? '0')) === '1' ? 1 : 0;
    $status = trim((string) ($data['status'] ?? $ticket['status'] ?? 'ingreso'));
    $allowedStatus = ['ingreso', 'en_proceso', 'listo', 'entregado', 'cancelado'];
    if (!in_array($status, $allowedStatus, true)) {
        $status = (string) ($ticket['status'] ?? 'ingreso');
    }

    $checkoutDate = trim((string) ($data['checkout_date'] ?? ''));
    $checkoutTime = trim((string) ($data['checkout_time'] ?? ''));
    $checkoutDatetime = null;
    if ($checkoutDate !== '' || $checkoutTime !== '') {
        if ($checkoutDate === '' || $checkoutTime === '') {
            return ['ok' => false, 'error' => 'Completa fecha y hora de salida, o dejala ambas vacias.'];
        }
        $checkoutDatetime = boletaBuildEstimatedDelivery($checkoutDate, $checkoutDate, $checkoutTime);
        if ($checkoutDatetime === null) {
            return ['ok' => false, 'error' => 'Fecha u hora de salida invalida.'];
        }
    }

    $clientPhone = trim((string) ($data['client_phone'] ?? ''));
    $vehicleBrand = trim((string) ($data['vehicle_brand'] ?? ''));
    $vehicleModel = trim((string) ($data['vehicle_model'] ?? ''));
    $vehicleColor = trim((string) ($data['vehicle_color'] ?? ''));
    $vehicleType = trim((string) ($data['vehicle_type'] ?? ''));
    $preexisting = trim((string) ($data['preexisting_notes'] ?? ''));
    $valuablesDetail = trim((string) ($data['valuables_detail'] ?? ''));
    $receivedBy = trim((string) ($data['received_by_name'] ?? ''));
    $servicesJson = json_encode($services, JSON_UNESCAPED_UNICODE) ?: '[]';

    $stmt = $conn->prepare('
        UPDATE vehicle_intake_tickets SET
            intake_datetime = ?,
            estimated_delivery_datetime = ?,
            checkout_datetime = ?,
            client_full_name = ?,
            client_phone = ?,
            vehicle_brand = ?,
            vehicle_model = ?,
            vehicle_color = ?,
            vehicle_type = ?,
            services_json = ?,
            service_other = ?,
            agreed_price = ?,
            payment_method = ?,
            wants_aroma = ?,
            aroma_type = ?,
            wants_invoice = ?,
            exterior_status = ?,
            interior_status = ?,
            media_recorded = ?,
            preexisting_notes = ?,
            valuables_left = ?,
            valuables_detail = ?,
            received_by_name = ?,
            status = ?
        WHERE id = ?
        LIMIT 1
    ');
    $stmt->bind_param(
        'sssssssssssdsisissisisssi',
        $intakeDatetime,
        $estimatedDelivery,
        $checkoutDatetime,
        $clientName,
        $clientPhone,
        $vehicleBrand,
        $vehicleModel,
        $vehicleColor,
        $vehicleType,
        $servicesJson,
        $serviceOther,
        $agreedPrice,
        $paymentMethod,
        $wantsAroma,
        $aromaType,
        $wantsInvoice,
        $exterior,
        $interior,
        $mediaRecorded,
        $preexisting,
        $valuablesLeft,
        $valuablesDetail,
        $receivedBy,
        $status,
        $ticketId
    );
    if (!$stmt->execute()) {
        return ['ok' => false, 'error' => 'No se pudo guardar la boleta.'];
    }
    return ['ok' => true];
}

function boletaUnlinkLocalFile(?string $relativePath): void
{
    $relativePath = str_replace('\\', '/', trim((string) $relativePath));
    if ($relativePath === '' || str_contains($relativePath, '..') || !str_starts_with($relativePath, 'uploads/boletas/')) {
        return;
    }
    $full = __DIR__ . '/../' . $relativePath;
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * Borra la boleta, sus adjuntos y la cita vinculada (con su pago, si existe).
 *
 * @return array{ok: bool, error?: string, ticket_number?: string, appointment_deleted?: bool}
 */
function boletaDelete(mysqli $conn, int $ticketId): array
{
    if ($ticketId <= 0) {
        return ['ok' => false, 'error' => 'Boleta invalida.'];
    }

    $ticket = boletaGet($conn, $ticketId);
    if (!$ticket) {
        return ['ok' => false, 'error' => 'La boleta no existe.'];
    }

    $appointmentId = (int) ($ticket['appointment_id'] ?? 0);
    $paths = [];
    foreach ($ticket['attachments'] ?? [] as $att) {
        $paths[] = (string) ($att['file_path'] ?? '');
    }
    foreach (['photo_path', 'sig_intake_client', 'sig_intake_staff', 'sig_checkout_client', 'sig_checkout_staff'] as $field) {
        $paths[] = (string) ($ticket[$field] ?? '');
    }

    $conn->begin_transaction();
    try {
        $delAtt = $conn->prepare('DELETE FROM vehicle_intake_attachments WHERE ticket_id = ?');
        $delAtt->bind_param('i', $ticketId);
        $delAtt->execute();

        $delTicket = $conn->prepare('DELETE FROM vehicle_intake_tickets WHERE id = ? LIMIT 1');
        $delTicket->bind_param('i', $ticketId);
        $delTicket->execute();
        if ($delTicket->affected_rows < 1) {
            throw new RuntimeException('No se pudo borrar la boleta.');
        }

        $appointmentDeleted = false;
        if ($appointmentId > 0) {
            if (dbTableExists($conn, 'appointment_payments')) {
                $delPay = $conn->prepare('DELETE FROM appointment_payments WHERE appointment_id = ?');
                $delPay->bind_param('i', $appointmentId);
                $delPay->execute();
            }
            $delAppt = $conn->prepare('DELETE FROM appointments WHERE id = ? LIMIT 1');
            $delAppt->bind_param('i', $appointmentId);
            $delAppt->execute();
            $appointmentDeleted = $delAppt->affected_rows > 0;
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => 'No se pudo borrar la boleta: ' . $e->getMessage()];
    }

    foreach ($paths as $path) {
        boletaUnlinkLocalFile($path);
    }

    return [
        'ok' => true,
        'ticket_number' => (string) ($ticket['ticket_number'] ?? ''),
        'appointment_deleted' => $appointmentDeleted,
    ];
}

function boletaInferVehicleTypeFromLabel(string $label): string
{
    $vl = strtolower($label);
    if (str_contains($vl, 'sedan') || str_contains($vl, 'sedán')) {
        return 'Sedan';
    }
    if (str_contains($vl, 'suv7') || str_contains($vl, 'suv xl') || preg_match('/\b7\b/u', $vl)) {
        return 'SUV XL 7 puestos';
    }
    if (str_contains($vl, 'suv')) {
        return 'SUV 5 puestos';
    }
    return '';
}

/** @return array{brand: string, model: string, color: string} */
function boletaParseVehicleLabel(string $label): array
{
    $out = ['brand' => '', 'model' => '', 'color' => ''];
    $label = trim($label);
    if ($label === '') {
        return $out;
    }

    $knownColors = [
        'negro', 'blanco', 'gris', 'plateado', 'plata', 'rojo', 'azul', 'verde',
        'beige', 'dorado', 'amarillo', 'cafe', 'café', 'marron', 'marrón', 'morado', 'naranja', 'celeste',
    ];
    $parts = preg_split('/\s+/u', $label) ?: [];
    if ($parts === []) {
        return $out;
    }

    $last = strtolower((string) end($parts));
    if (in_array($last, $knownColors, true)) {
        $out['color'] = (string) array_pop($parts);
    }

    $knownBrands = [
        'toyota', 'honda', 'nissan', 'hyundai', 'kia', 'mazda', 'suzuki', 'mitsubishi',
        'chevrolet', 'ford', 'bmw', 'mercedes', 'volkswagen', 'vw', 'jeep', 'ram', 'isuzu',
    ];

    if (count($parts) >= 2 && in_array(strtolower((string) $parts[0]), $knownBrands, true)) {
        $brand = strtolower((string) $parts[0]);
        $out['brand'] = $brand === 'vw' ? 'Volkswagen' : ucfirst($brand);
        $out['model'] = implode(' ', array_slice($parts, 1));
    } elseif (count($parts) === 1) {
        $out['model'] = (string) $parts[0];
    } elseif (count($parts) >= 2) {
        $out['brand'] = (string) $parts[0];
        $out['model'] = implode(' ', array_slice($parts, 1));
    }

    return $out;
}

/** @return array{brand: string, model: string, color: string, type: string, label: string} */
function boletaVehicleFromPlate(mysqli $conn, int $plateId, ?string $vehicleLabel): array
{
    $vehicle = [
        'brand' => '',
        'model' => '',
        'color' => '',
        'type' => '',
        'label' => trim((string) $vehicleLabel),
    ];

    if (dbTableExists($conn, 'vehicle_intake_tickets')) {
        $stmt = $conn->prepare('
            SELECT vehicle_brand, vehicle_model, vehicle_color, vehicle_type
            FROM vehicle_intake_tickets
            WHERE plate_id = ?
            ORDER BY intake_datetime DESC
            LIMIT 1
        ');
        $stmt->bind_param('i', $plateId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $vehicle['brand'] = trim((string) ($row['vehicle_brand'] ?? ''));
            $vehicle['model'] = trim((string) ($row['vehicle_model'] ?? ''));
            $vehicle['color'] = trim((string) ($row['vehicle_color'] ?? ''));
            $vehicle['type'] = trim((string) ($row['vehicle_type'] ?? ''));
        }
    }

    if ($vehicle['brand'] === '' && $vehicle['model'] === '' && $vehicle['label'] !== '') {
        $parsed = boletaParseVehicleLabel($vehicle['label']);
        foreach ($parsed as $key => $val) {
            if ($vehicle[$key] === '' && $val !== '') {
                $vehicle[$key] = $val;
            }
        }
    }

    if ($vehicle['type'] === '') {
        $vehicle['type'] = boletaInferVehicleTypeFromLabel($vehicle['label']);
    }

    return $vehicle;
}

function boletaStatusLabel(string $status): string
{
    return match ($status) {
        'ingreso' => 'Ingreso',
        'en_proceso' => 'En proceso',
        'listo' => 'Listo para entrega',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
        default => ucfirst($status),
    };
}

function boletaIsImagePath(string $path): bool
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
}

function boletaAttachmentKindLabel(string $kind): string
{
    return match ($kind) {
        'intake' => 'Ingreso',
        'checkout' => 'Entrega',
        default => ucfirst($kind),
    };
}

/** @return list<array{file_path: string, kind: string, is_image: bool}> */
function boletaCollectMedia(array $ticket): array
{
    $items = [];
    $seen = [];

    foreach ($ticket['attachments'] ?? [] as $att) {
        $path = trim((string) ($att['file_path'] ?? ''));
        if ($path === '' || isset($seen[$path])) {
            continue;
        }
        $seen[$path] = true;
        $items[] = [
            'file_path' => $path,
            'kind' => (string) ($att['kind'] ?? 'otro'),
            'is_image' => boletaIsImagePath($path),
        ];
    }

    $photoPath = trim((string) ($ticket['photo_path'] ?? ''));
    if ($photoPath !== '' && !isset($seen[$photoPath])) {
        $items[] = [
            'file_path' => $photoPath,
            'kind' => 'intake',
            'is_image' => boletaIsImagePath($photoPath),
        ];
    }

    return $items;
}
