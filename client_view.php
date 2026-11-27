<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/clients_lib.php';

requireLogin();
requireModuleAccess('clients');

$requestedId = (int) ($_GET['id'] ?? 0);
if ($requestedId <= 0) {
    flash('error', 'Cliente no valido.');
    header('Location: clients.php');
    exit;
}

$clientId = clientMergePhoneDuplicates($conn, $requestedId);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $clientId !== $requestedId) {
    flash('success', 'Cuentas duplicadas con el mismo celular unificadas.');
    header('Location: client_view.php?id=' . $clientId);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirect = 'client_view.php?id=' . $clientId;

    if ($action === 'update_client') {
        $result = clientUpdate($conn, $clientId, $_POST);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Datos actualizados.' : ($result['error'] ?? 'Error.'));
    } elseif ($action === 'toggle_active') {
        $active = !empty($_POST['activate']);
        $result = clientSetActive($conn, $clientId, $active);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? ($active ? 'Cliente activado.' : 'Cliente desactivado.') : ($result['error'] ?? 'Error.'));
    } elseif ($action === 'add_plate') {
        $result = clientAddPlate($conn, $clientId, (string) ($_POST['plate'] ?? ''), (string) ($_POST['vehicle_label'] ?? ''));
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Placa agregada.' : ($result['error'] ?? 'Error.'));
    } elseif ($action === 'remove_plate') {
        $plateId = (int) ($_POST['plate_id'] ?? 0);
        $result = clientRemovePlate($conn, $clientId, $plateId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Placa desvinculada.' : ($result['error'] ?? 'Error.'));
    }

    header('Location: ' . $redirect);
    exit;
}

$client = clientGetById($conn, $clientId);
if (!$client) {
    flash('error', 'Cliente no encontrado.');
    header('Location: clients.php');
    exit;
}

$stats = clientSummaryStats($conn, $clientId);
$plates = clientPlatesList($conn, $clientId);
$appointments = clientAppointmentsList($conn, $clientId);
$boletas = clientBoletasList($conn, $clientId);

require 'includes/header.php';
?>
<section class="card client-profile-head">
    <div class="boleta-admin-head">
        <div>
            <a href="clients.php" class="muted small client-back-link">← Volver a clientes</a>
            <h2><?= e($client['full_name']) ?></h2>
            <p class="muted">
                Cliente #<?= (int) $client['id'] ?>
                · Celular <?= e((string) ($client['phone'] ?: '—')) ?>
                · Registrado <?= e(date('d/m/Y', strtotime((string) $client['created_at']))) ?>
                <?php if (empty($client['is_active'])): ?>
                    · <span class="client-badge client-badge-inactive">Inactivo</span>
                <?php endif; ?>
            </p>
        </div>
        <div class="client-head-actions">
            <?php if ($plates !== []): ?>
            <a href="historial.php?placa=<?= urlencode((string) $plates[0]['plate_display']) ?>" class="btn-secondary-historial">Historial placa</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="client-stats-grid">
        <div class="client-stat-card">
            <span class="client-stat-num"><?= (int) $stats['plates'] ?></span>
            <span class="client-stat-label">Placas</span>
        </div>
        <div class="client-stat-card">
            <span class="client-stat-num"><?= (int) $stats['appointments'] ?></span>
            <span class="client-stat-label">Citas</span>
        </div>
        <div class="client-stat-card">
            <span class="client-stat-num"><?= (int) $stats['boletas'] ?></span>
            <span class="client-stat-label">Boletas</span>
        </div>
        <div class="client-stat-card">
            <span class="client-stat-num">₡<?= number_format((float) $stats['spent'], 0, ',', '.') ?></span>
            <span class="client-stat-label">En boletas</span>
        </div>
    </div>
</section>

<section class="grid grid-2">
    <article class="card">
        <h3>Datos del cliente</h3>
        <form method="post">
            <input type="hidden" name="action" value="update_client">
            <label>Nombre completo</label>
            <input type="text" name="full_name" value="<?= e($client['full_name']) ?>" required>
            <label>Telefono / WhatsApp</label>
            <input type="tel" name="phone" value="<?= e((string) ($client['phone'] ?? '')) ?>">
            <label>Email</label>
            <input type="email" name="email" value="<?= e($client['email']) ?>" required>
            <button type="submit" class="btn-accent">Guardar cambios</button>
        </form>
        <form method="post" class="client-toggle-form" onsubmit="return confirm('¿Confirmar cambio de estado del cliente?');">
            <input type="hidden" name="action" value="toggle_active">
            <?php if (!empty($client['is_active'])): ?>
                <input type="hidden" name="activate" value="0">
                <button type="submit" class="btn-secondary-historial">Desactivar cliente</button>
            <?php else: ?>
                <input type="hidden" name="activate" value="1">
                <button type="submit" class="btn-accent">Activar cliente</button>
            <?php endif; ?>
        </form>
    </article>

    <article class="card">
        <h3>Placas</h3>
        <?php if ($plates === []): ?>
            <p class="muted">Sin placas vinculadas.</p>
        <?php else: ?>
        <ul class="client-plates-list">
            <?php foreach ($plates as $p): ?>
            <li class="client-plate-item">
                <div>
                    <strong class="client-plate-tag"><?= e($p['plate_display']) ?></strong>
                    <?php if (!empty($p['vehicle_label'])): ?>
                        <span class="muted small"> · <?= e($p['vehicle_label']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="client-plate-actions">
                    <a href="historial.php?placa=<?= urlencode((string) $p['plate_display']) ?>" class="btn-link">Historial</a>
                    <form method="post" class="inline-form" onsubmit="return confirm('¿Desvincular esta placa?');">
                        <input type="hidden" name="action" value="remove_plate">
                        <input type="hidden" name="plate_id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="btn-link client-link-danger">Quitar</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <h4 class="client-subtitle">Agregar placa</h4>
        <form method="post" class="client-add-plate-form">
            <input type="hidden" name="action" value="add_plate">
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Placa</label>
                    <input type="text" name="plate" required maxlength="12" placeholder="ABC123">
                </div>
                <div class="form-group">
                    <label>Vehiculo (opcional)</label>
                    <input type="text" name="vehicle_label" placeholder="Marca, modelo, color">
                </div>
            </div>
            <button type="submit" class="btn-accent">Agregar placa</button>
        </form>
    </article>
</section>

<section class="card">
    <h3>Citas / reservaciones</h3>
    <?php if ($appointments === []): ?>
        <p class="muted">Sin citas registradas.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Servicio</th>
                    <th>Placa</th>
                    <th>Monto</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $a): ?>
                <?php
                    $amount = $a['custom_amount'] !== null ? (float) $a['custom_amount'] : (float) $a['service_price'];
                ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime((string) $a['start_datetime']))) ?></td>
                    <td><?= e($a['service_name']) ?></td>
                    <td><?= e($a['plate_display'] ?: '—') ?></td>
                    <td>₡<?= number_format($amount, 0, ',', '.') ?></td>
                    <td><span class="client-appt-status client-appt-<?= e($a['status']) ?>"><?= e(clientAppointmentStatusLabel((string) $a['status'])) ?></span></td>
                    <td><a href="appointments.php">Ver reservas</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="card">
    <h3>Boletas de ingreso</h3>
    <?php if ($boletas === []): ?>
        <p class="muted">Sin boletas para las placas de este cliente.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Boleta</th>
                    <th>Placa</th>
                    <th>Ingreso</th>
                    <th>Entrega</th>
                    <th>Precio</th>
                    <th>Pago</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($boletas as $b): ?>
                <tr>
                    <td><strong><?= e($b['ticket_number']) ?></strong></td>
                    <td><?= e($b['plate_display']) ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime((string) $b['intake_datetime']))) ?></td>
                    <td><?= !empty($b['checkout_datetime']) ? e(date('d/m/Y H:i', strtotime((string) $b['checkout_datetime']))) : '—' ?></td>
                    <td>₡<?= number_format((float) $b['agreed_price'], 0, ',', '.') ?></td>
                    <td><?= e(strtoupper((string) $b['payment_method'])) ?></td>
                    <td><span class="boleta-status boleta-status-<?= e($b['status']) ?>"><?= e(boletaStatusLabel((string) $b['status'])) ?></span></td>
                    <td><a href="boleta_view.php?id=<?= (int) $b['id'] ?>">Ver</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
