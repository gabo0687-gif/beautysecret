<?php
declare(strict_types=1);

require_once 'config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$userId = (int) ($_SESSION['user']['id'] ?? 0);

if ($action === 'list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $clientId = (int) ($_GET['client_id'] ?? 0);
    if ($clientId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Cliente invalido']);
        exit;
    }
    echo json_encode(['ok' => true, 'plates' => getPlatesForClient($conn, $clientId)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metodo no permitido']);
    exit;
}

if ($action === 'add') {
    $clientId = (int) ($_POST['client_id'] ?? 0);
    $plate = trim($_POST['plate'] ?? '');
    $vehicleLabel = trim($_POST['vehicle_label'] ?? '');
    if ($clientId <= 0 || normalizePlate($plate) === '') {
        echo json_encode(['ok' => false, 'error' => 'Cliente y placa son obligatorios.']);
        exit;
    }
    $existing = findPlateByNormalized($conn, $plate);
    if ($existing && (int) ($existing['client_id'] ?? 0) > 0 && (int) $existing['client_id'] !== $clientId) {
        echo json_encode(['ok' => false, 'error' => 'Esa placa ya pertenece a otro cliente.']);
        exit;
    }
    $plateId = findOrCreatePlate($conn, $plate, $clientId, $vehicleLabel !== '' ? $vehicleLabel : null);
    if ($plateId === null) {
        echo json_encode(['ok' => false, 'error' => 'No se pudo agregar la placa.']);
        exit;
    }
    echo json_encode(['ok' => true, 'plates' => getPlatesForClient($conn, $clientId)]);
    exit;
}

if ($action === 'remove') {
    $plateId = (int) ($_POST['plate_id'] ?? 0);
    $clientId = (int) ($_POST['client_id'] ?? 0);
    if ($plateId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Placa invalida.']);
        exit;
    }
    $stmt = $conn->prepare('UPDATE client_plates SET is_active = 0 WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $plateId);
    $stmt->execute();
    echo json_encode([
        'ok' => true,
        'plates' => $clientId > 0 ? getPlatesForClient($conn, $clientId) : [],
    ]);
    exit;
}

if ($action === 'add_interaction') {
    $plate = trim($_POST['plate'] ?? '');
    $plateId = (int) ($_POST['plate_id'] ?? 0);
    $kind = trim($_POST['kind'] ?? 'acercamiento');
    $notes = trim($_POST['notes'] ?? '');
    $allowedKinds = ['acercamiento', 'contacto', 'nota', 'redes_sociales'];
    if (!in_array($kind, $allowedKinds, true)) {
        $kind = 'acercamiento';
    }
    if ($plateId <= 0 && normalizePlate($plate) !== '') {
        $plateId = findOrCreatePlate($conn, $plate, null, null) ?? 0;
    }
    if ($plateId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Placa requerida.']);
        exit;
    }
    $interactionAt = date('Y-m-d H:i:s');
    $stmt = $conn->prepare('
        INSERT INTO plate_interactions (plate_id, kind, notes, interaction_at, created_by)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->bind_param('isssi', $plateId, $kind, $notes, $interactionAt, $userId);
    $stmt->execute();
    echo json_encode(['ok' => true, 'message' => 'Interaccion registrada.']);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Accion no valida']);
