<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('money');

/** @return array<int, array<string, mixed>> */
function moneyPendingAppointments(mysqli $conn, int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    return $conn->query("
        SELECT a.id, a.start_datetime, a.notes, c.full_name AS client_name, sv.name AS service_name,
               COALESCE(a.custom_amount, sv.price) AS amount_to_pay
        FROM appointments a
        JOIN users c ON c.id = a.client_id
        JOIN services sv ON sv.id = a.service_id
        LEFT JOIN appointment_payments ap ON ap.appointment_id = a.id
        WHERE ap.id IS NULL
          AND a.payment_dismissed = 0
          AND a.status <> 'cancelada'
        ORDER BY a.start_datetime DESC
        LIMIT $limit
    ")->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? 'single'));

    if ($action === 'bulk') {
        $method = trim((string) ($_POST['method'] ?? 'efectivo'));
        if ($method === '') {
            flash('error', 'Selecciona un metodo de pago.');
            header('Location: money.php');
            exit;
        }

        $pendingRows = moneyPendingAppointments($conn, 500);
        if ($pendingRows === []) {
            flash('error', 'No hay citas pendientes de pago.');
            header('Location: money.php');
            exit;
        }

        $registered = 0;
        $skipped = 0;
        $conn->begin_transaction();
        try {
            foreach ($pendingRows as $row) {
                $appointmentId = (int) ($row['id'] ?? 0);
                $amount = (float) ($row['amount_to_pay'] ?? 0);
                $serviceName = (string) ($row['service_name'] ?? '');
                $notes = (string) ($row['notes'] ?? '');
                if ($appointmentId <= 0) {
                    $skipped++;
                    continue;
                }
                if ($amount <= 0 && !moneyAllowsZeroAmount($method, $serviceName, $notes)) {
                    $skipped++;
                    continue;
                }
                $rowMethod = moneyResolveMethod($method, $amount, $serviceName, $notes);
                $result = moneyInsertAppointmentPayment(
                    $conn,
                    $appointmentId,
                    $amount,
                    $rowMethod,
                    null,
                    $serviceName,
                    $notes
                );
                if ($result['ok']) {
                    $registered++;
                } else {
                    $skipped++;
                }
            }
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            flash('error', 'No se pudieron registrar los pagos en bloque.');
            header('Location: money.php');
            exit;
        }

        if ($registered > 0) {
            $msg = $registered === 1
                ? '1 pago registrado.'
                : $registered . ' pagos registrados.';
            if ($skipped > 0) {
                $msg .= ' (' . $skipped . ' omitidos.)';
            }
            flash('success', $msg);
        } else {
            flash('error', 'No se registro ningun pago. Revisa citas con monto 0 (usa Regalia/Canje) o que no tengan pago previo.');
        }
        header('Location: money.php');
        exit;
    }

    if ($action === 'dismiss' || $action === 'dismiss_all') {
        $ids = $action === 'dismiss' ? [(int) ($_POST['appointment_id'] ?? 0)] : [];
        $result = moneyDismissPendingPayments($conn, $ids);
        if (!$result['ok']) {
            flash('error', $result['error'] ?? 'No se pudo eliminar el pago pendiente.');
        } elseif ($result['dismissed'] < 1) {
            flash('error', 'Esa cita ya no estaba pendiente de pago.');
        } else {
            flash(
                'success',
                $result['dismissed'] === 1
                    ? 'Pago pendiente eliminado.'
                    : $result['dismissed'] . ' pagos pendientes eliminados.'
            );
        }
        header('Location: money.php');
        exit;
    }

    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = trim((string) ($_POST['method'] ?? 'efectivo'));

    $receiptPath = null;
    if (isset($_FILES['receipt_file']) && (int) ($_FILES['receipt_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if ((int) $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
            $uploadsDir = __DIR__ . '/uploads/payment_receipts';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0777, true);
            }
            $tmp = (string) $_FILES['receipt_file']['tmp_name'];
            $original = basename((string) $_FILES['receipt_file']['name']);
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'pdf', 'webp'];
            if (in_array($ext, $allowedExt, true)) {
                $filename = 'receipt_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = $uploadsDir . '/' . $filename;
                if (move_uploaded_file($tmp, $dest)) {
                    $receiptPath = 'uploads/payment_receipts/' . $filename;
                }
            }
        }
    }

    $result = moneyInsertAppointmentPayment($conn, $appointmentId, $amount, $method, $receiptPath);
    if ($result['ok']) {
        flash('success', 'Pago registrado.');
    } else {
        flash('error', $result['error'] ?? 'Datos de pago incompletos.');
    }
    header('Location: money.php');
    exit;
}

$pending = moneyPendingAppointments($conn);
$pendingCount = count($pending);
$pendingTotal = 0.0;
foreach ($pending as $row) {
    $pendingTotal += (float) ($row['amount_to_pay'] ?? 0);
}

$totals = $conn->query("
    SELECT
        IFNULL(SUM(CASE WHEN DATE(paid_at) = CURDATE() THEN amount END), 0) AS today_total,
        IFNULL(SUM(CASE WHEN DATE_FORMAT(paid_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m') THEN amount END), 0) AS month_total,
        IFNULL(SUM(amount), 0) AS all_total
    FROM appointment_payments
")->fetch_assoc();

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Registrar pago</h3>
        <p class="muted small money-form-hint">Requerido: <strong>cita</strong>, <strong>monto</strong> (&gt; 0 salvo regalia/canje) y <strong>metodo</strong>. Comprobante es opcional.</p>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="single">
            <label>Cita</label>
            <select name="appointment_id" id="money_appointment_id" required>
                <option value="">Selecciona cita...</option>
                <?php foreach ($pending as $appt):
                    $amountToPay = (float) ($appt['amount_to_pay'] ?? 0);
                    $serviceName = (string) ($appt['service_name'] ?? '');
                    $notes = (string) ($appt['notes'] ?? '');
                    $amountLabel = moneyFormatPendingAmount($amountToPay, $serviceName, $notes);
                    $suggestedMethod = moneySuggestedMethod($amountToPay, $serviceName, $notes);
                ?>
                    <option
                        value="<?= (int) $appt['id'] ?>"
                        data-amount="<?= number_format($amountToPay, 2, '.', '') ?>"
                        data-suggested-method="<?= e($suggestedMethod) ?>"
                    >
                        #<?= (int) $appt['id'] ?> - <?= e($appt['client_name']) ?> - <?= e($serviceName) ?> (<?= e($amountLabel) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <label>Monto</label>
            <input type="number" step="0.01" min="0" name="amount" id="money_amount" required>
            <label>Metodo</label>
            <select name="method" id="money_method" required>
                <option value="efectivo">Efectivo</option>
                <option value="transferencia">Transferencia</option>
                <option value="tarjeta">Tarjeta</option>
                <option value="sinpe">SINPE</option>
                <option value="regalia">Regalia</option>
                <option value="canje">Canje</option>
            </select>
            <label>Comprobante (opcional)</label>
            <input type="file" name="receipt_file" accept=".jpg,.jpeg,.png,.pdf,.webp">
            <button type="submit">Guardar pago</button>
        </form>
    </article>
    <article class="card">
        <h3>Resumen financiero</h3>
        <p>Hoy: <strong>₡<?= number_format((float) $totals['today_total'], 2) ?></strong></p>
        <p>Este mes: <strong>₡<?= number_format((float) $totals['month_total'], 2) ?></strong></p>
        <p>Total acumulado: <strong>₡<?= number_format((float) $totals['all_total'], 2) ?></strong></p>
        <p class="muted">Este modulo se puede ampliar con reportes por staff, servicio y cliente.</p>
    </article>
</section>

<?php if ($pendingCount > 0): ?>
<section class="card money-bulk-card">
    <div class="money-bulk-head">
        <div>
            <h3>Pagos pendientes</h3>
            <p class="muted"><?= $pendingCount ?> cita<?= $pendingCount === 1 ? '' : 's' ?> sin pago · Total cobrable ₡<?= number_format($pendingTotal, 2) ?> (regalias y canjes a ₡0 se incluyen)</p>
        </div>
        <form method="post" class="money-bulk-form" id="moneyBulkForm">
            <input type="hidden" name="action" value="bulk">
            <label for="money_bulk_method">Metodo para todas</label>
            <div class="money-bulk-actions">
                <select name="method" id="money_bulk_method" required>
                    <option value="efectivo">Efectivo</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="tarjeta">Tarjeta</option>
                    <option value="sinpe">SINPE</option>
                    <option value="regalia">Regalia</option>
                    <option value="canje">Canje</option>
                </select>
                <button type="submit" class="btn-accent">Registrar todas (<?= $pendingCount ?>)</button>
            </div>
        </form>
        <form method="post" class="money-dismiss-all-form" id="moneyDismissAllForm">
            <input type="hidden" name="action" value="dismiss_all">
            <button type="submit" class="money-dismiss-btn">Eliminar todas</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table money-pending-table">
            <thead>
                <tr>
                    <th>Cita</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Servicio</th>
                    <th>Monto</th>
                    <th>Accion</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pending as $appt):
                    $amountToPay = (float) ($appt['amount_to_pay'] ?? 0);
                    $serviceName = (string) ($appt['service_name'] ?? '');
                    $notes = (string) ($appt['notes'] ?? '');
                ?>
                <tr>
                    <td data-label="Cita">#<?= (int) $appt['id'] ?></td>
                    <td data-label="Fecha"><?= e(date('d/m/Y H:i', strtotime((string) $appt['start_datetime']))) ?></td>
                    <td data-label="Cliente"><?= e($appt['client_name']) ?></td>
                    <td data-label="Servicio"><?= e(appointmentServicesSummary($notes, $serviceName)) ?></td>
                    <td data-label="Monto"><?= e(moneyFormatPendingAmount($amountToPay, $serviceName, $notes)) ?></td>
                    <td data-label="Accion">
                        <form method="post" class="money-dismiss-form">
                            <input type="hidden" name="action" value="dismiss">
                            <input type="hidden" name="appointment_id" value="<?= (int) $appt['id'] ?>">
                            <button type="submit" class="money-dismiss-btn">Eliminar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var appointmentSelect = document.getElementById('money_appointment_id');
    var amountInput = document.getElementById('money_amount');
    var methodSelect = document.getElementById('money_method');
    if (appointmentSelect && amountInput) {
        function syncAmountFromAppointment() {
            var option = appointmentSelect.options[appointmentSelect.selectedIndex];
            if (!option) return;
            var amount = option.getAttribute('data-amount');
            amountInput.value = (amount === null || amount === '') ? '' : amount;
            var suggested = option.getAttribute('data-suggested-method');
            if (methodSelect && suggested) {
                methodSelect.value = suggested;
            }
        }

        appointmentSelect.addEventListener('change', syncAmountFromAppointment);
        appointmentSelect.addEventListener('input', syncAmountFromAppointment);
        syncAmountFromAppointment();
    }

    document.querySelectorAll('.money-dismiss-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm('¿Eliminar este pago pendiente? No se registra cobro. La cita sigue en el calendario.')) {
                e.preventDefault();
            }
        });
    });

    var dismissAllForm = document.getElementById('moneyDismissAllForm');
    if (dismissAllForm) {
        dismissAllForm.addEventListener('submit', function (e) {
            var count = <?= (int) $pendingCount ?>;
            var msg = count === 1
                ? '¿Eliminar el pago pendiente? No se registra cobro.'
                : '¿Eliminar los ' + count + ' pagos pendientes? No se registra cobro.';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    }

    var bulkForm = document.getElementById('moneyBulkForm');
    if (bulkForm) {
        bulkForm.addEventListener('submit', function (e) {
            var count = <?= (int) $pendingCount ?>;
            var total = <?= json_encode(number_format($pendingTotal, 2)) ?>;
            var msg = count === 1
                ? '¿Registrar el pago pendiente por ₡' + total + '?'
                : '¿Registrar los ' + count + ' pagos pendientes por ₡' + total + ' total?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    }
});
</script>
<?php require 'includes/footer.php'; ?>
