<?php
declare(strict_types=1);

/**
 * Programa de lealtad por placa.
 *
 * Reglas:
 *  - Lavada 6: 50% de descuento (solo informativo, no se aplica automatico).
 *  - Lavada 11, 16, 21, 26... : gratis (cada 5 despues de la sexta).
 *  - Cumpleanos: una lavada gratis durante la semana del cumpleanos,
 *    con un minimo de 3 lavadas acumuladas.
 */

const LOYALTY_DISCOUNT_WASH = 6;
const LOYALTY_FIRST_FREE_WASH = 11;
const LOYALTY_FREE_STEP = 5;
const LOYALTY_BIRTHDAY_MIN_WASHES = 3;

/** El programa arranca en esta fecha: las lavadas anteriores no cuentan. */
const LOYALTY_PROGRAM_START = '2026-09-07';

function ensureLoyaltySchema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS plate_loyalty (
            plate_id INT NOT NULL PRIMARY KEY,
            birth_date DATE NULL,
            birthday_used_year SMALLINT NULL,
            birthday_used_at DATETIME NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (plate_id) REFERENCES client_plates(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

/**
 * Cuenta solo las lavadas hechas desde que arranco el programa.
 *
 * @param array<int, string> $washDates fechas (Y-m-d o datetime) de las lavadas
 */
function loyaltyCountProgramWashes(array $washDates): int
{
    $count = 0;
    foreach ($washDates as $date) {
        if (substr((string) $date, 0, 10) >= LOYALTY_PROGRAM_START) {
            $count++;
        }
    }
    return $count;
}

/**
 * Premio que corresponde a una lavada segun su numero.
 *
 * @return array{type: string, label: string, percent: int}
 */
function loyaltyRewardForWash(int $washNumber): array
{
    if ($washNumber === LOYALTY_DISCOUNT_WASH) {
        return ['type' => 'discount_50', 'label' => '50% de descuento', 'percent' => 50];
    }
    if ($washNumber >= LOYALTY_FIRST_FREE_WASH && ($washNumber - LOYALTY_FIRST_FREE_WASH) % LOYALTY_FREE_STEP === 0) {
        return ['type' => 'free', 'label' => 'Lavada gratis', 'percent' => 100];
    }
    return ['type' => 'none', 'label' => 'Sin premio', 'percent' => 0];
}

/**
 * Proxima lavada con premio a partir de las lavadas acumuladas.
 *
 * @return array{wash_number: int, type: string, label: string, percent: int, washes_left: int}
 */
function loyaltyNextReward(int $washCount): array
{
    $washCount = max(0, $washCount);
    $next = $washCount + 1;
    if ($next < LOYALTY_DISCOUNT_WASH) {
        $target = LOYALTY_DISCOUNT_WASH;
    } elseif ($next <= LOYALTY_FIRST_FREE_WASH) {
        $target = $next === LOYALTY_DISCOUNT_WASH ? LOYALTY_DISCOUNT_WASH : LOYALTY_FIRST_FREE_WASH;
    } else {
        $steps = (int) ceil(($next - LOYALTY_FIRST_FREE_WASH) / LOYALTY_FREE_STEP);
        $target = LOYALTY_FIRST_FREE_WASH + $steps * LOYALTY_FREE_STEP;
    }
    $reward = loyaltyRewardForWash($target);
    return $reward + [
        'wash_number' => $target,
        'washes_left' => max(0, $target - $washCount),
    ];
}

/** Cumpleanos trasladado a un anio concreto (29/02 se ajusta al ultimo dia de febrero). */
function loyaltyBirthdayInYear(string $birthDate, int $year): ?string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($birthDate), $m)) {
        return null;
    }
    $month = (int) $m[2];
    $day = (int) $m[3];
    if ($month < 1 || $month > 12 || $day < 1) {
        return null;
    }
    $lastDay = (int) date('t', (int) mktime(0, 0, 0, $month, 1, $year));
    $day = min($day, $lastDay);
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

/**
 * Semana (lunes a domingo) que contiene una fecha.
 *
 * @return array{start: string, end: string}
 */
function loyaltyWeekBounds(string $date): array
{
    $ts = strtotime($date);
    $dow = (int) date('N', $ts);
    return [
        'start' => date('Y-m-d', (int) strtotime('-' . ($dow - 1) . ' days', $ts)),
        'end' => date('Y-m-d', (int) strtotime('+' . (7 - $dow) . ' days', $ts)),
    ];
}

/** @return array<string, mixed>|null */
function loyaltyRow(mysqli $conn, int $plateId): ?array
{
    if ($plateId <= 0 || !dbTableExists($conn, 'plate_loyalty')) {
        return null;
    }
    $stmt = $conn->prepare('SELECT plate_id, birth_date, birthday_used_year, birthday_used_at FROM plate_loyalty WHERE plate_id = ? LIMIT 1');
    $stmt->bind_param('i', $plateId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Estado del beneficio de cumpleanos para la semana vigente o la proxima.
 *
 * @param array<string, mixed>|null $row
 * @return array<string, mixed>
 */
function loyaltyBirthdayStatus(?array $row, int $washCount, ?string $today = null): array
{
    $today = $today ?? date('Y-m-d');
    $birthDate = trim((string) ($row['birth_date'] ?? ''));
    if ($birthDate === '' || $birthDate === '0000-00-00') {
        return [
            'has_date' => false,
            'status' => 'sin_fecha',
            'state_label' => 'SIN FECHA',
            'headline' => 'Agrega el cumpleanos para habilitar la lavada gratis',
            'detail' => 'La semana del cumpleanos incluye 1 lavada gratis (solo 1 por anio) con '
                . LOYALTY_BIRTHDAY_MIN_WASHES . ' lavadas minimo.',
            'message' => 'Agrega la fecha de cumpleanos para habilitar la lavada de cumpleanos.',
            'min_washes' => LOYALTY_BIRTHDAY_MIN_WASHES,
            'can_redeem' => false,
        ];
    }

    $year = (int) substr($today, 0, 4);
    $birthday = loyaltyBirthdayInYear($birthDate, $year);
    $week = $birthday !== null ? loyaltyWeekBounds($birthday) : ['start' => '', 'end' => ''];
    if ($birthday !== null && $today > $week['end']) {
        $year++;
        $birthday = loyaltyBirthdayInYear($birthDate, $year);
        $week = $birthday !== null ? loyaltyWeekBounds($birthday) : $week;
    }

    $usedYear = $row['birthday_used_year'] !== null ? (int) $row['birthday_used_year'] : null;
    $inWeek = $birthday !== null && $today >= $week['start'] && $today <= $week['end'];
    $hasWashes = $washCount >= LOYALTY_BIRTHDAY_MIN_WASHES;
    $alreadyUsed = $usedYear === $year;

    $fmt = static fn(string $d): string => $d !== '' ? date('d/m/Y', (int) strtotime($d)) : '—';
    $weekLabel = 'Semana del cumpleanos: ' . $fmt($week['start']) . ' al ' . $fmt($week['end']);
    $onlyOne = 'Solo 1 lavada gratis en esa semana, 1 vez por anio.';

    if ($alreadyUsed) {
        $nextBirthday = loyaltyBirthdayInYear($birthDate, $year + 1);
        $nextWeek = $nextBirthday !== null ? loyaltyWeekBounds($nextBirthday) : ['start' => '', 'end' => ''];
        $status = 'usado';
        $stateLabel = 'YA USADA';
        $headline = 'Lavada de cumpleanos ya usada en ' . $year;
        $detail = 'Vuelve a estar disponible del ' . $fmt($nextWeek['start']) . ' al ' . $fmt($nextWeek['end'])
            . ' (' . ($year + 1) . ').';
        $message = 'Beneficio de cumpleanos ya usado en ' . $year . '.';
    } elseif (!$inWeek) {
        $daysUntil = (int) floor((strtotime($week['start']) - strtotime($today)) / 86400);
        $status = 'fuera_de_semana';
        $stateLabel = 'PROGRAMADA';
        $headline = '1 lavada GRATIS en la semana del cumpleanos';
        $detail = $weekLabel . ($daysUntil > 0 ? ' · faltan ' . $daysUntil . ' dias' : '') . '. ' . $onlyOne;
        $message = $weekLabel . '.';
    } elseif (!$hasWashes) {
        $missing = LOYALTY_BIRTHDAY_MIN_WASHES - $washCount;
        $status = 'faltan_lavadas';
        $stateLabel = 'FALTAN LAVADAS';
        $headline = 'Es la semana del cumpleanos, pero '
            . ($missing === 1 ? 'falta 1 lavada' : 'faltan ' . $missing . ' lavadas');
        $detail = 'Necesita ' . LOYALTY_BIRTHDAY_MIN_WASHES . ' lavadas del programa para la lavada gratis (tiene '
            . $washCount . '). ' . $weekLabel . '.';
        $message = 'Es la semana del cumpleanos, pero necesita ' . LOYALTY_BIRTHDAY_MIN_WASHES
            . ' lavadas minimo (tiene ' . $washCount . ').';
    } else {
        $status = 'disponible';
        $stateLabel = 'DISPONIBLE';
        $headline = 'Esta semana tiene 1 LAVADA GRATIS por cumpleanos';
        $detail = $weekLabel . '. ' . $onlyOne . ' Al marcarla como usada no vuelve hasta ' . ($year + 1) . '.';
        $message = 'Lavada de cumpleanos GRATIS disponible esta semana.';
    }

    return [
        'has_date' => true,
        'birth_date' => $birthDate,
        'birthday' => $birthday,
        'year' => $year,
        'week_start' => $week['start'],
        'week_end' => $week['end'],
        'in_week' => $inWeek,
        'used_year' => $usedYear,
        'used_at' => $row['birthday_used_at'] ?? null,
        'min_washes' => LOYALTY_BIRTHDAY_MIN_WASHES,
        'washes_missing' => max(0, LOYALTY_BIRTHDAY_MIN_WASHES - $washCount),
        'status' => $status,
        'state_label' => $stateLabel,
        'headline' => $headline,
        'detail' => $detail,
        'message' => $message,
        'can_redeem' => $status === 'disponible',
    ];
}

/**
 * Resumen de lealtad para mostrar en el historial.
 *
 * @return array<string, mixed>
 */
function loyaltyStatus(mysqli $conn, int $plateId, int $historicWashCount, array $washDates = []): array
{
    $historicWashCount = max(0, $historicWashCount);
    $washCount = loyaltyCountProgramWashes($washDates);
    $row = loyaltyRow($conn, $plateId);
    $nextWash = $washCount + 1;
    $nextWashReward = loyaltyRewardForWash($nextWash);
    $nextReward = loyaltyNextReward($washCount);
    $startLabel = date('d/m/Y', (int) strtotime(LOYALTY_PROGRAM_START));

    return [
        'wash_count' => $washCount,
        'historic_wash_count' => $historicWashCount,
        'previous_wash_count' => max(0, $historicWashCount - $washCount),
        'program_start' => LOYALTY_PROGRAM_START,
        'program_start_label' => $startLabel,
        'next_wash_number' => $nextWash,
        'next_wash_reward' => $nextWashReward,
        'next_reward' => $nextReward,
        'birthday' => loyaltyBirthdayStatus($row, $washCount),
        'rules' => [
            'El conteo del programa arranca el ' . $startLabel . '; las lavadas anteriores no cuentan.',
            'La lavada #' . LOYALTY_DISCOUNT_WASH . ' tiene 50% de descuento (se indica, no se aplica automatico).',
            'A partir de la #' . LOYALTY_FIRST_FREE_WASH . ', cada ' . LOYALTY_FREE_STEP . ' lavadas es gratis (11, 16, 21...).',
            'Cumpleanos: 1 lavada gratis en la semana del cumpleanos, 1 vez por anio, con '
                . LOYALTY_BIRTHDAY_MIN_WASHES . ' lavadas minimo.',
        ],
    ];
}

/**
 * Guarda o actualiza la fecha de cumpleanos de la placa.
 *
 * @return array{ok: bool, error?: string, updated?: bool}
 */
function loyaltySetBirthDate(mysqli $conn, int $plateId, string $birthDate, ?int $userId = null): array
{
    if ($plateId <= 0) {
        return ['ok' => false, 'error' => 'Placa invalida.'];
    }
    $date = trim($birthDate);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return ['ok' => false, 'error' => 'Selecciona una fecha de cumpleanos valida.'];
    }
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    if (!checkdate($m, $d, $y) || $date > date('Y-m-d') || $y < 1900) {
        return ['ok' => false, 'error' => 'La fecha de cumpleanos no es valida.'];
    }

    $existing = loyaltyRow($conn, $plateId);
    $previous = $existing ? trim((string) ($existing['birth_date'] ?? '')) : '';
    $hadDate = $previous !== '' && $previous !== '0000-00-00';
    if ($hadDate && $previous === $date) {
        return ['ok' => true, 'updated' => false];
    }

    if ($existing) {
        $stmt = $conn->prepare('UPDATE plate_loyalty SET birth_date = ? WHERE plate_id = ? LIMIT 1');
        $stmt->bind_param('si', $date, $plateId);
    } else {
        $stmt = $conn->prepare('INSERT INTO plate_loyalty (plate_id, birth_date, created_by) VALUES (?, ?, ?)');
        $stmt->bind_param('isi', $plateId, $date, $userId);
    }
    if (!$stmt->execute()) {
        return ['ok' => false, 'error' => 'No se pudo guardar el cumpleanos.'];
    }
    return ['ok' => true, 'updated' => $hadDate];
}

/**
 * Marca como usada la lavada de cumpleanos del anio vigente.
 *
 * @return array{ok: bool, error?: string}
 */
function loyaltyRedeemBirthday(mysqli $conn, int $plateId, int $washCount): array
{
    $row = loyaltyRow($conn, $plateId);
    $status = loyaltyBirthdayStatus($row, $washCount);
    if (!$status['can_redeem']) {
        return ['ok' => false, 'error' => $status['message'] ?? 'El beneficio de cumpleanos no esta disponible.'];
    }
    $year = (int) $status['year'];
    $stmt = $conn->prepare('
        UPDATE plate_loyalty
        SET birthday_used_year = ?, birthday_used_at = NOW()
        WHERE plate_id = ? AND (birthday_used_year IS NULL OR birthday_used_year <> ?)
        LIMIT 1
    ');
    $stmt->bind_param('iii', $year, $plateId, $year);
    if (!$stmt->execute() || $stmt->affected_rows === 0) {
        return ['ok' => false, 'error' => 'El beneficio ya estaba marcado como usado.'];
    }
    return ['ok' => true];
}
