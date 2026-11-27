<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$staffId = (int) ($_GET['staff_id'] ?? 0);
$serviceId = (int) ($_GET['service_id'] ?? 0);
$date = $_GET['date'] ?? '';
$excludeAppointmentId = (int) ($_GET['exclude_appointment_id'] ?? 0);
$allStaff = (int) ($_GET['all_staff'] ?? 0) === 1;

$serviceIds = [];
if (!empty($_GET['service_ids'])) {
    $raw = is_array($_GET['service_ids']) ? $_GET['service_ids'] : explode(',', (string) $_GET['service_ids']);
    foreach ($raw as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $serviceIds[] = $id;
        }
    }
}
if ($serviceIds === [] && $serviceId > 0) {
    $serviceIds = [$serviceId];
}

$durationOverride = (int) ($_GET['duration_minutes'] ?? 0);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parametros invalidos']);
    exit;
}

if ($serviceIds === [] && $durationOverride <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Parametros invalidos']);
    exit;
}

if (!$allStaff && $staffId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Parametros invalidos']);
    exit;
}

$booking = $serviceIds !== [] ? computeBookingFromServiceIds($conn, $serviceIds) : null;

if ($durationOverride > 0) {
    $duration = $durationOverride;
} elseif ($booking !== null) {
    $duration = $booking['duration'];
} else {
    echo json_encode(['slots' => [], 'message' => 'Servicio no disponible']);
    exit;
}
if ($duration <= 0) {
    echo json_encode(['slots' => [], 'message' => 'Duracion invalida']);
    exit;
}

$staffIds = [];
if ($allStaff) {
    $staffIds = getActiveStaffIdsOrdered($conn);
    if ($staffIds === []) {
        echo json_encode(['slots' => [], 'message' => 'No hay personal disponible']);
        exit;
    }
} else {
    $staffStmt = $conn->prepare("
        SELECT u.id
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.id = ? AND r.name = 'staff' AND u.is_active = 1
        LIMIT 1
    ");
    $staffStmt->bind_param('i', $staffId);
    $staffStmt->execute();
    $staffUser = $staffStmt->get_result()->fetch_assoc();
    if (!$staffUser) {
        echo json_encode(['slots' => [], 'message' => 'Especialista no disponible']);
        exit;
    }
    $staffIds = [$staffId];
}

$capacity = bookingParallelCapacity();
$workStart = new DateTime($date . ' 09:00:00');
$workEnd = new DateTime($date . ' 19:00:00');
$now = new DateTime();

$slots = [];
$cursor = clone $workStart;
while ($cursor < $workEnd) {
    $slotStart = clone $cursor;
    $slotEnd = clone $slotStart;
    $slotEnd->modify('+' . $duration . ' minutes');

    if ($slotEnd > $workEnd) {
        break;
    }

    if ($slotStart <= $now) {
        $cursor->modify('+30 minutes');
        continue;
    }

    $slotStartStr = $slotStart->format('Y-m-d H:i:s');
    $slotEndStr = $slotEnd->format('Y-m-d H:i:s');

    if ($allStaff) {
        if (!isBookingSlotAvailable($conn, $slotStartStr, $slotEndStr, $excludeAppointmentId)) {
            $cursor->modify('+30 minutes');
            continue;
        }
        $booked = bookingSlotUsageCount($conn, $slotStartStr, $slotEndStr, $excludeAppointmentId);
        $slots[] = [
            'time' => $slotStart->format('H:i'),
            'slots_remaining' => max(0, $capacity - $booked),
        ];
    } else {
        $isBusy = hasAppointmentOverlap($conn, $staffId, $slotStartStr, $slotEndStr, $excludeAppointmentId)
            || hasStaffBlockConflict($conn, $staffId, $slotStartStr, $slotEndStr);
        if (!$isBusy) {
            $slots[] = [
                'time' => $slotStart->format('H:i'),
                'slots_remaining' => 1,
            ];
        }
    }

    $cursor->modify('+30 minutes');
}

echo json_encode([
    'slots' => array_column($slots, 'time'),
    'slots_detail' => $slots,
    'duration_minutes' => $duration,
    'staff_count' => count($staffIds),
    'parallel_capacity' => $capacity,
]);
