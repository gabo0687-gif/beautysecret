<?php
declare(strict_types=1);

function ensureStaffAttendanceSchema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NULL,
            role_title VARCHAR(80) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_employees_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS employee_shifts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            work_date DATE NOT NULL,
            clock_in TIME NOT NULL,
            clock_out TIME NULL,
            notes VARCHAR(255) NULL,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_shift_date (work_date),
            KEY idx_shift_employee_date (employee_id, work_date),
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function staffFormatMinutes(?int $minutes): string
{
    if ($minutes === null || $minutes < 0) {
        return '—';
    }
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;
    if ($hours > 0 && $mins > 0) {
        return $hours . 'h ' . $mins . 'm';
    }
    if ($hours > 0) {
        return $hours . 'h';
    }
    return $mins . 'm';
}

function staffShiftMinutes(?string $clockIn, ?string $clockOut): ?int
{
    $clockIn = trim((string) $clockIn);
    $clockOut = trim((string) $clockOut);
    if ($clockIn === '' || $clockOut === '') {
        return null;
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $clockIn) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $clockOut)) {
        return null;
    }
    $in = strtotime('1970-01-01 ' . (strlen($clockIn) === 5 ? $clockIn . ':00' : $clockIn));
    $out = strtotime('1970-01-01 ' . (strlen($clockOut) === 5 ? $clockOut . ':00' : $clockOut));
    if ($in === false || $out === false || $out <= $in) {
        return null;
    }
    return (int) round(($out - $in) / 60);
}

function staffNormalizeTime(string $time): ?string
{
    $time = trim($time);
    if ($time === '') {
        return null;
    }
    if (preg_match('/^\d{2}:\d{2}$/', $time)) {
        return $time . ':00';
    }
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
        return $time;
    }
    return null;
}

/** @return array<int, array<string, mixed>> */
function staffEmployeesList(mysqli $conn, bool $activeOnly = false): array
{
    $sql = 'SELECT id, full_name, phone, role_title, is_active, notes, created_at FROM employees';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY is_active DESC, full_name ASC';
    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

/** @return array{ok: bool, error?: string, employee_id?: int} */
function staffEmployeeSave(mysqli $conn, array $data, int $employeeId = 0): array
{
    $fullName = trim((string) ($data['full_name'] ?? ''));
    if ($fullName === '') {
        return ['ok' => false, 'error' => 'El nombre del empleado es obligatorio.'];
    }
    $phone = trim((string) ($data['phone'] ?? ''));
    $roleTitle = trim((string) ($data['role_title'] ?? ''));
    $notes = trim((string) ($data['notes'] ?? ''));
    $isActive = !empty($data['is_active']) ? 1 : 0;

    if ($employeeId > 0) {
        $stmt = $conn->prepare('
            UPDATE employees
            SET full_name = ?, phone = ?, role_title = ?, is_active = ?, notes = ?
            WHERE id = ?
        ');
        $stmt->bind_param('sssisi', $fullName, $phone, $roleTitle, $isActive, $notes, $employeeId);
        $stmt->execute();
        return ['ok' => true, 'employee_id' => $employeeId];
    }

    $stmt = $conn->prepare('
        INSERT INTO employees (full_name, phone, role_title, is_active, notes)
        VALUES (?, ?, ?, ?, ?)
    ');
    $isActiveNew = 1;
    $stmt->bind_param('sssis', $fullName, $phone, $roleTitle, $isActiveNew, $notes);
    $stmt->execute();
    return ['ok' => true, 'employee_id' => (int) $conn->insert_id];
}

/** @return array{ok: bool, error?: string, shift_id?: int} */
function staffShiftSave(mysqli $conn, array $data, int $userId, int $shiftId = 0): array
{
    $employeeId = (int) ($data['employee_id'] ?? 0);
    $workDate = trim((string) ($data['work_date'] ?? ''));
    $clockIn = staffNormalizeTime((string) ($data['clock_in'] ?? ''));
    $clockOut = staffNormalizeTime((string) ($data['clock_out'] ?? ''));
    $notes = trim((string) ($data['notes'] ?? ''));

    if ($employeeId <= 0) {
        return ['ok' => false, 'error' => 'Selecciona un empleado.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
        return ['ok' => false, 'error' => 'Fecha de trabajo invalida.'];
    }
    if ($clockIn === null) {
        return ['ok' => false, 'error' => 'Indica la hora de entrada.'];
    }
    if ($clockOut !== null && staffShiftMinutes(substr($clockIn, 0, 5), substr($clockOut, 0, 5)) === null) {
        return ['ok' => false, 'error' => 'La hora de salida debe ser posterior a la entrada.'];
    }

    $empCheck = $conn->prepare('SELECT id FROM employees WHERE id = ? AND is_active = 1 LIMIT 1');
    $empCheck->bind_param('i', $employeeId);
    $empCheck->execute();
    if (!$empCheck->get_result()->fetch_assoc()) {
        return ['ok' => false, 'error' => 'Empleado no encontrado o inactivo.'];
    }

    if ($shiftId > 0) {
        $stmt = $conn->prepare('
            UPDATE employee_shifts
            SET employee_id = ?, work_date = ?, clock_in = ?, clock_out = ?, notes = ?
            WHERE id = ?
        ');
        $stmt->bind_param('issssi', $employeeId, $workDate, $clockIn, $clockOut, $notes, $shiftId);
        $stmt->execute();
        return ['ok' => true, 'shift_id' => $shiftId];
    }

    $stmt = $conn->prepare('
        INSERT INTO employee_shifts (employee_id, work_date, clock_in, clock_out, notes, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->bind_param('issssi', $employeeId, $workDate, $clockIn, $clockOut, $notes, $userId);
    $stmt->execute();
    return ['ok' => true, 'shift_id' => (int) $conn->insert_id];
}

/** @return array<int, array<string, mixed>> */
function staffShiftsByDate(mysqli $conn, string $workDate): array
{
    $stmt = $conn->prepare('
        SELECT s.id, s.employee_id, s.work_date, s.clock_in, s.clock_out, s.notes,
               e.full_name AS employee_name, e.role_title
        FROM employee_shifts s
        INNER JOIN employees e ON e.id = s.employee_id
        WHERE s.work_date = ?
        ORDER BY e.full_name ASC, s.clock_in ASC
    ');
    $stmt->bind_param('s', $workDate);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rows as &$row) {
        $row['minutes'] = staffShiftMinutes(
            substr((string) $row['clock_in'], 0, 5),
            $row['clock_out'] ? substr((string) $row['clock_out'], 0, 5) : null
        );
        $row['hours_label'] = staffFormatMinutes($row['minutes']);
    }
    unset($row);
    return $rows;
}

/** @return array{rows: array<int, array<string, mixed>>, summary: array<int, array<string, mixed>>} */
function staffHoursReport(mysqli $conn, string $from, string $to): array
{
    $stmt = $conn->prepare('
        SELECT s.id, s.work_date, s.clock_in, s.clock_out, s.notes,
               e.id AS employee_id, e.full_name AS employee_name, e.role_title
        FROM employee_shifts s
        INNER JOIN employees e ON e.id = s.employee_id
        WHERE s.work_date BETWEEN ? AND ?
        ORDER BY s.work_date DESC, e.full_name ASC, s.clock_in ASC
    ');
    $stmt->bind_param('ss', $from, $to);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $summary = [];
    foreach ($rows as &$row) {
        $row['minutes'] = staffShiftMinutes(
            substr((string) $row['clock_in'], 0, 5),
            $row['clock_out'] ? substr((string) $row['clock_out'], 0, 5) : null
        );
        $row['hours_label'] = staffFormatMinutes($row['minutes']);
        $eid = (int) $row['employee_id'];
        if (!isset($summary[$eid])) {
            $summary[$eid] = [
                'employee_id' => $eid,
                'employee_name' => (string) $row['employee_name'],
                'role_title' => (string) ($row['role_title'] ?? ''),
                'shift_count' => 0,
                'total_minutes' => 0,
            ];
        }
        $summary[$eid]['shift_count']++;
        if ($row['minutes'] !== null) {
            $summary[$eid]['total_minutes'] += (int) $row['minutes'];
        }
    }
    unset($row);

    usort($summary, static fn(array $a, array $b): int => strcmp($a['employee_name'], $b['employee_name']));
    foreach ($summary as &$item) {
        $item['hours_label'] = staffFormatMinutes((int) $item['total_minutes']);
    }
    unset($item);

    return ['rows' => $rows, 'summary' => array_values($summary)];
}
