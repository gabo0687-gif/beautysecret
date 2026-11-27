<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
requireLogin();

if (!canManageBoletas()) {
    flash('error', 'No tienes permiso para editar boletas.');
    header('Location: dashboard.php');
    exit;
}

$id = (int) ($_GET['id'] ?? $_POST['ticket_id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Boleta no valida.');
    header('Location: boletas.php');
    exit;
}

$ticket = boletaGet($conn, $id);
if (!$ticket) {
    flash('error', 'Boleta no encontrada.');
    header('Location: boletas.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = boletaUpdateTicket($conn, $id, $_POST);
    if ($result['ok']) {
        flash('success', 'Boleta actualizada. La cita y el pago no se modificaron.');
        header('Location: boleta_edit.php?id=' . $id);
        exit;
    }
    flash('error', $result['error'] ?? 'No se pudo guardar.');
    $ticket = boletaGet($conn, $id) ?: $ticket;
}

$services = $ticket['services'] ?? [];
$serviceOptions = boletaEditServiceOptions($conn, $services);
$existingByKey = [];
foreach ($services as $svc) {
    $key = (string) ($svc['key'] ?? '');
    if ($key !== '') {
        $existingByKey[$key] = $svc;
    }
}

$intakeTs = strtotime((string) ($ticket['intake_datetime'] ?? '')) ?: time();
$estRaw = trim((string) ($ticket['estimated_delivery_datetime'] ?? ''));
$estTs = $estRaw !== '' ? strtotime($estRaw) : false;
$outRaw = trim((string) ($ticket['checkout_datetime'] ?? ''));
$outTs = $outRaw !== '' ? strtotime($outRaw) : false;

$vehicleTypes = ['Sedan', 'SUV 5 puestos', 'SUV XL 7 puestos'];
$currentType = trim((string) ($ticket['vehicle_type'] ?? ''));
if ($currentType !== '' && !in_array($currentType, $vehicleTypes, true)) {
    array_unshift($vehicleTypes, $currentType);
}

$pageTitle = 'Editar boleta ' . ($ticket['ticket_number'] ?? '') . ' — Cronos Plaza';
require 'includes/header.php';
?>
<section class="card">
    <div class="boleta-admin-head">
        <div>
            <h2>Editar boleta <?= e((string) $ticket['ticket_number']) ?></h2>
            <p class="muted">Placa <?= e((string) $ticket['plate_display']) ?>. Solo cambia esta boleta. La cita, el pago y la placa siguen igual.</p>
        </div>
        <div class="boleta-admin-actions">
            <a href="boleta_view.php?id=<?= $id ?>" class="btn-link">Ver boleta</a>
            <a href="boletas.php" class="btn-link">Volver al listado</a>
        </div>
    </div>

    <form method="post" class="boleta-edit-form">
        <input type="hidden" name="ticket_id" value="<?= $id ?>">

        <h3>Cliente y vehiculo</h3>
        <div class="grid grid-2">
            <div class="form-group">
                <label for="edit_client_name">Nombre</label>
                <input type="text" name="client_full_name" id="edit_client_name" value="<?= e((string) $ticket['client_full_name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_client_phone">Telefono</label>
                <input type="tel" name="client_phone" id="edit_client_phone" value="<?= e((string) ($ticket['client_phone'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="edit_brand">Marca</label>
                <input type="text" name="vehicle_brand" id="edit_brand" value="<?= e((string) ($ticket['vehicle_brand'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="edit_model">Modelo</label>
                <input type="text" name="vehicle_model" id="edit_model" value="<?= e((string) ($ticket['vehicle_model'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="edit_color">Color</label>
                <input type="text" name="vehicle_color" id="edit_color" value="<?= e((string) ($ticket['vehicle_color'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="edit_type">Tipo</label>
                <select name="vehicle_type" id="edit_type">
                    <?php foreach ($vehicleTypes as $type): ?>
                    <option value="<?= e($type) ?>" <?= $currentType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="edit_received">Recibido por</label>
                <input type="text" name="received_by_name" id="edit_received" value="<?= e((string) ($ticket['received_by_name'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="edit_status">Estado de la boleta</label>
                <select name="status" id="edit_status">
                    <?php foreach (['ingreso', 'en_proceso', 'listo', 'entregado', 'cancelado'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= (string) $ticket['status'] === $st ? 'selected' : '' ?>><?= e(boletaStatusLabel($st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <h3>Fechas</h3>
        <div class="grid grid-2">
            <div class="form-group">
                <label for="edit_intake_date">Fecha ingreso</label>
                <input type="date" name="intake_date" id="edit_intake_date" value="<?= e(date('Y-m-d', $intakeTs)) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_intake_time">Hora ingreso</label>
                <input type="time" name="intake_time" id="edit_intake_time" value="<?= e(date('H:i', $intakeTs)) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_est_date">Fecha est. entrega</label>
                <input type="date" name="estimated_date" id="edit_est_date" value="<?= $estTs ? e(date('Y-m-d', $estTs)) : '' ?>">
            </div>
            <div class="form-group">
                <label for="edit_est_time">Hora est. entrega</label>
                <input type="time" name="estimated_time" id="edit_est_time" value="<?= $estTs ? e(date('H:i', $estTs)) : '' ?>">
            </div>
            <div class="form-group">
                <label for="edit_out_date">Fecha salida</label>
                <input type="date" name="checkout_date" id="edit_out_date" value="<?= $outTs ? e(date('Y-m-d', $outTs)) : '' ?>">
            </div>
            <div class="form-group">
                <label for="edit_out_time">Hora salida</label>
                <input type="time" name="checkout_time" id="edit_out_time" value="<?= $outTs ? e(date('H:i', $outTs)) : '' ?>">
            </div>
        </div>

        <h3>Servicios</h3>
        <div class="boleta-edit-services">
            <?php foreach ($serviceOptions as $opt):
                $key = (string) $opt['key'];
                $saved = $existingByKey[$key] ?? null;
                $checked = $saved && !empty($saved['checked']);
                $price = $saved && isset($saved['price']) ? (float) $saved['price'] : (float) ($opt['default_price'] ?? 0);
            ?>
            <label class="boleta-edit-service">
                <input type="checkbox" name="service_keys[]" value="<?= e($key) ?>" <?= $checked ? 'checked' : '' ?>>
                <span class="boleta-edit-service-name"><?= e((string) ($opt['label'] ?? $key)) ?></span>
                <input type="number" name="service_price[<?= e($key) ?>]" min="0" step="1" value="<?= (int) round($price) ?>" aria-label="Precio <?= e((string) ($opt['label'] ?? $key)) ?>">
            </label>
            <?php endforeach; ?>
        </div>
        <div class="form-group">
            <label for="edit_other">Otro — que se hizo</label>
            <input type="text" name="service_other" id="edit_other" value="<?= e((string) ($ticket['service_other'] ?? '')) ?>" placeholder="Solo si marcas Otro">
        </div>

        <h3>Pago en la boleta</h3>
        <div class="grid grid-2">
            <div class="form-group">
                <label for="edit_price">Precio acordado (₡)</label>
                <input type="number" name="agreed_price" id="edit_price" min="0" step="1" value="<?= (int) round((float) $ticket['agreed_price']) ?>" required>
            </div>
            <div class="form-group">
                <label for="edit_method">Forma de pago</label>
                <?= boletaPaymentMethodSelectHtml((string) ($ticket['payment_method'] ?? 'efectivo'), 'payment_method', 'edit_method') ?>
            </div>
        </div>
        <div class="boleta-edit-checks">
            <label class="boleta-check"><input type="checkbox" name="wants_aroma" value="1" <?= !empty($ticket['wants_aroma']) ? 'checked' : '' ?>> Desea aroma</label>
            <label class="boleta-radio"><input type="radio" name="aroma_type" value="carro_nuevo" <?= ($ticket['aroma_type'] ?? '') === 'carro_nuevo' ? 'checked' : '' ?>> Carro Nuevo</label>
            <label class="boleta-radio"><input type="radio" name="aroma_type" value="negro" <?= ($ticket['aroma_type'] ?? '') === 'negro' ? 'checked' : '' ?>> Negro</label>
            <label class="boleta-check"><input type="checkbox" name="wants_invoice" value="1" <?= !empty($ticket['wants_invoice']) ? 'checked' : '' ?>> Factura electronica</label>
        </div>

        <h3>Revision</h3>
        <div class="grid grid-2">
            <fieldset class="boleta-fieldset">
                <legend>Exterior</legend>
                <label class="boleta-radio"><input type="radio" name="exterior_status" value="sin_danos" <?= ($ticket['exterior_status'] ?? '') !== 'con_observaciones' ? 'checked' : '' ?>> Sin danos visibles</label>
                <label class="boleta-radio"><input type="radio" name="exterior_status" value="con_observaciones" <?= ($ticket['exterior_status'] ?? '') === 'con_observaciones' ? 'checked' : '' ?>> Con observaciones</label>
            </fieldset>
            <fieldset class="boleta-fieldset">
                <legend>Interior</legend>
                <label class="boleta-radio"><input type="radio" name="interior_status" value="sin_observaciones" <?= ($ticket['interior_status'] ?? '') !== 'con_observaciones' ? 'checked' : '' ?>> Sin observaciones</label>
                <label class="boleta-radio"><input type="radio" name="interior_status" value="con_observaciones" <?= ($ticket['interior_status'] ?? '') === 'con_observaciones' ? 'checked' : '' ?>> Con observaciones</label>
            </fieldset>
            <fieldset class="boleta-fieldset">
                <legend>Foto / video</legend>
                <label class="boleta-radio"><input type="radio" name="media_recorded" value="1" <?= !empty($ticket['media_recorded']) ? 'checked' : '' ?>> Si</label>
                <label class="boleta-radio"><input type="radio" name="media_recorded" value="0" <?= empty($ticket['media_recorded']) ? 'checked' : '' ?>> No</label>
            </fieldset>
            <fieldset class="boleta-fieldset">
                <legend>Objetos de valor</legend>
                <label class="boleta-radio"><input type="radio" name="valuables_left" value="0" <?= empty($ticket['valuables_left']) ? 'checked' : '' ?>> No se dejan objetos</label>
                <label class="boleta-radio"><input type="radio" name="valuables_left" value="1" <?= !empty($ticket['valuables_left']) ? 'checked' : '' ?>> Si, especificar</label>
            </fieldset>
        </div>
        <div class="form-group">
            <label for="edit_valuables">Detalle de objetos</label>
            <input type="text" name="valuables_detail" id="edit_valuables" value="<?= e((string) ($ticket['valuables_detail'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="edit_notes">Observaciones / danos preexistentes</label>
            <textarea name="preexisting_notes" id="edit_notes" rows="4"><?= e((string) ($ticket['preexisting_notes'] ?? '')) ?></textarea>
        </div>

        <button type="submit" class="btn-accent">Guardar boleta</button>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
