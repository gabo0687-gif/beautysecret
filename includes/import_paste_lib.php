<?php
declare(strict_types=1);

/** SQL base embebido (no depende de leer archivo en disco). */
function pasteSqlHeader(): string
{
    return <<<'SQL'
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

SQL;
}

function pasteSqlProcessing(): string
{
    return <<<'SQL'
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

SQL;
}

function pasteSplitColumns(string $line): array
{
    return str_getcsv($line, pasteDetectDelimiter($line), '"', '\\');
}

function pasteStripAccents(string $s): string
{
    $out = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    return $out !== false ? $out : $s;
}

function pasteSlug(string $s): string
{
    $s = strtolower(pasteStripAccents($s));
    $s = preg_replace('/[^a-z0-9]+/', '_', $s) ?? '';
    $s = trim($s, '_');
    return substr($s !== '' ? $s : 'cliente', 0, 55);
}

function pastePhoneDigits(?string $phone): string
{
    return preg_replace('/\D/', '', (string) $phone) ?? '';
}

function pastePhoneLast8(?string $phone): string
{
    $d = pastePhoneDigits($phone);
    return strlen($d) >= 8 ? substr($d, -8) : $d;
}

function pasteParseDate(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return date('Y-m-d');
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
        return $raw;
    }
    if (!preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $raw, $m)) {
        return $raw;
    }
    $a = (int) $m[1];
    $b = (int) $m[2];
    $y = (int) $m[3];
    // CR: dia/mes. Si el 2do numero > 12 es mes/dia (ej. 3/28/2026 = marzo 28).
    if ($a > 12) {
        $d = $a;
        $mo = $b;
    } elseif ($b > 12) {
        $mo = $a;
        $d = $b;
    } else {
        $d = $a;
        $mo = $b;
    }
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

function pasteParseAmount(string $raw): float
{
    $raw = preg_replace('/[^\d.,]/', '', $raw) ?? '';
    $raw = str_replace(',', '', $raw);
    return (float) $raw;
}

function pasteNormalizePlate(?string $raw): ?string
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    $clean = strtoupper(preg_replace('/[\s\-\/]+/', '', $raw) ?? '');
    return $clean !== '' ? $clean : null;
}

function pasteSplitPlates(?string $raw): array
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return [null, null];
    }
    if (str_contains($raw, '/')) {
        [$a, $b] = array_map('trim', explode('/', $raw, 2));
        return [pasteNormalizePlate($a), pasteNormalizePlate($b)];
    }
    return [pasteNormalizePlate($raw), null];
}

function pasteMapTier(string $vehicle, float $amount): array
{
    $vl = strtolower(preg_replace('/\s+/', '', $vehicle) ?? '');
    $label = trim($vehicle) !== '' ? trim($vehicle) : 'Vehiculo';
    if ($vl === '') {
        if ($amount >= 17000) {
            return ['suv_xl', 'SUV XL / 7'];
        }
        if ($amount >= 13500) {
            return ['suv_5', 'SUV 5 puestos'];
        }
        return ['sedan', 'Sedan'];
    }
    if (str_contains($vl, 'suv7') || str_contains($vl, 'suvxl') || str_contains($vl, 'suv6')) {
        return ['suv_xl', $label];
    }
    if (str_contains($vl, 'sedan')) {
        return ['sedan', $label];
    }
    if (str_contains($vl, 'moto')) {
        return ['sedan', $label];
    }
    if ($vl === 'suv' || str_contains($vl, 'suv5') || str_contains($vl, 'pickup') || str_contains($vl, 'sillon')) {
        return ['suv_5', $label];
    }
    return ['suv_5', $label];
}

function pasteSqlQuote(?string $value): string
{
    if ($value === null || $value === '') {
        return 'NULL';
    }
    return "'" . str_replace("'", "''", $value) . "'";
}

function pasteRemoveBom(string $text): string
{
    if (str_starts_with($text, "\xEF\xBB\xBF")) {
        return substr($text, 3);
    }
    return $text;
}

function pasteDetectDelimiter(string $line): string
{
    $tabs = substr_count($line, "\t");
    $semis = substr_count($line, ';');
    $commas = substr_count($line, ',');
    if ($tabs >= 5) {
        return "\t";
    }
    if ($semis > $commas) {
        return ';';
    }
    return ',';
}

function pasteHeaderKey(string $header): string
{
    $h = strtolower(pasteStripAccents(trim($header)));
    $h = preg_replace('/[^a-z0-9]+/', '_', $h) ?? '';
    return trim($h, '_');
}

/** @return array<string, int|null> */
function pasteBuildColumnMap(array $headers): array
{
    $map = [
        'fecha' => null,
        'nombre' => null,
        'tipo_servicio' => null,
        'cantidad' => null,
        'tipo_vehiculo' => null,
        'extras' => null,
        'forma_pago' => null,
        'monto' => null,
        'observaciones' => null,
        'personal' => null,
        'telefono' => null,
        'placa' => null,
    ];

    $rules = [
        'fecha' => ['fecha'],
        'nombre' => ['nombre_completo_del_cliente', 'nombre_completo', 'nombre_cliente', 'nombre'],
        'tipo_servicio' => ['tipo_de_servicio', 'tipo_servicio', 'servicio'],
        'cantidad' => ['cantidad_de_vehiculos', 'cantidad_vehiculos', 'cantidad'],
        'tipo_vehiculo' => ['tipo_de_vehiculo', 'tipo_vehiculo', 'vehiculo'],
        'extras' => ['servicios_adicionales', 'adicionales', 'extras'],
        'forma_pago' => ['forma_de_pago', 'forma_pago', 'pago'],
        'monto' => ['monto', 'total', 'precio'],
        'observaciones' => ['observaciones', 'observacion', 'notas'],
        'personal' => ['personal_que_atendio', 'personal_atendio', 'personal', 'atendio'],
        'telefono' => ['telefono', 'tel', 'celular'],
        'placa' => ['placa', 'plate'],
    ];

    foreach ($headers as $idx => $header) {
        $key = pasteHeaderKey((string) $header);
        if ($key === '') {
            continue;
        }
        foreach ($rules as $field => $needles) {
            if ($map[$field] !== null) {
                continue;
            }
            foreach ($needles as $needle) {
                if ($key === $needle || str_contains($key, $needle)) {
                    $map[$field] = (int) $idx;
                    break 2;
                }
            }
        }
    }

    return $map;
}

function pasteCol(array $cols, ?int $idx): string
{
    if ($idx === null || !isset($cols[$idx])) {
        return '';
    }
    return trim((string) $cols[$idx]);
}

function pasteIsValidDate(string $isoDate): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $isoDate, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/**
 * @param array<string, int|null> $colMap
 * @return list<array<string, mixed>>
 */
function pasteBuildRowsFromColumns(array $cols, array $colMap, int $lineNum, array &$dayCounters): array
{
    $fechaRaw = pasteCol($cols, $colMap['fecha']);
    if ($fechaRaw === '') {
        return [];
    }

    $fecha = pasteParseDate($fechaRaw);
    if (!pasteIsValidDate($fecha)) {
        return [];
    }

    $nombre = pasteCol($cols, $colMap['nombre']);
    if ($nombre === '') {
        return [];
    }

    $tipoServicio = pasteCol($cols, $colMap['tipo_servicio']) ?: 'Lavado Premium';
    $cantidad = max(1, (int) preg_replace('/\D/', '', pasteCol($cols, $colMap['cantidad']) ?: '1'));
    $tipoVehiculo = pasteCol($cols, $colMap['tipo_vehiculo']);
    $extras = pasteCol($cols, $colMap['extras']);
    $formaPago = pasteCol($cols, $colMap['forma_pago']) ?: 'sinpe';
    $monto = pasteParseAmount(pasteCol($cols, $colMap['monto']) ?: '0');
    $observaciones = pasteCol($cols, $colMap['observaciones']);
    $personal = pasteCol($cols, $colMap['personal']);
    $telefonoRaw = pasteCol($cols, $colMap['telefono']);
    $placaRaw = pasteCol($cols, $colMap['placa']);

    [$tier, $vlabel] = pasteMapTier($tipoVehiculo, $monto);
    $allowZeroAmount = (bool) preg_match('/regalia|pendiente|regal/i', $formaPago . ' ' . $tipoServicio);
    if ($monto <= 0 && !$allowZeroAmount) {
        $monto = match ($tier) {
            'sedan' => 12000.0,
            'suv_xl' => 17000.0,
            default => 15000.0,
        };
    }

    $phoneDigits = pastePhoneDigits($telefonoRaw);
    $phone = $phoneDigits !== '' ? $phoneDigits : null;
    $last8 = pastePhoneLast8($telefonoRaw);
    $slugBase = pasteSlug($nombre);
    $clientKey = $last8 !== '' ? $slugBase . '_' . $last8 : $slugBase . '_' . str_replace('-', '', $fecha);

    if (!isset($dayCounters[$fecha])) {
        $dayCounters[$fecha] = 0;
    }

    [$plate1, $plate2] = pasteSplitPlates($placaRaw);
    $plates = array_values(array_filter([$plate1, $plate2], static fn ($p) => $p !== null));

    $units = $cantidad >= 2 && count($plates) >= 2
        ? array_slice($plates, 0, $cantidad)
        : ($cantidad >= 2 && count($plates) === 1
            ? array_fill(0, $cantidad, $plates[0])
            : [$plate1]);

    if ($cantidad >= 2 && count($units) >= 2) {
        $amountEach = round($monto / count($units), 2);
    } else {
        $amountEach = $monto;
        $units = [$plate1];
    }

    $built = [];
    foreach ($units as $idx => $plate) {
        $slotMinutes = $dayCounters[$fecha] * 30;
        $hour = 9 + intdiv($slotMinutes, 60);
        $minute = $slotMinutes % 60;
        $slotTime = sprintf('%02d:%02d:00', $hour, $minute);
        $suffix = str_pad((string) $dayCounters[$fecha], 3, '0', STR_PAD_LEFT);
        if (count($units) > 1) {
            $suffix .= chr(97 + $idx);
        }
        $importKey = 'csv_L' . str_pad((string) $lineNum, 5, '0', STR_PAD_LEFT)
            . '_' . str_replace('-', '', $fecha) . '_' . $suffix;

        $built[] = [
            'import_key' => $importKey,
            'client_key' => $clientKey,
            'svc_date' => $fecha,
            'slot_time' => $slotTime,
            'full_name' => $nombre,
            'phone' => $phone,
            'vehicle_tier' => $tier,
            'vehicle_label' => $vlabel,
            'service_type' => $tipoServicio,
            'extras' => $extras !== '' ? $extras : null,
            'payment_method' => $formaPago,
            'custom_amount' => $amountEach,
            'notes' => $observaciones !== '' ? $observaciones : null,
            'staff_attended' => $personal !== '' ? $personal : null,
            'plate_display' => $plate,
        ];
        $dayCounters[$fecha]++;
    }

    return $built;
}

/**
 * @return array{rows: list<array<string, mixed>>, errors: list<string>, data_lines: int, skipped: int}
 */
function pasteParseCsvFile(string $path): array
{
    $fh = fopen($path, 'rb');
    if ($fh === false) {
        return ['rows' => [], 'errors' => ['No se pudo abrir el archivo CSV.'], 'data_lines' => 0, 'skipped' => 0];
    }

    $firstLine = fgets($fh);
    if ($firstLine === false) {
        fclose($fh);
        return ['rows' => [], 'errors' => ['El archivo CSV esta vacio.'], 'data_lines' => 0, 'skipped' => 0];
    }

    rewind($fh);
    $delimiter = pasteDetectDelimiter(pasteRemoveBom($firstLine));

    $header = fgetcsv($fh, 0, $delimiter, '"', '\\');
    if ($header === false || count($header) < 3) {
        fclose($fh);
        return ['rows' => [], 'errors' => ['Encabezado CSV invalido o muy corto.'], 'data_lines' => 0, 'skipped' => 0];
    }

    $colMap = pasteBuildColumnMap($header);
    if ($colMap['fecha'] === null || $colMap['nombre'] === null) {
        fclose($fh);
        return [
            'rows' => [],
            'errors' => ['Faltan columnas obligatorias: Fecha y Nombre Completo del Cliente. Descarga la plantilla CSV.'],
            'data_lines' => 0,
            'skipped' => 0,
        ];
    }

    $rows = [];
    $errors = [];
    $dayCounters = [];
    $lineNum = 1;
    $skipped = 0;

    while (($cols = fgetcsv($fh, 0, $delimiter, '"', '\\')) !== false) {
        $lineNum++;
        if ($cols === [null] || (count($cols) === 1 && trim((string) ($cols[0] ?? '')) === '')) {
            continue;
        }

        $built = pasteBuildRowsFromColumns($cols, $colMap, $lineNum, $dayCounters);
        if ($built === []) {
            $skipped++;
            if (count($errors) < 15) {
                $errors[] = 'Linea ' . $lineNum . ': fecha o nombre invalido (revisa formato dia/mes/anio).';
            }
            continue;
        }
        array_push($rows, ...$built);
    }

    fclose($fh);

    if ($skipped > 0 && count($errors) === 15) {
        $errors[] = '... y ' . ($skipped - 15) . ' linea(s) mas omitidas.';
    }

    return [
        'rows' => $rows,
        'errors' => $errors,
        'data_lines' => max(0, $lineNum - 1),
        'skipped' => $skipped,
    ];
}

/** @deprecated Usar pasteParseCsvFile */
function pasteParseTsv(string $text): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'paste_');
    if ($tmp === false) {
        return [];
    }
    file_put_contents($tmp, pasteRemoveBom($text));
    $result = pasteParseCsvFile($tmp);
    @unlink($tmp);
    return $result['rows'];
}

function pasteCountTabLines(string $text): int
{
    return 0;
}

function pasteBuildInsertSql(array $rows): string
{
    if ($rows === []) {
        return '';
    }
    $values = [];
    foreach ($rows as $r) {
        $values[] = sprintf(
            "(%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
            pasteSqlQuote($r['import_key']),
            pasteSqlQuote($r['client_key']),
            pasteSqlQuote($r['svc_date']),
            pasteSqlQuote($r['slot_time']),
            pasteSqlQuote($r['full_name']),
            pasteSqlQuote($r['phone']),
            pasteSqlQuote($r['vehicle_tier']),
            pasteSqlQuote($r['vehicle_label']),
            pasteSqlQuote($r['service_type']),
            pasteSqlQuote($r['extras']),
            pasteSqlQuote($r['payment_method']),
            number_format((float) $r['custom_amount'], 2, '.', ''),
            pasteSqlQuote($r['notes']),
            pasteSqlQuote($r['staff_attended']),
            pasteSqlQuote($r['plate_display']),
            'NULL'
        );
    }

    return "INSERT INTO import_paste_staging (\n"
        . "    import_key, client_key, svc_date, slot_time, full_name, phone,\n"
        . "    vehicle_tier, vehicle_label, service_type, extras, payment_method,\n"
        . "    custom_amount, notes, staff_attended, plate_display, plate2_display\n"
        . ") VALUES\n"
        . implode(",\n", $values) . ";\n";
}

function pasteBuildFullSql(array $rows): string
{
    if ($rows === []) {
        return '';
    }
    $insert = pasteBuildInsertSql($rows);
    if ($insert === '') {
        return '';
    }

    return pasteSqlHeader()
        . "\n"
        . $insert
        . "\n"
        . pasteSqlProcessing();
}

function pasteRunMultiSql(mysqli $conn, string $sql): void
{
    if (!$conn->multi_query($sql)) {
        throw new mysqli_sql_exception($conn->error, $conn->errno);
    }
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
        if ($conn->errno) {
            throw new mysqli_sql_exception($conn->error, $conn->errno);
        }
    } while ($conn->more_results() && $conn->next_result());
}

function pasteExecuteImport(mysqli $conn, array $rows): array
{
    $sql = pasteBuildFullSql($rows);
    if ($sql === '') {
        return ['ok' => false, 'message' => 'No se pudo construir el SQL (sin filas parseadas).', 'sql' => ''];
    }

    $conn->begin_transaction();
    try {
        pasteRunMultiSql($conn, $sql);
        $conn->commit();
        return ['ok' => true, 'message' => 'Importacion ejecutada: ' . count($rows) . ' fila(s).', 'sql' => $sql];
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        while ($conn->more_results()) {
            $conn->next_result();
        }
        return ['ok' => false, 'message' => 'Error SQL: ' . $e->getMessage(), 'sql' => $sql];
    }
}
