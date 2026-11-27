<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireLogin();

if (!canManageBoletas()) {
    flash('error', 'No tienes permiso para ver boletas.');
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    $redirectPlaca = trim((string) ($_POST['placa'] ?? ''));
    $redirectStatus = trim((string) ($_POST['status'] ?? ''));
    $qs = [];
    if ($redirectPlaca !== '') {
        $qs['placa'] = $redirectPlaca;
    }
    if ($redirectStatus !== '') {
        $qs['status'] = $redirectStatus;
    }
    $redirect = 'boletas.php' . ($qs === [] ? '' : '?' . http_build_query($qs));

    if ($action === 'delete_boleta') {
        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $result = boletaDelete($conn, $ticketId);
        if ($result['ok']) {
            $msg = 'Boleta ' . ($result['ticket_number'] ?? '') . ' eliminada.';
            if (!empty($result['appointment_deleted'])) {
                $msg .= ' Tambien se elimino la cita vinculada.';
            }
            flash('success', trim($msg));
        } else {
            flash('error', $result['error'] ?? 'No se pudo eliminar la boleta.');
        }
        header('Location: ' . $redirect);
        exit;
    }

    flash('error', 'Accion no valida.');
    header('Location: ' . $redirect);
    exit;
}

$plateFilter = trim($_GET['placa'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$limit = 150;

$sql = '
    SELECT t.*, p.plate_display, a.status AS appt_status
    FROM vehicle_intake_tickets t
    INNER JOIN client_plates p ON p.id = t.plate_id
    LEFT JOIN appointments a ON a.id = t.appointment_id
    WHERE 1=1
';
$params = [];
$types = '';

if ($plateFilter !== '' && normalizePlate($plateFilter) !== '') {
    $sql .= ' AND p.plate_normalized = ?';
    $params[] = normalizePlate($plateFilter);
    $types .= 's';
}
if ($statusFilter !== '' && in_array($statusFilter, ['ingreso', 'en_proceso', 'listo', 'entregado', 'cancelado'], true)) {
    $sql .= ' AND t.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}
$sql .= ' ORDER BY t.intake_datetime DESC LIMIT ' . (int) $limit;

$stmt = $conn->prepare($sql);
if ($params !== []) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require 'includes/header.php';
?>
<section class="card">
    <div class="boleta-admin-head">
        <div>
            <h2>Boletas de ingreso</h2>
            <p class="muted">Listado de boletas y reservaciones creadas desde historial.</p>
        </div>
        <a href="historial.php" class="btn-accent">Nueva desde historial</a>
    </div>

    <form method="get" class="boleta-filters grid grid-2">
        <div class="form-group">
            <label>Placa</label>
            <input type="text" name="placa" value="<?= e($plateFilter) ?>" placeholder="Buscar placa">
        </div>
        <div class="form-group">
            <label>Estado</label>
            <select name="status">
                <option value="">Todos</option>
                <?php foreach (['ingreso', 'en_proceso', 'listo', 'entregado', 'cancelado'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(boletaStatusLabel($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group-full">
            <button type="submit" class="btn-accent">Filtrar</button>
            <?php if ($plateFilter !== '' || $statusFilter !== ''): ?>
            <a href="boletas.php" class="btn-link" style="margin-left:12px">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <?php if ($rows === []): ?>
        <p class="muted">No hay boletas con esos filtros.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Boleta</th>
                    <th>Placa</th>
                    <th>Cliente</th>
                    <th>Ingreso</th>
                    <th>Precio</th>
                    <th>Pago</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Boleta"><strong><?= e($r['ticket_number']) ?></strong></td>
                    <td data-label="Placa"><?= e($r['plate_display']) ?></td>
                    <td data-label="Cliente"><?= e($r['client_full_name']) ?></td>
                    <td data-label="Ingreso"><?= e(date('d/m/Y H:i', strtotime((string) $r['intake_datetime']))) ?></td>
                    <td data-label="Precio">₡<?= number_format((float) $r['agreed_price'], 0, ',', '.') ?></td>
                    <td data-label="Pago"><?= e(strtoupper((string) $r['payment_method'])) ?></td>
                    <td data-label="Estado"><span class="boleta-status boleta-status-<?= e($r['status']) ?>"><?= e(boletaStatusLabel((string) $r['status'])) ?></span></td>
                    <td data-label="Acciones" class="boleta-admin-actions">
                        <a href="boleta_view.php?id=<?= (int) $r['id'] ?>" class="btn-link">Ver</a>
                        <a href="boleta_edit.php?id=<?= (int) $r['id'] ?>" class="btn-link">Editar</a>
                        <form method="post" class="boleta-delete-form">
                            <input type="hidden" name="action" value="delete_boleta">
                            <input type="hidden" name="ticket_id" value="<?= (int) $r['id'] ?>">
                            <input type="hidden" name="placa" value="<?= e($plateFilter) ?>">
                            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                            <button type="submit" class="boleta-delete-btn">Borrar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<script>
document.querySelectorAll('.boleta-delete-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!window.confirm('¿Borrar esta boleta? Tambien se eliminara la cita y el pago vinculado. Esta accion no se puede deshacer.')) {
            e.preventDefault();
        }
    });
});
</script>
<?php require 'includes/footer.php'; ?>
