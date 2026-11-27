<?php
declare(strict_types=1);

require_once 'config.php';
requireLogin();
requireModuleAccess('appointments');

/** @var mysqli $conn */

function cronos_vehicle_tier_label(?string $tier): string
{
    return match ($tier) {
        'sedan' => 'Sedán',
        'suv_5' => 'SUV 5 puestos',
        'suv_xl' => 'SUV XL / 7',
        default => $tier ?: '—',
    };
}

$currentUser = $_SESSION['user'];
$currentUserId = (int) $currentUser['id'];
$currentRole = $currentUser['role_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceIds = parseServiceIdsFromBookingRequest((array) ($_POST['service_qty'] ?? []));
    $selectedDate = $_POST['selected_date'] ?? '';
    $selectedTime = $_POST['selected_time'] ?? '';
    $start = trim($_POST['start_datetime'] ?? '');
    if ($start === '' && $selectedDate !== '' && $selectedTime !== '') {
        $start = $selectedDate . ' ' . $selectedTime . ':00';
    }
    $notes = trim($_POST['notes'] ?? '');

    if ($currentRole === 'cliente') {
        $clientId = $currentUserId;
    } else {
        $clientFullName = trim($_POST['client_full_name'] ?? '');
        $clientEmail = trim($_POST['client_email'] ?? '');
        $clientPhone = trim($_POST['client_phone'] ?? '');
        $clientId = findOrCreateClient($conn, $clientFullName, $clientEmail, $clientPhone) ?? 0;
        if ($clientId <= 0) {
            flash('error', 'Indica nombre del cliente y al menos email o telefono.');
            header('Location: appointments.php');
            exit;
        }
    }

    if ($clientId > 0 && $serviceIds !== [] && $start !== '') {
        $bookingCalc = computeBookingFromServiceIds($conn, $serviceIds);
        if ($bookingCalc === null) {
            flash('error', 'Uno o mas servicios no estan disponibles.');
            header('Location: appointments.php');
            exit;
        }

        $duration = $bookingCalc['duration'];
        $totalPrice = $bookingCalc['total'];
        $serviceId = $bookingCalc['primary_service_id'];
        $servicesNote = 'Servicios: ' . implode(' + ', $bookingCalc['lines']) . ' | Total: ₡' . number_format($totalPrice, 0, ',', '.');
        if ($notes !== '') {
            $notes = $servicesNote . "\n" . $notes;
        } else {
            $notes = $servicesNote;
        }
        $customAmount = count($serviceIds) > 1 ? $totalPrice : null;

        $startObj = new DateTime($start);
        $startSql = $startObj->format('Y-m-d H:i:s');
        $endObj = clone $startObj;
        $endObj->modify('+' . $duration . ' minutes');
        $endSql = $endObj->format('Y-m-d H:i:s');

        $saved = createAppointmentInBookingSlot(
            $conn,
            $startSql,
            $endSql,
            static function (int $staffId) use (
                $conn,
                $clientId,
                $serviceId,
                $customAmount,
                $startSql,
                $endSql,
                $notes,
                $currentUserId
            ): bool {
                if ($customAmount !== null) {
                    $insertStmt = $conn->prepare("
                        INSERT INTO appointments (client_id, staff_id, service_id, custom_amount, start_datetime, end_datetime, status, notes, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, 'pendiente', ?, ?)
                    ");
                    $insertStmt->bind_param('iiidsssi', $clientId, $staffId, $serviceId, $customAmount, $startSql, $endSql, $notes, $currentUserId);
                } else {
                    $insertStmt = $conn->prepare("
                        INSERT INTO appointments (client_id, staff_id, service_id, start_datetime, end_datetime, status, notes, created_by)
                        VALUES (?, ?, ?, ?, ?, 'pendiente', ?, ?)
                    ");
                    $insertStmt->bind_param('iiisssi', $clientId, $staffId, $serviceId, $startSql, $endSql, $notes, $currentUserId);
                }

                return $insertStmt->execute();
            }
        );

        if ($saved) {
            flash('success', 'Reserva creada correctamente.');
        } else {
            flash('error', 'Ese horario ya no esta disponible (maximo 2 vehiculos por hora).');
        }
    } else {
        flash('error', 'Completa cliente, servicios (cantidad), fecha y horario.');
    }
    header('Location: appointments.php');
    exit;
}

$services = $conn->query("
    SELECT id, name, duration_minutes, price,
           COALESCE(category_key, 'general') AS category_key,
           vehicle_tier
    FROM services
    WHERE is_active = 1
    ORDER BY COALESCE(sort_order, 0) ASC, name ASC
")->fetch_all(MYSQLI_ASSOC);

$byCat = [
    'tapiceria' => [],
    'lavado_tarifa_regular' => [],
    'lavado_precio_efectivo' => [],
];
foreach ($services as $row) {
    $k = $row['category_key'] ?? 'general';
    if (isset($byCat[$k])) {
        $byCat[$k][] = $row;
    }
}
$bookingCategoryLabels = [
    'tapiceria' => 'Tapicería combo premium',
    'lavado_tarifa_regular' => 'Lavado Premium · tarifa regular',
    'lavado_precio_efectivo' => 'Lavado Premium · efectivo / SINPE',
];

$where = '';
if ($currentRole === 'cliente') {
    $where = 'WHERE a.client_id = ' . $currentUserId;
}

$appointments = $conn->query("
    SELECT a.id, a.start_datetime, a.end_datetime, a.status, a.notes, a.custom_amount,
           c.full_name AS client_name, s.full_name AS staff_name,
           sv.name AS service_name, sv.price AS service_price
    FROM appointments a
    JOIN users c ON c.id = a.client_id
    JOIN users s ON s.id = a.staff_id
    JOIN services sv ON sv.id = a.service_id
    $where
    ORDER BY a.start_datetime DESC
    LIMIT 80
")->fetch_all(MYSQLI_ASSOC);

require 'includes/header.php';
?>
<section class="grid grid-2 appointments-page">
    <article class="card">
        <h3>Nueva reserva</h3>
        <p class="muted">Agrega cantidad por servicio (puedes repetir). El total y la duración se calculan solos.</p>
        <form method="post" id="internalAppointmentForm" class="appointments-form">
            <?php if ($currentRole !== 'cliente'): ?>
                <div class="form-group-full client-fields-block">
                    <label>Datos del cliente</label>
                    <p class="muted small">Si ya existe, lo detectamos por <strong>nombre</strong>, <strong>email</strong> o <strong>celular</strong>. Si no, se crea al guardar.</p>
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label>Nombre completo</label>
                            <input type="text" name="client_full_name" id="client_full_name" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="client_email" id="client_email" placeholder="correo@ejemplo.com">
                        </div>
                        <div class="form-group">
                            <label>Teléfono / WhatsApp</label>
                            <input type="tel" name="client_phone" id="client_phone" placeholder="8888-8888">
                        </div>
                    </div>
                    <p id="client_match_hint" class="client-match-hint muted" aria-live="polite"></p>
                </div>
            <?php else: ?>
                <input type="hidden" name="client_id" value="<?= $currentUserId ?>">
            <?php endif; ?>

            <p class="muted small">El colaborador se asigna automaticamente en orden de turno.</p>

            <label class="form-group-full">Servicios y cantidad</label>
            <div class="booking-services-panel internal-services-panel">
                <?php foreach ($bookingCategoryLabels as $catKey => $catLabel): ?>
                    <?php if (count($byCat[$catKey]) === 0) continue; ?>
                    <div class="booking-service-category">
                        <h4><?= e($catLabel) ?></h4>
                        <div class="booking-service-list">
                            <?php foreach ($byCat[$catKey] as $service): ?>
                                <div class="internal-service-item">
                                    <span class="booking-service-text">
                                        <strong><?= e(cronos_vehicle_tier_label($service['vehicle_tier'] ?? '')) ?></strong>
                                        <span><?= e($service['name']) ?></span>
                                        <em><?= (int) $service['duration_minutes'] ?> min · ₡<?= number_format((float) $service['price'], 0, ',', '.') ?> c/u</em>
                                    </span>
                                    <div class="service-qty-controls">
                                        <button type="button" class="qty-btn internal-qty-minus" aria-label="Menos">−</button>
                                        <input
                                            type="number"
                                            class="internal-service-qty-input"
                                            name="service_qty[<?= (int) $service['id'] ?>]"
                                            value="0"
                                            min="0"
                                            max="20"
                                            data-price="<?= (float) $service['price'] ?>"
                                            data-duration="<?= (int) $service['duration_minutes'] ?>"
                                            data-label="<?= e($service['name']) ?>"
                                        >
                                        <button type="button" class="qty-btn internal-qty-plus" aria-label="Más">+</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="internalTotalBox" class="booking-total-box">Agrega al menos un servicio con +</div>

            <label>Fecha</label>
            <input type="date" name="selected_date" id="internal_booking_date" min="<?= date('Y-m-d') ?>" required>

            <label>Horarios disponibles</label>
            <div id="internal_slot_status" class="slot-status-text">Selecciona servicios y fecha para ver horarios disponibles.</div>
            <div id="internal_available_slots" class="slots-wrap"></div>
            <input type="hidden" name="selected_time" id="internal_selected_time" required>
            <input type="hidden" name="start_datetime" id="internal_start_datetime">

            <label>Notas</label>
            <textarea name="notes" rows="3" placeholder="Ej. Toyota RAV4 gris, cliente prefiere secado extra..."></textarea>
            <button type="submit">Crear reserva</button>
        </form>
    </article>

    <article class="card appointments-list-card">
        <div class="appointments-list-head">
            <h3>Últimas reservas</h3>
            <span class="muted"><?= count($appointments) ?> registro(s)</span>
        </div>
        <?php if ($appointments === []): ?>
            <p class="muted appointments-empty">Aún no hay reservas para mostrar.</p>
        <?php else: ?>
            <div class="appointments-list">
                <?php foreach ($appointments as $appt): ?>
                    <?php
                    $amount = appointmentDisplayAmount(
                        $appt['custom_amount'] !== null ? (float) $appt['custom_amount'] : null,
                        (float) $appt['service_price']
                    );
                    $servicesText = appointmentServicesSummary($appt['notes'] ?? null, $appt['service_name']);
                    $startFmt = date('d/m/Y H:i', strtotime($appt['start_datetime']));
                    $endFmt = date('H:i', strtotime($appt['end_datetime']));
                    $statusClass = appointmentStatusClass($appt['status']);
                    $clientNotes = '';
                    if (!empty($appt['notes']) && str_contains($appt['notes'], "\n")) {
                        $clientNotes = trim(substr($appt['notes'], strpos($appt['notes'], "\n") + 1));
                    }
                    ?>
                    <article class="appointment-row-card">
                        <div class="appointment-row-top">
                            <div>
                                <span class="appointment-row-id">#<?= (int) $appt['id'] ?></span>
                                <strong class="appointment-row-datetime"><?= e($startFmt) ?> – <?= e($endFmt) ?></strong>
                            </div>
                            <span class="status-pill <?= e($statusClass) ?>"><?= e(ucfirst($appt['status'])) ?></span>
                        </div>
                        <p class="appointment-row-client"><?= e($appt['client_name']) ?></p>
                        <p class="appointment-row-services"><?= e($servicesText) ?></p>
                        <div class="appointment-row-meta">
                            <span><strong>Técnico:</strong> <?= e($appt['staff_name']) ?></span>
                            <span class="appointment-row-amount">₡<?= number_format($amount, 0, ',', '.') ?></span>
                        </div>
                        <?php if ($clientNotes !== ''): ?>
                            <p class="appointment-row-notes muted"><?= e($clientNotes) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>
<?php require 'includes/footer.php'; ?>
