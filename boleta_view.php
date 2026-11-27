<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Boleta no valida.');
    header('Location: historial.php');
    exit;
}

$ticket = boletaGet($conn, $id);
if (!$ticket) {
    flash('error', 'Boleta no encontrada.');
    header('Location: historial.php');
    exit;
}

$canManage = canManageBoletas();
$canEditBoleta = !in_array((string) ($ticket['status'] ?? ''), ['entregado', 'cancelado'], true);
$summaryOnly = !empty($_GET['resumen']);

if (!$summaryOnly && !canManageBoletas()) {
    header('Location: boleta_view.php?id=' . $id . '&resumen=1');
    exit;
}

$boletaStandaloneView = $summaryOnly;
$boletaStaffShareBar = $summaryOnly && (!empty($_GET['staff']) || canManageBoletas());
$showActions = $canEditBoleta && $canManage && !$summaryOnly;
$shareUrl = boletaPublicShareUrl($id);
$whatsappShareHref = boletaWhatsappShareHref(
    (string) ($ticket['client_phone'] ?? ''),
    'Hola ' . trim((string) ($ticket['client_full_name'] ?? '')) . ', su boleta de ingreso en Autolavado Cronos Plaza: ' . $shareUrl
);
$hasClientPhone = trim((string) ($ticket['client_phone'] ?? '')) !== '';
$pageTitle = 'Boleta ' . ($ticket['ticket_number'] ?? '') . ' — Cronos Plaza';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'checkout' && $showActions) {
        $data = $_POST;
        $data['checkout_photo'] = $_FILES['checkout_photo'] ?? null;
        if (!empty($_POST['sig_checkout_client']) && str_starts_with((string) $_POST['sig_checkout_client'], 'data:image')) {
            $data['sig_checkout_client'] = $_POST['sig_checkout_client'];
        }
        $result = boletaCheckout($conn, $id, $data, (int) ($_SESSION['user']['id'] ?? 0));
        if ($result['ok']) {
            flash('success', 'Entrega registrada.');
        } else {
            flash('error', $result['error'] ?? 'Error.');
        }
        header('Location: boleta_view.php?id=' . $id);
        exit;
    }
    if ($action === 'status' && $canManage) {
        $status = trim((string) ($_POST['status'] ?? ''));
        $allowed = ['ingreso', 'en_proceso', 'listo', 'entregado', 'cancelado'];
        if (in_array($status, $allowed, true)) {
            $stmt = $conn->prepare('UPDATE vehicle_intake_tickets SET status = ? WHERE id = ?');
            $stmt->bind_param('si', $status, $id);
            $stmt->execute();
            flash('success', 'Estado actualizado.');
        }
        header('Location: boleta_view.php?id=' . $id);
        exit;
    }
}

$ticket = boletaGet($conn, $id);
$services = $ticket['services'] ?? [];
$mediaItems = boletaCollectMedia($ticket);
$pageScript = $showActions ? 'assets/js/boleta_view.js' : null;

require 'includes/header.php';

function boletaFmtDt(?string $dt): string
{
    if ($dt === null || $dt === '') {
        return '—';
    }
    return date('d/m/Y H:i', strtotime($dt));
}
?>
<section class="boleta-print-wrap">
    <?php if ($boletaStaffShareBar): ?>
    <div class="boleta-staff-share-bar no-print">
        <p class="boleta-staff-share-lead">Compartir boleta con el cliente (el enlace abre solo la boleta, sin menus).</p>
        <div class="boleta-staff-share-actions">
            <a href="<?= e($whatsappShareHref) ?>" class="btn-accent btn-whatsapp-share btn-whatsapp-share-lg" target="_blank" rel="noopener noreferrer">
                Enviar al WhatsApp del cliente
            </a>
            <a href="historial.php?placa=<?= urlencode((string) $ticket['plate_display']) ?>" class="btn-secondary-historial">Volver al historial</a>
            <button type="button" class="btn-secondary-historial" data-copy-url="<?= e($shareUrl) ?>" id="boletaCopyShareLink">Copiar enlace</button>
        </div>
        <?php if (!$hasClientPhone): ?>
        <p class="muted small boleta-staff-share-hint">Sin telefono en la boleta: WhatsApp le pedira elegir el contacto del cliente.</p>
        <?php endif; ?>
    </div>
    <?php elseif (!$boletaStandaloneView): ?>
    <div class="boleta-print-toolbar no-print">
        <?php if ($canManage): ?>
        <a href="boletas.php" class="btn-secondary-historial">← Listado admin</a>
        <?php endif; ?>
        <a href="historial.php?placa=<?= urlencode((string) $ticket['plate_display']) ?>" class="btn-link">Historial placa</a>
        <a href="<?= e($whatsappShareHref) ?>" class="btn-accent btn-whatsapp-share" target="_blank" rel="noopener noreferrer">Enviar por WhatsApp</a>
        <button type="button" class="btn-secondary-historial" data-copy-url="<?= e($shareUrl) ?>" id="boletaCopyShareLink">Copiar enlace</button>
        <button type="button" class="btn-accent" onclick="window.print()">Imprimir</button>
    </div>
    <?php endif; ?>
    <article class="boleta-print-sheet card">
        <header class="boleta-print-header">
            <div>
                <p class="boleta-kicker">Auto Lavado Cronos Plaza</p>
                <h1>Boleta de Ingreso de Vehiculo</h1>
            </div>
            <div class="boleta-print-meta">
                <p><strong>Boleta No.</strong> <?= e($ticket['ticket_number']) ?></p>
                <p><strong>Fecha</strong> <?= e(boletaFmtDt($ticket['intake_datetime'])) ?></p>
                <p><strong>Hora ingreso</strong> <?= e(date('H:i', strtotime((string) $ticket['intake_datetime']))) ?></p>
                <p><strong>Hora est. entrega</strong> <?= e($ticket['estimated_delivery_datetime'] ? date('H:i', strtotime((string) $ticket['estimated_delivery_datetime'])) : '—') ?></p>
                <p><span class="boleta-status boleta-status-<?= e($ticket['status']) ?>"><?= e(boletaStatusLabel((string) $ticket['status'])) ?></span></p>
            </div>
        </header>

        <section class="boleta-print-block">
            <h2>1. Datos del cliente</h2>
            <dl class="boleta-dl">
                <dt>Nombre</dt><dd><?= e($ticket['client_full_name']) ?></dd>
                <dt>Telefono</dt><dd><?= e($ticket['client_phone'] ?: '—') ?></dd>
            </dl>
        </section>

        <section class="boleta-print-block">
            <h2>2. Datos del vehiculo</h2>
            <dl class="boleta-dl grid-2">
                <dt>Placa</dt><dd><?= e($ticket['plate_display']) ?></dd>
                <dt>Marca</dt><dd><?= e($ticket['vehicle_brand'] ?: '—') ?></dd>
                <dt>Modelo</dt><dd><?= e($ticket['vehicle_model'] ?: '—') ?></dd>
                <dt>Color</dt><dd><?= e($ticket['vehicle_color'] ?: '—') ?></dd>
                <dt>Tipo</dt><dd><?= e($ticket['vehicle_type'] ?: '—') ?></dd>
            </dl>
        </section>

        <section class="boleta-print-block">
            <h2>3. Servicio solicitado</h2>
            <ul class="boleta-svc-list">
                <?php
                $hasCheckedService = false;
                foreach ($services as $svc):
                    if (empty($svc['checked'])) {
                        continue;
                    }
                    $hasCheckedService = true;
                    $label = (string) ($svc['label'] ?? $svc['key'] ?? 'Servicio');
                    $priceNote = '';
                    $price = boletaServiceSelectedPrice($services, (string) ($svc['key'] ?? ''));
                    if ($price === null && isset($svc['price'])) {
                        $price = (float) $svc['price'];
                    }
                    if (($svc['key'] ?? '') === 'otro') {
                        $otherText = trim((string) ($ticket['service_other'] ?? ''));
                        if ($otherText !== '') {
                            $label = 'Otro: ' . $otherText;
                        }
                    }
                    if ($price !== null && $price > 0) {
                        $priceNote = ' — ₡' . number_format($price, 0, ',', '.');
                    }
                ?>
                <li class="is-checked">☑ <?= e($label) ?><?= $priceNote ?></li>
                <?php endforeach; ?>
                <?php if (!$hasCheckedService): ?>
                <li class="muted">Sin servicios registrados.</li>
                <?php endif; ?>
            </ul>
            <p><strong>Precio acordado:</strong> ₡<?= number_format((float) $ticket['agreed_price'], 0, ',', '.') ?>
                &nbsp;·&nbsp; <strong>Forma de pago:</strong> <?= e(strtoupper((string) $ticket['payment_method'])) ?></p>
            <p><strong>Aroma:</strong> <?= e(boletaAromaDisplayText($ticket)) ?>
                &nbsp;·&nbsp; <strong>Factura electronica:</strong> <?= !empty($ticket['wants_invoice']) ? 'Si' : 'No' ?></p>
        </section>

        <section class="boleta-print-block">
            <h2>4. Revision de ingreso</h2>
            <p><strong>Exterior:</strong> <?= ($ticket['exterior_status'] ?? '') === 'con_observaciones' ? 'Con observaciones' : 'Sin danos visibles' ?></p>
            <p><strong>Interior:</strong> <?= ($ticket['interior_status'] ?? '') === 'con_observaciones' ? 'Con observaciones' : 'Sin observaciones' ?></p>
            <p><strong>Registro fotografico / video:</strong> <?= !empty($ticket['media_recorded']) ? 'Si' : 'No' ?></p>
            <?php if (trim((string) ($ticket['preexisting_notes'] ?? '')) !== ''): ?>
            <p><strong>Observaciones:</strong><br><?= nl2br(e($ticket['preexisting_notes'])) ?></p>
            <?php endif; ?>
        </section>

        <section class="boleta-print-block">
            <h2>5. Objetos de valor</h2>
            <p><?= !empty($ticket['valuables_left']) ? 'Si: ' . e($ticket['valuables_detail'] ?: '—') : 'No se dejan objetos dentro del vehiculo' ?></p>
        </section>

        <section class="boleta-print-block boleta-legal">
            <h2>6. Condiciones del servicio</h2>
            <ul class="boleta-legal-list">
                <li>El cliente declara haber retirado o revisado sus objetos personales y de valor.</li>
                <li>El negocio no se responsabiliza por dinero, joyas, documentos, equipos electronicos u otros objetos dejados dentro del vehiculo.</li>
                <li>Todo dano preexistente visible se anota en esta boleta y, de ser posible, se documenta con fotos o video.</li>
                <li>El negocio no se responsabiliza por piezas flojas, quebradas, deterioradas, mal instaladas o en mal estado previo.</li>
                <li>El cliente debe revisar el vehiculo al momento de la entrega. Cualquier observacion debe hacerse antes de retirarlo del local.</li>
            </ul>
        </section>

        <section class="boleta-print-block">
            <h2>7. Firma del cliente — ingreso</h2>
            <p><strong>Recibido por:</strong> <?= e($ticket['received_by_name'] ?: '—') ?></p>
            <div class="boleta-sig-row">
                <div>
                    <p class="sig-label">Firma cliente (revision ingreso)</p>
                    <?php if (!empty($ticket['sig_intake_client'])): ?>
                    <img src="<?= e($ticket['sig_intake_client']) ?>" alt="Firma cliente ingreso" class="boleta-sig-img">
                    <?php else: ?><p class="muted">Sin firma</p><?php endif; ?>
                </div>
            </div>
        </section>

        <?php if ($mediaItems !== []): ?>
        <section class="boleta-print-block">
            <h2>Adjuntos</h2>
            <div class="boleta-attachments-gallery">
                <?php foreach ($mediaItems as $att): ?>
                    <?php if ($att['is_image']): ?>
                    <figure class="boleta-attachment-card">
                        <a href="<?= e($att['file_path']) ?>" target="_blank" rel="noopener" class="boleta-attachment-link" title="Ver imagen completa">
                            <img src="<?= e($att['file_path']) ?>" alt="<?= e(basename($att['file_path'])) ?>" class="boleta-attachment-img" loading="lazy">
                        </a>
                        <figcaption class="boleta-attachment-caption">
                            <span class="boleta-attachment-kind"><?= e(boletaAttachmentKindLabel($att['kind'])) ?></span>
                            <a href="<?= e($att['file_path']) ?>" target="_blank" rel="noopener" class="boleta-attachment-open">Abrir original</a>
                        </figcaption>
                    </figure>
                    <?php else: ?>
                    <div class="boleta-attachment-file">
                        <a href="<?= e($att['file_path']) ?>" target="_blank" rel="noopener">
                            <?= e(basename($att['file_path'])) ?> (<?= e(boletaAttachmentKindLabel($att['kind'])) ?>)
                        </a>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="boleta-print-block">
            <h2>Entrega del vehiculo</h2>
            <p><strong>Hora de salida:</strong> <?= e(boletaFmtDt($ticket['checkout_datetime'] ?? null)) ?></p>
            <div class="boleta-sig-row">
                <div>
                    <p class="sig-label">Firma cliente (entrega del vehiculo)</p>
                    <?php if (!empty($ticket['sig_checkout_client'])): ?>
                    <img src="<?= e($ticket['sig_checkout_client']) ?>" alt="Firma cliente entrega" class="boleta-sig-img">
                    <?php else: ?><p class="muted">Pendiente</p><?php endif; ?>
                </div>
            </div>
        </section>

        <?php if ($showActions): ?>
        <section class="boleta-print-block no-print">
            <h2>Acciones</h2>
            <?php if ($canManage): ?>
            <form method="post" class="inline-form" style="margin-bottom:16px">
                <input type="hidden" name="action" value="status">
                <label>Cambiar estado</label>
                <select name="status">
                    <?php foreach (['ingreso', 'en_proceso', 'listo', 'cancelado'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $ticket['status'] === $st ? 'selected' : '' ?>><?= e(boletaStatusLabel($st)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-secondary-historial">Actualizar</button>
            </form>
            <?php endif; ?>

            <h3>Registrar entrega</h3>
            <form method="post" enctype="multipart/form-data" id="boletaViewCheckout" class="grid grid-2">
                <input type="hidden" name="action" value="checkout">
                <div class="form-group"><label>Fecha salida</label><input type="date" name="checkout_date" value="<?= e(date('Y-m-d')) ?>" required></div>
                <div class="form-group"><label>Hora salida</label><input type="time" name="checkout_time" value="<?= e(date('H:i')) ?>" required></div>
                <div class="form-group">
                    <label for="checkout_view_agreed_price">Monto a cobrar (₡)</label>
                    <input type="number" name="agreed_price" id="checkout_view_agreed_price" min="0" step="1" value="<?= (int) round((float) $ticket['agreed_price']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="checkout_view_payment_method">Forma de pago</label>
                    <?= boletaPaymentMethodSelectHtml((string) ($ticket['payment_method'] ?? 'efectivo'), 'payment_method', 'checkout_view_payment_method') ?>
                </div>
                <div class="form-group form-group-full">
                    <label>Firma cliente (entrega del vehiculo)</label>
                    <canvas class="sig-pad" id="sigCheckoutClientView" width="320" height="120"></canvas>
                    <input type="hidden" name="sig_checkout_client" id="sig_checkout_client_field">
                </div>
                <div class="form-group form-group-full">
                    <label>Foto entrega (opcional)</label>
                    <input type="file" name="checkout_photo" accept="image/*,.pdf">
                </div>
                <div class="form-group-full">
                    <button type="submit" class="btn-accent">Confirmar entrega</button>
                </div>
            </form>
        </section>
        <?php endif; ?>

        <?php if (!empty($ticket['appointment_id'])): ?>
        <p class="muted small boleta-appt-ref">Reservacion #<?= (int) $ticket['appointment_id'] ?></p>
        <?php endif; ?>
    </article>
</section>

<?php if (!$boletaStandaloneView || $boletaStaffShareBar): ?>
<script>
(function () {
    const btn = document.getElementById('boletaCopyShareLink');
    if (!btn) return;
    btn.addEventListener('click', async () => {
        const url = btn.dataset.copyUrl || '';
        if (!url) return;
        try {
            await navigator.clipboard.writeText(url);
            btn.textContent = 'Enlace copiado';
            setTimeout(() => { btn.textContent = 'Copiar enlace'; }, 2000);
        } catch (e) {
            window.prompt('Copie el enlace de la boleta:', url);
        }
    });
})();
</script>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>