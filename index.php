<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/** @var mysqli $conn */

/**
 * Etiquetas de tamaño según flyers 2026.
 */
function cronos_vehicle_tier_label(?string $tier): string
{
    return match ($tier) {
        'sedan' => 'Sedán',
        'suv_5' => 'SUV 5 puestos',
        'suv_xl' => 'SUV XL / 7',
        default => $tier ?: '—',
    };
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $serviceIds = parseServiceIdsFromBookingRequest((array) ($_POST['service_qty'] ?? []));
    $selectedDate = $_POST['selected_date'] ?? '';
    $selectedTime = $_POST['selected_time'] ?? '';
    $start = trim($_POST['start_datetime'] ?? '');
    if ($start === '' && $selectedDate !== '' && $selectedTime !== '') {
        $start = $selectedDate . ' ' . $selectedTime . ':00';
    }
    $notes = trim($_POST['notes'] ?? '');

    if ($fullName === '' || ($email === '' && $phone === '') || $serviceIds === [] || $start === '') {
        flash('error', 'Indica nombre y al menos email o telefono, y selecciona servicios y horario.');
        header('Location: index.php');
        exit;
    }

    $clientId = findOrCreateClient($conn, $fullName, $email, $phone);
    if ($clientId === null) {
        flash('error', 'No se pudo registrar o identificar al cliente.');
        header('Location: index.php');
        exit;
    }

    $bookingCalc = computeBookingFromServiceIds($conn, $serviceIds);
    if ($bookingCalc === null) {
        flash('error', 'Uno o mas servicios ya no estan disponibles.');
        header('Location: index.php');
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

    $createdBy = $clientId;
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
            $createdBy
        ): bool {
            if ($customAmount !== null) {
                $apptStmt = $conn->prepare("
                    INSERT INTO appointments (client_id, staff_id, service_id, custom_amount, start_datetime, end_datetime, status, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, 'pendiente', ?, ?)
                ");
                $apptStmt->bind_param('iiidsssi', $clientId, $staffId, $serviceId, $customAmount, $startSql, $endSql, $notes, $createdBy);
            } else {
                $apptStmt = $conn->prepare("
                    INSERT INTO appointments (client_id, staff_id, service_id, start_datetime, end_datetime, status, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, 'pendiente', ?, ?)
                ");
                $apptStmt->bind_param('iiisssi', $clientId, $staffId, $serviceId, $startSql, $endSql, $notes, $createdBy);
            }

            return $apptStmt->execute();
        }
    );

    if ($saved) {
        $_SESSION['booking_success'] = [
            'full_name' => $fullName,
            'date' => $startObj->format('d/m/Y'),
            'time' => $startObj->format('H:i'),
            'services' => implode(', ', $bookingCalc['names']),
            'total' => $totalPrice,
            'duration' => $duration,
        ];
    } else {
        flash('error', 'Ese horario ya no esta disponible (maximo 2 citas a la misma hora). Elige otro horario.');
    }
    header('Location: index.php');
    exit;
}

$bookingSuccess = $_SESSION['booking_success'] ?? null;
unset($_SESSION['booking_success']);

$services = $conn->query("
    SELECT id, name, duration_minutes, price,
           COALESCE(category_key, 'general') AS category_key,
           vehicle_tier,
           reference_price,
           COALESCE(sort_order, 0) AS sort_order
    FROM services
    WHERE is_active = 1
    ORDER BY sort_order ASC, vehicle_tier ASC, name ASC
")->fetch_all(MYSQLI_ASSOC);

$bookingCategoryLabels = beautyServiceCategories();
$byCat = [];
foreach ($bookingCategoryLabels as $key => $label) {
    $byCat[$key] = [];
}
foreach ($services as $row) {
    $k = (string) ($row['category_key'] ?? 'general');
    if (!isset($byCat[$k])) {
        $byCat[$k] = [];
        $bookingCategoryLabels[$k] = $k;
    }
    $byCat[$k][] = $row;
}

function beautyServiceImage(string $name, string $category): string
{
    $key = mb_strtolower(trim($name));
    $map = [
        'manicure clásico' => 'manicure-clasico.jpg',
        'manicure en gel' => 'manicure-gel.jpg',
        'pedicure spa' => 'pedicure-spa.jpg',
        'corte dama' => 'corte-dama.jpg',
        'corte caballero' => 'corte-caballero.jpg',
        'brushing y peinado' => 'brushing.jpg',
        'tinte completo' => 'tinte.jpg',
        'diseño de cejas' => 'cejas.jpg',
        'lifting de pestañas' => 'pestanas.jpg',
        'limpieza facial' => 'limpieza-facial.jpg',
        'hidratación facial' => 'hidratacion-facial.jpg',
        'masaje relajante' => 'masaje.jpg',
    ];
    $file = $map[$key] ?? match ($category) {
        'cabello' => 'corte-dama.jpg',
        'cejas' => 'cejas.jpg',
        'facial' => 'limpieza-facial.jpg',
        'bienestar' => 'masaje.jpg',
        default => 'manicure-clasico.jpg',
    };
    return appUrl('assets/img/services/' . $file);
}

$pageTitle = 'Beauty Secrets — Reservas';
require 'includes/header.php';
?>
<section class="hero cronos-hero">
    <div class="hero-content">
        <p class="hero-kicker">Salón de belleza · Reservas</p>
        <h2>Tu cita, con el tiempo y el cuidado que mereces.</h2>
        <p>Elige el servicio, el día y la hora. El equipo confirma los detalles por WhatsApp.</p>
    </div>
</section>

<?php foreach ($bookingCategoryLabels as $catKey => $catLabel): ?>
    <?php if (count($byCat[$catKey]) === 0) continue; ?>
    <section class="cronos-section">
        <h2 class="section-title"><?= e($catLabel) ?></h2>
        <div class="price-grid cronos-cards">
            <?php foreach ($byCat[$catKey] as $s): ?>
                <article class="price-card service-photo-card">
                    <img src="<?= e(beautyServiceImage((string) $s['name'], (string) ($s['category_key'] ?? 'general'))) ?>" alt="<?= e($s['name']) ?>">
                    <div class="service-photo-body">
                        <div class="price-card-tier"><?= e($s['name']) ?></div>
                        <p class="price-card-label"><?= (int) $s['duration_minutes'] ?> min</p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>

<button type="button" class="booking-fab modal-trigger" data-modal-target="bookingModal">Agendar cita</button>

<div id="bookingModal" class="modal-overlay modal-booking-overlay" aria-hidden="true">
    <div class="modal-card modal-booking">
        <button class="modal-close modal-close-dark" type="button" data-modal-close="bookingModal" aria-label="Cerrar">×</button>
        <h3>Agendar tu cita</h3>
        <p class="modal-booking-lead">Indica cantidad con +/−. Nombre y al menos email o celular. Hasta 2 citas por horario; la estilista se asigna sola.</p>
        <form method="post" class="grid grid-2 booking-form" id="clientBookingForm">
            <div class="form-group">
                <label>Nombre completo</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="booking_email" placeholder="correo@ejemplo.com">
            </div>
            <div class="form-group">
                <label>Teléfono / WhatsApp</label>
                <input type="tel" name="phone" id="booking_phone" placeholder="8888-8888">
            </div>
            <p class="form-group-full muted small">Nombre obligatorio y al menos email o telefono.</p>
            <div class="form-group form-group-full booking-services-group">
                <label>Servicios y cantidad</label>
                <div class="booking-services-panel" id="bookingServicesPanel">
                    <?php $accordionIndex = 0; ?>
                    <?php foreach ($bookingCategoryLabels as $catKey => $catLabel): ?>
                        <?php if (count($byCat[$catKey]) === 0) continue; ?>
                        <?php $accordionOpen = $accordionIndex === 0; $accordionIndex++; ?>
                        <div class="booking-service-category<?= $accordionOpen ? ' is-open' : '' ?>">
                            <button type="button" class="booking-accordion-toggle" aria-expanded="<?= $accordionOpen ? 'true' : 'false' ?>">
                                <span><?= e($catLabel) ?></span>
                                <span class="booking-accordion-icon" aria-hidden="true"></span>
                            </button>
                            <div class="booking-service-list">
                                <?php foreach ($byCat[$catKey] as $service): ?>
                                    <div class="booking-service-item" data-service-id="<?= (int) $service['id'] ?>">
                                        <span class="booking-service-text">
                                            <strong><?= e($service['name']) ?></strong>
                                            <span><?= e($catLabel) ?></span>
                                            <em><?= (int) $service['duration_minutes'] ?> min · ₡<?= number_format((float) $service['price'], 0, ',', '.') ?> c/u</em>
                                        </span>
                                        <div class="service-qty-controls">
                                            <button type="button" class="qty-btn booking-qty-minus" aria-label="Menos">−</button>
                                            <input
                                                type="number"
                                                class="service-qty-input"
                                                name="service_qty[<?= (int) $service['id'] ?>]"
                                                value="0"
                                                min="0"
                                                max="20"
                                                data-price="<?= (float) $service['price'] ?>"
                                                data-duration="<?= (int) $service['duration_minutes'] ?>"
                                                data-label="<?= e($service['name']) ?>"
                                            >
                                            <button type="button" class="qty-btn booking-qty-plus" aria-label="Más">+</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="bookingTotalBox" class="booking-total-box">
                    <span>Selecciona al menos un servicio</span>
                </div>
            </div>
            <div class="form-group">
                <label>Fecha</label>
                <input type="date" name="selected_date" id="booking_date" min="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group form-group-full">
                <label>Horarios disponibles</label>
                <div id="slotStatus" class="slot-status-text">Selecciona servicios y fecha para ver horarios disponibles.</div>
                <div id="availableSlots" class="slots-wrap"></div>
                <input type="hidden" name="selected_time" id="selected_time" required>
                <input type="hidden" name="start_datetime" id="start_datetime">
            </div>
            <div class="form-group form-group-full notes-group">
                <label>Notas para tu cita</label>
                <textarea name="notes" rows="3" placeholder="Ej. alergia a acetona, cabello largo, prefiero un tono natural"></textarea>
            </div>
            <div class="form-group form-group-full">
                <button type="submit" class="btn-accent">Confirmar reserva</button>
            </div>
        </form>
    </div>
</div>

<div id="bookingSuccessModal" class="modal-overlay modal-booking-overlay" aria-hidden="true" data-auto-open="<?= $bookingSuccess ? '1' : '0' ?>">
    <div class="modal-card modal-booking success-modal">
        <button class="modal-close modal-close-dark" type="button" data-modal-close="bookingSuccessModal" aria-label="Cerrar">×</button>
        <div class="success-badge">Agenda lista</div>
        <h3>Reserva registrada</h3>
        <p class="muted">Te contactamos por WhatsApp para confirmar y coordinar llegada.</p>
        <?php if ($bookingSuccess): ?>
            <div class="success-details">
                <p><strong>Cliente:</strong> <?= e($bookingSuccess['full_name']) ?></p>
                <p><strong>Fecha:</strong> <?= e($bookingSuccess['date']) ?></p>
                <p><strong>Hora:</strong> <?= e($bookingSuccess['time']) ?></p>
                <?php if (!empty($bookingSuccess['services'])): ?>
                    <p><strong>Servicios:</strong> <?= e($bookingSuccess['services']) ?></p>
                <?php endif; ?>
                <?php if (isset($bookingSuccess['total'])): ?>
                    <p><strong>Total estimado:</strong> ₡<?= number_format((float) $bookingSuccess['total'], 0, ',', '.') ?></p>
                <?php endif; ?>
                <?php if (!empty($bookingSuccess['duration'])): ?>
                    <p><strong>Duración estimada:</strong> <?= (int) $bookingSuccess['duration'] ?> min</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <button type="button" class="btn-accent" data-modal-close="bookingSuccessModal">Entendido</button>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
