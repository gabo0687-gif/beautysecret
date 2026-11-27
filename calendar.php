<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('calendar');

$currentRole = $_SESSION['user']['role_name'];
$canEdit = $currentRole !== 'cliente';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $serviceId = (int) ($_POST['service_id'] ?? 0);
    $selectedDate = $_POST['selected_date'] ?? '';
    $selectedTime = $_POST['selected_time'] ?? '';
    $customAmountRaw = trim((string) ($_POST['custom_amount'] ?? ''));
    $action = $_POST['action'] ?? 'guardar';

    if ($appointmentId <= 0) {
        flash('error', 'Datos incompletos para actualizar la cita.');
        header('Location: calendar.php');
        exit;
    }

    $apptStmt = $conn->prepare("
        SELECT id, staff_id, service_id, start_datetime, end_datetime, custom_amount
        FROM appointments
        WHERE id = ?
        LIMIT 1
    ");
    $apptStmt->bind_param('i', $appointmentId);
    $apptStmt->execute();
    $appointment = $apptStmt->get_result()->fetch_assoc();
    if (!$appointment) {
        flash('error', 'La cita no existe.');
        header('Location: calendar.php');
        exit;
    }

    if ($serviceId <= 0) {
        $serviceId = (int) $appointment['service_id'];
    }
    if ($selectedDate === '') {
        $selectedDate = date('Y-m-d', strtotime($appointment['start_datetime']));
    }
    if ($selectedTime === '') {
        $selectedTime = date('H:i', strtotime($appointment['start_datetime']));
    }

    $postedTime = trim((string) ($_POST['selected_time'] ?? ''));
    if ($postedTime !== '') {
        $selectedTime = $postedTime;
    }

    $durationMinutes = appointmentDurationMinutes(
        (string) $appointment['start_datetime'],
        (string) $appointment['end_datetime']
    );

    $startObj = new DateTime($selectedDate . ' ' . $selectedTime . ':00');
    $startSql = $startObj->format('Y-m-d H:i:s');
    $endObj = clone $startObj;
    $endObj->modify('+' . $durationMinutes . ' minutes');
    $endSql = $endObj->format('Y-m-d H:i:s');

    $status = 'pendiente';
    if ($action === 'confirmar') {
        $status = 'confirmada';
    } elseif ($action === 'cancelar') {
        $status = 'cancelada';
    } elseif ($action === 'reactivar') {
        $status = 'pendiente';
    } else {
        $statusFromPost = $_POST['status'] ?? 'pendiente';
        $allowed = ['pendiente', 'confirmada', 'completada', 'cancelada'];
        if (in_array($statusFromPost, $allowed, true)) {
            $status = $statusFromPost;
        }
    }

    $customAmount = null;
    if ($customAmountRaw !== '') {
        $customAmount = max(0, (float) $customAmountRaw);
    } elseif ($appointment['custom_amount'] !== null) {
        $customAmount = max(0, (float) $appointment['custom_amount']);
    } else {
        $svcStmt = $conn->prepare('SELECT price FROM services WHERE id = ? LIMIT 1');
        $svcStmt->bind_param('i', $serviceId);
        $svcStmt->execute();
        $svcRow = $svcStmt->get_result()->fetch_assoc();
        if ($svcRow) {
            $customAmount = max(0, (float) $svcRow['price']);
        }
    }

    $staffId = (int) $appointment['staff_id'];
    $updateStmt = $conn->prepare('
        UPDATE appointments
        SET staff_id = ?, service_id = ?, custom_amount = ?, start_datetime = ?, end_datetime = ?, status = ?
        WHERE id = ?
        LIMIT 1
    ');
    $updateStmt->bind_param('iidsssi', $staffId, $serviceId, $customAmount, $startSql, $endSql, $status, $appointmentId);
    if ($updateStmt->execute()) {
        $msg = 'Cita actualizada correctamente.';
        if ($status === 'cancelada') {
            $payResult = moneyDeleteAppointmentPayment($conn, $appointmentId);
            if (!$payResult['ok']) {
                flash('error', $payResult['error'] ?? 'La cita se cancelo, pero no se pudo borrar el pago.');
                header('Location: calendar.php?month=' . (int) date('m', strtotime($startSql)) . '&year=' . (int) date('Y', strtotime($startSql)));
                exit;
            }
            if ($payResult['deleted'] > 0) {
                $msg = 'Cita cancelada y pago eliminado.';
            } else {
                $msg = 'Cita cancelada.';
            }
        }
        flash('success', $msg);
    } else {
        flash('error', 'No se pudo actualizar la cita.');
    }
    header('Location: calendar.php?month=' . (int) date('m', strtotime($startSql)) . '&year=' . (int) date('Y', strtotime($startSql)));
    exit;
}

$month = (int) ($_GET['month'] ?? date('m'));
$year = (int) ($_GET['year'] ?? date('Y'));
if ($month < 1 || $month > 12) {
    $month = (int) date('m');
}

$startMonth = sprintf('%04d-%02d-01 00:00:00', $year, $month);
$endMonth = date('Y-m-t 23:59:59', strtotime($startMonth));

$where = '';
if ($_SESSION['user']['role_name'] === 'cliente') {
    $where = 'AND a.client_id = ' . (int) $_SESSION['user']['id'];
}

$stmt = $conn->query("
    SELECT a.id, a.client_id, a.staff_id, a.service_id, a.status, a.custom_amount, a.notes,
           a.start_datetime, a.end_datetime,
           c.full_name AS client_name, s.full_name AS staff_name,
           sv.name AS service_name, sv.price AS service_price
    FROM appointments a
    JOIN users c ON c.id = a.client_id
    JOIN users s ON s.id = a.staff_id
    JOIN services sv ON sv.id = a.service_id
    WHERE a.start_datetime BETWEEN '$startMonth' AND '$endMonth'
    $where
    ORDER BY a.start_datetime
");
$appointments = $stmt->fetch_all(MYSQLI_ASSOC);

$byDay = [];
foreach ($appointments as $appt) {
    $dayKey = date('Y-m-d', strtotime($appt['start_datetime']));
    if (!isset($byDay[$dayKey])) {
        $byDay[$dayKey] = [];
    }
    $byDay[$dayKey][] = $appt;
}

$apptNotesById = [];
foreach ($appointments as $appt) {
    $apptNotesById[(int) $appt['id']] = $appt['notes'] ?? '';
}

$daysInMonth = (int) date('t', strtotime($startMonth));
$prevMonthTs = strtotime('-1 month', strtotime($startMonth));
$nextMonthTs = strtotime('+1 month', strtotime($startMonth));
$prevMonth = (int) date('m', $prevMonthTs);
$prevYear = (int) date('Y', $prevMonthTs);
$nextMonth = (int) date('m', $nextMonthTs);
$nextYear = (int) date('Y', $nextMonthTs);

$monthLabel = date('F Y', strtotime($startMonth));
if (class_exists('IntlDateFormatter')) {
    $fmt = new IntlDateFormatter('es_CR', IntlDateFormatter::LONG, IntlDateFormatter::NONE, null, null, 'MMMM yyyy');
    $monthLabel = $fmt->format(strtotime($startMonth)) ?: $monthLabel;
}

require 'includes/header.php';
?>
<section class="card calendar-card">
    <div class="calendar-nav">
        <a class="calendar-nav-btn" href="calendar.php?month=<?= $prevMonth ?>&year=<?= $prevYear ?>">← Mes anterior</a>
        <h3>Calendario — <?= e(ucfirst($monthLabel)) ?></h3>
        <a class="calendar-nav-btn" href="calendar.php?month=<?= $nextMonth ?>&year=<?= $nextYear ?>">Mes siguiente →</a>
    </div>
    <p class="muted">Cada bloque muestra hora y cliente. Haz clic para ver y editar el detalle.</p>
    <div class="calendar-legend">
        <span class="legend-item appt--pendiente">Pendiente</span>
        <span class="legend-item appt--confirmada">Confirmada</span>
        <span class="legend-item appt--completada">Completada</span>
        <span class="legend-item appt--cancelada">Cancelada</span>
    </div>
    <div class="calendar">
        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
            <?php $date = sprintf('%04d-%02d-%02d', $year, $month, $day); ?>
            <div class="day">
                <h4><?= $day ?></h4>
                <?php if (!empty($byDay[$date])): ?>
                    <?php foreach ($byDay[$date] as $item): ?>
                        <?php
                        $statusClass = appointmentStatusClass($item['status']);
                        $amount = appointmentDisplayAmount(
                            $item['custom_amount'] !== null ? (float) $item['custom_amount'] : null,
                            (float) $item['service_price']
                        );
                        $servicesText = appointmentServicesSummary($item['notes'] ?? null, $item['service_name']);
                        $durationMin = appointmentDurationMinutes(
                            (string) $item['start_datetime'],
                            (string) $item['end_datetime']
                        );
                        $timeLabel = date('H:i', strtotime($item['start_datetime']));
                        $apptClasses = 'appt appt--' . preg_replace('/^status-/', '', $statusClass);
                        if ($canEdit) {
                            $apptClasses .= ' appt-clickable';
                        }
                        ?>
                        <?php if ($canEdit): ?>
                        <button
                            type="button"
                            class="<?= e($apptClasses) ?>"
                            data-appt-id="<?= (int) $item['id'] ?>"
                            data-appt-client-id="<?= (int) $item['client_id'] ?>"
                            data-appt-staff-id="<?= (int) $item['staff_id'] ?>"
                            data-appt-service-id="<?= (int) $item['service_id'] ?>"
                            data-appt-status="<?= e($item['status']) ?>"
                            data-appt-date="<?= e(date('Y-m-d', strtotime($item['start_datetime']))) ?>"
                            data-appt-time="<?= e($timeLabel) ?>"
                            data-appt-duration="<?= (int) $durationMin ?>"
                            data-appt-amount="<?= number_format($amount, 2, '.', '') ?>"
                            data-appt-custom-amount="<?= $item['custom_amount'] !== null ? number_format((float) $item['custom_amount'], 2, '.', '') : '' ?>"
                            data-appt-service-price="<?= number_format((float) $item['service_price'], 2, '.', '') ?>"
                            data-appt-client="<?= e($item['client_name']) ?>"
                            data-appt-services="<?= e($servicesText) ?>"
                            data-appt-service-name="<?= e($item['service_name']) ?>"
                            data-appt-staff-name="<?= e($item['staff_name']) ?>"
                        >
                        <?php else: ?>
                        <div class="<?= e($apptClasses) ?>">
                        <?php endif; ?>
                            <span class="appt-time"><?= e($timeLabel) ?></span>
                            <span class="appt-client"><?= e($item['client_name']) ?></span>
                        <?php if ($canEdit): ?>
                        </button>
                        <?php else: ?>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="muted day-empty">—</span>
                <?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>
</section>

<?php if ($canEdit): ?>
<div id="calendarEditModal" class="modal-overlay modal-calendar-overlay" aria-hidden="true">
    <div class="modal-card modal-calendar-edit">
        <button class="modal-close modal-close-dark" type="button" data-modal-close="calendarEditModal" aria-label="Cerrar">×</button>
        <h3>Editar cita</h3>
        <p class="calendar-edit-client" id="calendarEditClient"></p>
        <div class="calendar-edit-summary" id="calendarEditSummary"></div>
        <div class="calendar-edit-notes form-group-full" id="calendarEditNotesBlock">
            <label>Comentarios de la reserva</label>
            <div id="calendarEditNotes" class="calendar-edit-notes-content muted">—</div>
        </div>
        <div class="calendar-plates-block form-group-full" id="calendarPlatesBlock">
            <label>Placas del cliente</label>
            <p class="muted small">Un cliente puede tener varias placas.</p>
            <ul id="calendarPlatesList" class="plates-chip-list"></ul>
            <div class="calendar-plates-add grid grid-2">
                <input type="text" id="calendar_new_plate" placeholder="Nueva placa" maxlength="12">
                <input type="text" id="calendar_new_plate_label" placeholder="Vehiculo (opcional)">
                <button type="button" class="btn-secondary" id="calendarAddPlateBtn">Agregar placa</button>
            </div>
            <p id="calendarPlatesMsg" class="muted small"></p>
        </div>
        <form method="post" id="calendarEditForm" class="grid grid-2 booking-form calendar-edit-form">
            <input type="hidden" name="appointment_id" id="edit_appointment_id">
            <input type="hidden" name="service_id" id="edit_service_id">
            <div class="calendar-edit-amount form-group-full">
                <label for="edit_custom_amount">Monto a cobrar (₡)</label>
                <input type="number" step="1" min="0" name="custom_amount" id="edit_custom_amount" required>
                <p class="muted small">Puede diferir del precio del catalogo (descuento, efectivo/SINPE, servicios extra).</p>
            </div>
            <div class="form-group">
                <label>Estado</label>
                <select name="status" id="edit_status" required>
                    <option value="pendiente">Pendiente</option>
                    <option value="confirmada">Confirmada</option>
                    <option value="completada">Completada</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
            <div class="form-group">
                <label>Fecha</label>
                <input type="date" name="selected_date" id="edit_selected_date" required>
            </div>
            <div class="form-group form-group-full">
                <label>Horario</label>
                <div id="edit_slot_status" class="slot-status-text">Cargando horarios...</div>
                <div id="edit_available_slots" class="slots-wrap"></div>
                <input type="hidden" name="selected_time" id="edit_selected_time">
            </div>
            <div class="form-group form-group-full quick-actions calendar-quick-actions">
                <button type="submit" name="action" value="guardar">Guardar cambios</button>
                <button type="submit" name="action" value="confirmar" class="btn-secondary">Confirmar</button>
                <button type="submit" name="action" value="cancelar" class="btn-danger">Cancelar cita</button>
                <button type="submit" name="action" value="reactivar" class="btn-secondary">Reactivar</button>
            </div>
        </form>
    </div>
</div>
<script id="calendarNotesData" type="application/json"><?= json_encode($apptNotesById, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
