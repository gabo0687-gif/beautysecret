<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'catalog') {
    $tierInput = trim((string) ($_GET['tier'] ?? 'suv_5'));
    $plateRaw = trim((string) ($_GET['plate'] ?? ''));
    $plateId = null;
    if ($plateRaw !== '') {
        $plateRow = findPlateByNormalized($conn, $plateRaw);
        if ($plateRow) {
            $plateId = (int) $plateRow['id'];
        }
    }
    echo json_encode(['ok' => true] + boletaCatalogPayload($conn, $tierInput, $plateId));
    exit;
}

if ($action === 'list' || $action === 'search') {
    if (!canBoletaApi($action)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Sin permiso.']);
        exit;
    }
    $plate = trim($_GET['plate'] ?? $_POST['plate'] ?? '');
    if (!canManageBoletas() && normalizePlate($plate) === '') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Indica una placa para listar boletas.']);
        exit;
    }
    $limit = min(200, max(1, (int) ($_GET['limit'] ?? 100)));
    $rows = boletaList($conn, $plate !== '' ? $plate : null, $limit);
    foreach ($rows as &$r) {
        $r['status_label'] = boletaStatusLabel((string) $r['status']);
        $r['services'] = json_decode((string) ($r['services_json'] ?? '[]'), true) ?: [];
        $tid = (int) ($r['id'] ?? 0);
        $r['share_url'] = boletaPublicShareUrl($tid);
        $r['whatsapp_href'] = boletaWhatsappShareHref(
            (string) ($r['client_phone'] ?? ''),
            'Hola ' . trim((string) ($r['client_full_name'] ?? '')) . ', su boleta de ingreso en Autolavado Cronos Plaza: ' . $r['share_url']
        );
    }
    unset($r);
    echo json_encode(['ok' => true, 'boletas' => $rows]);
    exit;
}

if ($action === 'get') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['ok' => false, 'error' => 'ID invalido.']);
        exit;
    }
    $row = boletaGet($conn, $id);
    if (!$row) {
        echo json_encode(['ok' => false, 'error' => 'Boleta no encontrada.']);
        exit;
    }
    if (!canBoletaApi('get')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Sin permiso.']);
        exit;
    }
    $row['status_label'] = boletaStatusLabel((string) $row['status']);
    echo json_encode(['ok' => true, 'boleta' => $row]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metodo no permitido']);
    exit;
}

if (!canBoletaApi($action)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Accion no permitida.']);
    exit;
}

$userId = (int) ($_SESSION['user']['id'] ?? 0);

if ($action === 'create') {
    $data = $_POST;
    $data['photo_file'] = $_FILES['photo'] ?? null;
    $result = boletaCreate($conn, $data, $userId);
    if (!$result['ok']) {
        echo json_encode($result);
        exit;
    }
    $ticket = boletaGet($conn, (int) $result['ticket_id']);
    $linked = !empty($result['appointment_linked']);
    echo json_encode([
        'ok' => true,
        'message' => $linked
            ? 'Boleta ' . $result['ticket_number'] . ' creada y vinculada a la reservacion existente.'
            : 'Boleta ' . $result['ticket_number'] . ' creada con nueva reservacion.',
        'ticket_id' => $result['ticket_id'],
        'ticket_number' => $result['ticket_number'],
        'appointment_id' => $result['appointment_id'],
        'appointment_linked' => $linked,
        'boleta' => $ticket,
        'history' => buildPlateHistory($conn, (string) ($_POST['plate'] ?? '')),
    ]);
    exit;
}

if ($action === 'checkout') {
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $data = $_POST;
    $data['checkout_photo'] = $_FILES['checkout_photo'] ?? null;
    $result = boletaCheckout($conn, $ticketId, $data, $userId);
    if (!$result['ok']) {
        echo json_encode($result);
        exit;
    }
    $ticket = boletaGet($conn, $ticketId);
    $plate = $ticket['plate_display'] ?? '';
    echo json_encode([
        'ok' => true,
        'message' => 'Vehiculo entregado.',
        'boleta' => $ticket,
        'history' => $plate !== '' ? buildPlateHistory($conn, $plate) : null,
    ]);
    exit;
}

if ($action === 'status') {
    if (!canManageBoletas()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Solo staff puede cambiar el estado.']);
        exit;
    }
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    $status = trim((string) ($_POST['status'] ?? ''));
    $allowed = ['ingreso', 'en_proceso', 'listo', 'entregado', 'cancelado'];
    if ($ticketId <= 0 || !in_array($status, $allowed, true)) {
        echo json_encode(['ok' => false, 'error' => 'Datos invalidos.']);
        exit;
    }
    $stmt = $conn->prepare('UPDATE vehicle_intake_tickets SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $ticketId);
    $stmt->execute();
    echo json_encode(['ok' => true, 'message' => 'Estado actualizado.']);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Accion no valida']);
