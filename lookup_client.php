<?php
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$name = trim($_GET['name'] ?? '');
$email = trim(mb_strtolower($_GET['email'] ?? ''));
$phone = trim($_GET['phone'] ?? '');

if ($name === '' && $email === '' && $phone === '') {
    echo json_encode(['found' => false]);
    exit;
}

$found = null;

if ($email !== '') {
    $stmt = $conn->prepare("
        SELECT u.id, u.full_name, u.email, u.phone
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.email = ? AND r.name = 'cliente' AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
}

if (!$found && $phone !== '') {
    $list = $conn->query("
        SELECT u.id, u.full_name, u.email, u.phone
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE r.name = 'cliente' AND u.is_active = 1
    ");
    if ($list) {
        while ($row = $list->fetch_assoc()) {
            if (phonesMatch($phone, (string) ($row['phone'] ?? ''))) {
                $found = $row;
                break;
            }
        }
    }
}

if (!$found && $name !== '') {
    $stmt = $conn->prepare("
        SELECT u.id, u.full_name, u.email, u.phone
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE LOWER(u.full_name) = LOWER(?) AND r.name = 'cliente' AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
}

if ($found) {
    echo json_encode([
        'found' => true,
        'id' => (int) $found['id'],
        'full_name' => $found['full_name'],
        'email' => $found['email'],
        'phone' => $found['phone'] ?? '',
    ]);
    exit;
}

echo json_encode(['found' => false]);
