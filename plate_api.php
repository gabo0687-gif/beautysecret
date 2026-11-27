<?php
declare(strict_types=1);

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'search') {
    $plate = trim($_GET['plate'] ?? '');
    if (normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Ingresa un numero de placa.']);
        exit;
    }
    $history = buildPlateHistory($conn, $plate);
    if ($history === null) {
        echo json_encode([
            'ok' => true,
            'found' => false,
            'plate_query' => formatPlateDisplay($plate),
        ]);
        exit;
    }
    echo json_encode(['ok' => true, 'found' => true] + $history);
    exit;
}

if ($action === 'due_notes') {
    echo json_encode([
        'ok' => true,
        'today' => date('Y-m-d'),
        'notes' => plateNotesDue($conn),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metodo no permitido']);
    exit;
}

if ($action === 'add_note') {
    $plate = trim($_POST['plate'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $remindOn = trim($_POST['remind_on'] ?? '');
    if (normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Placa requerida.']);
        exit;
    }
    $plateId = findOrCreatePlate($conn, $plate, null, null);
    if ($plateId === null) {
        echo json_encode(['ok' => false, 'error' => 'No se pudo registrar la placa.']);
        exit;
    }
    $serviceIds = $_POST['service_ids'] ?? [];
    if (!is_array($serviceIds)) {
        $serviceIds = array_filter(explode(',', (string) $serviceIds));
    }
    $result = plateNoteAdd(
        $conn,
        $plateId,
        $note,
        $remindOn,
        isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null,
        $serviceIds
    );
    if (!$result['ok']) {
        echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'No se pudo guardar la nota.']);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'message' => 'Nota guardada.',
        'history' => buildPlateHistory($conn, $plate),
        'due_notes' => plateNotesDue($conn),
    ]);
    exit;
}

if ($action === 'set_birth_date' || $action === 'redeem_birthday') {
    $plate = trim($_POST['plate'] ?? '');
    if (normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Placa requerida.']);
        exit;
    }
    $plateRow = findPlateByNormalized($conn, $plate);
    if (!$plateRow) {
        echo json_encode(['ok' => false, 'error' => 'La placa no esta registrada.']);
        exit;
    }
    $plateId = (int) $plateRow['id'];
    $history = buildPlateHistory($conn, $plate);
    $washCount = (int) ($history['loyalty']['wash_count'] ?? 0);

    if ($action === 'set_birth_date') {
        $result = loyaltySetBirthDate(
            $conn,
            $plateId,
            trim($_POST['birth_date'] ?? ''),
            isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null
        );
        $message = !empty($result['updated']) ? 'Cumpleanos actualizado.' : 'Cumpleanos registrado.';
    } else {
        $result = loyaltyRedeemBirthday($conn, $plateId, $washCount);
        $message = 'Lavada de cumpleanos marcada como usada.';
    }

    if (!$result['ok']) {
        echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'No se pudo actualizar la lealtad.']);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'message' => $message,
        'history' => buildPlateHistory($conn, $plate),
    ]);
    exit;
}

if ($action === 'deactivate_note' || $action === 'reactivate_note') {
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $plate = trim($_POST['plate'] ?? '');
    $result = $action === 'deactivate_note'
        ? plateNoteDeactivate($conn, $noteId)
        : plateNoteReactivate($conn, $noteId);
    if (!$result['ok']) {
        echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'No se pudo actualizar la nota.']);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'message' => $action === 'deactivate_note' ? 'Nota desactivada.' : 'Nota reactivada.',
        'history' => normalizePlate($plate) !== '' ? buildPlateHistory($conn, $plate) : null,
        'due_notes' => plateNotesDue($conn),
    ]);
    exit;
}

if ($action === 'add_interaction') {
    $plate = trim($_POST['plate'] ?? '');
    $kind = trim($_POST['kind'] ?? 'acercamiento');
    $notes = trim($_POST['notes'] ?? '');
    $allowedKinds = ['acercamiento', 'contacto', 'nota', 'redes_sociales'];
    if (!in_array($kind, $allowedKinds, true)) {
        $kind = 'acercamiento';
    }
    if (normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Placa requerida.']);
        exit;
    }
    $plateId = findOrCreatePlate($conn, $plate, null, null);
    if ($plateId === null) {
        echo json_encode(['ok' => false, 'error' => 'No se pudo registrar la placa.']);
        exit;
    }
    $interactionAt = date('Y-m-d H:i:s');
    $stmt = $conn->prepare('
        INSERT INTO plate_interactions (plate_id, kind, notes, interaction_at)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->bind_param('isss', $plateId, $kind, $notes, $interactionAt);
    $stmt->execute();
    $history = buildPlateHistory($conn, $plate);
    echo json_encode(['ok' => true, 'message' => 'Interaccion registrada.', 'history' => $history]);
    exit;
}

if ($action === 'register_client') {
    $plate = trim($_POST['plate'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $vehicleLabel = trim($_POST['vehicle_label'] ?? '');

    if (normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Placa requerida.']);
        exit;
    }

    $clientId = null;
    if ($fullName !== '' && ($email !== '' || $phone !== '')) {
        $clientId = findOrCreateClient($conn, $fullName, $email, $phone);
    }

    $plateId = findOrCreatePlate($conn, $plate, $clientId, $vehicleLabel !== '' ? $vehicleLabel : null);
    if ($plateId === null) {
        echo json_encode(['ok' => false, 'error' => 'No se pudo guardar la placa.']);
        exit;
    }

    $history = buildPlateHistory($conn, $plate);
    echo json_encode(['ok' => true, 'message' => 'Datos guardados.', 'history' => $history]);
    exit;
}

if ($action === 'ensure_plate') {
    $plate = trim($_POST['plate'] ?? '');
    if (normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Placa invalida.']);
        exit;
    }
    $plateId = findOrCreatePlate($conn, $plate, null, null);
    if ($plateId === null) {
        echo json_encode(['ok' => false, 'error' => 'Error al crear placa.']);
        exit;
    }
    $history = buildPlateHistory($conn, $plate);
    echo json_encode(['ok' => true, 'history' => $history]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Accion no valida']);
