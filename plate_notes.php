<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

requireLogin();
requireModuleAccess('plate_notes');

$today = date('Y-m-d');
$reportDate = plateNoteNormalizeDate((string) ($_GET['date'] ?? $today)) ?? $today;

/** Rango de fechas de los recordatorios (siempre desde hoy hacia adelante). */
$defaultTo = date('Y-m-d', strtotime('+30 days'));
$rangeFrom = plateNoteNormalizeDate((string) ($_POST['from'] ?? $_GET['from'] ?? $today)) ?? $today;
$rangeTo = plateNoteNormalizeDate((string) ($_POST['to'] ?? $_GET['to'] ?? $defaultTo)) ?? $defaultTo;
if ($rangeFrom < $today) {
    $rangeFrom = $today;
}
if ($rangeTo < $rangeFrom) {
    $rangeTo = $rangeFrom;
}

$rangeQuery = 'from=' . urlencode($rangeFrom) . '&to=' . urlencode($rangeTo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    $noteId = (int) ($_POST['note_id'] ?? 0);
    $redirectDate = plateNoteNormalizeDate((string) ($_POST['date'] ?? $reportDate)) ?? $today;

    if ($action === 'deactivate_note') {
        $result = plateNoteDeactivate($conn, $noteId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Nota desactivada.' : ($result['error'] ?? 'Error.'));
    } elseif ($action === 'reactivate_note') {
        $result = plateNoteReactivate($conn, $noteId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Nota reactivada.' : ($result['error'] ?? 'Error.'));
    }

    header('Location: plate_notes.php?date=' . urlencode($redirectDate) . '&' . $rangeQuery);
    exit;
}

$rangeNotes = plateNotesInRange($conn, $rangeFrom, $rangeTo);

if (($_GET['export'] ?? '') === 'excel') {
    $fileName = 'recordatorios_' . $rangeFrom . '_a_' . $rangeTo . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Cache-Control: no-store, no-cache');

    /** Evita que Excel interprete el texto de una nota como formula. */
    $csvSafe = static function (string $value): string {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'" . $value : $value;
    };

    $out = fopen('php://output', 'wb');
    // BOM + directiva sep para que Excel respete acentos y separador.
    fwrite($out, "\xEF\xBB\xBF" . "sep=;\r\n");
    fputcsv($out, [
        'Fecha a recordar',
        'Dias restantes',
        'Placa',
        'Cliente',
        'Telefono',
        'Vehiculo',
        'Nota',
        'Servicios',
        'Registrada el',
    ], ';');
    foreach ($rangeNotes as $note) {
        $daysLeft = (int) $note['days_left'];
        fputcsv($out, array_map($csvSafe, [
            date('d/m/Y', strtotime((string) $note['remind_on'])),
            $daysLeft === 0 ? 'Hoy' : (string) $daysLeft,
            (string) ($note['plate_display'] ?? ''),
            trim((string) ($note['client_name'] ?? '')),
            trim((string) ($note['client_phone'] ?? '')),
            trim((string) ($note['vehicle_label'] ?? '')),
            (string) $note['note'],
            plateNoteServicesLabel($note['services']),
            date('d/m/Y H:i', strtotime((string) $note['created_at'])),
        ]), ';');
    }
    fclose($out);
    exit;
}

$dayNotes = plateNotesCreatedOn($conn, $reportDate);
$dayInteractions = plateInteractionsOn($conn, $reportDate);
$upcoming = plateNotesUpcoming($conn);

$activity = [];
foreach ($dayNotes as $note) {
    $activity[] = [
        'at' => (string) $note['created_at'],
        'type' => 'nota',
        'type_label' => 'Nota con fecha',
        'plate' => (string) ($note['plate_display'] ?? ''),
        'client' => trim((string) ($note['client_name'] ?? '')),
        'phone' => trim((string) ($note['client_phone'] ?? '')),
        'vehicle' => trim((string) ($note['vehicle_label'] ?? '')),
        'detail' => (string) $note['note'],
        'remind_on' => (string) $note['remind_on'],
        'services' => plateNoteServicesLabel($note['services']),
        'is_active' => (bool) $note['is_active'],
    ];
}
foreach ($dayInteractions as $row) {
    $activity[] = [
        'at' => (string) $row['interaction_at'],
        'type' => 'interaccion',
        'type_label' => plateInteractionKindLabel((string) $row['kind']),
        'plate' => (string) ($row['plate_display'] ?? ''),
        'client' => trim((string) ($row['client_name'] ?? '')),
        'phone' => trim((string) ($row['client_phone'] ?? '')),
        'vehicle' => trim((string) ($row['vehicle_label'] ?? '')),
        'detail' => trim((string) ($row['notes'] ?? '')),
        'remind_on' => '',
        'services' => '',
        'is_active' => true,
    ];
}
usort($activity, static function (array $a, array $b): int {
    return strtotime($b['at']) <=> strtotime($a['at']);
});

$dueTodayCount = 0;
foreach ($upcoming as $note) {
    if ((string) $note['remind_on'] === $today) {
        $dueTodayCount++;
    }
}

$pageTitle = 'Notas y recordatorios — Cronos Plaza';
require 'includes/header.php';
?>
<section class="card">
    <h2>Notas y recordatorios</h2>
    <p class="muted">Personas que pidieron informacion o dejaron notas, con las fechas por recordar. Los recordatorios vencidos no se listan aqui.</p>
    <form method="get" class="notes-report-filter">
        <label for="notes_date">Actividad del dia</label>
        <input type="date" name="date" id="notes_date" value="<?= e($reportDate) ?>" max="<?= e($today) ?>" required>
        <input type="hidden" name="from" value="<?= e($rangeFrom) ?>">
        <input type="hidden" name="to" value="<?= e($rangeTo) ?>">
        <button type="submit" class="btn-accent">Ver dia</button>
        <?php if ($reportDate !== $today): ?>
            <a href="plate_notes.php?<?= $rangeQuery ?>" class="btn-link">Volver a hoy</a>
        <?php endif; ?>
    </form>
</section>

<section class="card">
    <h3>Rango de recordatorios</h3>
    <p class="muted small">Elige el periodo a futuro que quieras revisar o exportar.</p>
    <form method="get" class="notes-range-filter">
        <input type="hidden" name="date" value="<?= e($reportDate) ?>">
        <div class="notes-range-fields">
            <div>
                <label for="range_from">Desde</label>
                <input type="date" name="from" id="range_from" value="<?= e($rangeFrom) ?>" min="<?= e($today) ?>" required>
            </div>
            <div>
                <label for="range_to">Hasta</label>
                <input type="date" name="to" id="range_to" value="<?= e($rangeTo) ?>" min="<?= e($today) ?>" required>
            </div>
            <button type="submit" class="btn-accent">Aplicar rango</button>
            <button type="submit" name="export" value="excel" class="btn-accent">Exportar a Excel</button>
        </div>
    </form>
    <div class="notes-range-shortcuts">
        <span class="muted small">Atajos:</span>
        <?php
        $shortcuts = [
            '7 dias' => date('Y-m-d', strtotime('+7 days')),
            '30 dias' => date('Y-m-d', strtotime('+30 days')),
            '90 dias' => date('Y-m-d', strtotime('+90 days')),
            '1 anio' => date('Y-m-d', strtotime('+1 year')),
        ];
        foreach ($shortcuts as $label => $end):
        ?>
            <a href="plate_notes.php?date=<?= urlencode($reportDate) ?>&amp;from=<?= urlencode($today) ?>&amp;to=<?= urlencode($end) ?>"
               class="btn-link<?= ($rangeFrom === $today && $rangeTo === $end) ? ' is-active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="grid grid-2">
    <article class="card">
        <h3>Registros del <?= e(date('d/m/Y', strtotime($reportDate))) ?></h3>
        <p class="kpi"><?= count($activity) ?></p>
        <p class="muted small"><?= count($dayNotes) ?> nota<?= count($dayNotes) === 1 ? '' : 's' ?> con fecha · <?= count($dayInteractions) ?> interaccion<?= count($dayInteractions) === 1 ? '' : 'es' ?></p>
    </article>
    <article class="card">
        <h3>Recordatorios activos</h3>
        <p class="kpi"><?= count($upcoming) ?></p>
        <p class="muted small"><?= $dueTodayCount ?> para hoy · <?= max(0, count($upcoming) - $dueTodayCount) ?> a futuro</p>
    </article>
</section>

<section class="card">
    <h3>Actividad del <?= e(date('d/m/Y', strtotime($reportDate))) ?></h3>
    <?php if ($activity === []): ?>
        <p class="muted">Sin notas ni solicitudes de informacion registradas ese dia.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="services-table notes-table">
            <thead>
                <tr>
                    <th>Hora</th>
                    <th>Placa / cliente</th>
                    <th>Tipo</th>
                    <th>Detalle</th>
                    <th>Recordar el</th>
                    <th>Servicios</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activity as $row): ?>
                <tr>
                    <td data-label="Hora"><?= e(date('H:i', strtotime($row['at']))) ?></td>
                    <td data-label="Placa / cliente">
                        <a href="historial.php?placa=<?= urlencode($row['plate']) ?>" class="btn-link"><?= e($row['plate']) ?></a>
                        <?php if ($row['client'] !== ''): ?>
                            <span class="notes-client"><?= e($row['client']) ?></span>
                        <?php endif; ?>
                        <?php if ($row['phone'] !== ''): ?>
                            <span class="muted small"><?= e($row['phone']) ?></span>
                        <?php endif; ?>
                        <?php if ($row['client'] === '' && $row['vehicle'] !== ''): ?>
                            <span class="muted small"><?= e($row['vehicle']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Tipo">
                        <span class="notes-kind notes-kind-<?= e($row['type']) ?>"><?= e($row['type_label']) ?></span>
                    </td>
                    <td data-label="Detalle"><?= $row['detail'] !== '' ? e($row['detail']) : '<span class="muted">—</span>' ?></td>
                    <td data-label="Recordar el">
                        <?php if ($row['remind_on'] !== ''): ?>
                            <strong><?= e(date('d/m/Y', strtotime($row['remind_on']))) ?></strong>
                            <?php if (!$row['is_active']): ?><span class="muted small">desactivada</span><?php endif; ?>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Servicios"><?= $row['services'] !== '' ? e($row['services']) : '<span class="muted">—</span>' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="notes-section-head">
        <div>
            <h3>Recordatorios del <?= e(date('d/m/Y', strtotime($rangeFrom))) ?> al <?= e(date('d/m/Y', strtotime($rangeTo))) ?></h3>
            <p class="muted small"><?= count($rangeNotes) ?> recordatorio<?= count($rangeNotes) === 1 ? '' : 's' ?> en el rango · solo se pueden desactivar a partir de su fecha.</p>
        </div>
        <?php if ($rangeNotes !== []): ?>
        <a href="plate_notes.php?date=<?= urlencode($reportDate) ?>&amp;<?= $rangeQuery ?>&amp;export=excel" class="btn-accent btn-sm notes-export-btn">Exportar a Excel</a>
        <?php endif; ?>
    </div>
    <?php if ($rangeNotes === []): ?>
        <p class="muted">No hay recordatorios en este rango de fechas.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="services-table notes-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Placa / cliente</th>
                    <th>Nota</th>
                    <th>Servicios</th>
                    <th>Accion</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rangeNotes as $note): ?>
                <?php $daysLeft = (int) $note['days_left']; ?>
                <tr<?= $daysLeft === 0 ? ' class="notes-row-today"' : '' ?>>
                    <td data-label="Fecha">
                        <strong><?= e(date('d/m/Y', strtotime((string) $note['remind_on']))) ?></strong>
                        <span class="muted small">
                            <?= $daysLeft === 0 ? 'Es hoy' : 'En ' . $daysLeft . ' dia' . ($daysLeft === 1 ? '' : 's') ?>
                        </span>
                    </td>
                    <td data-label="Placa / cliente">
                        <a href="historial.php?placa=<?= urlencode((string) ($note['plate_display'] ?? '')) ?>" class="btn-link"><?= e((string) ($note['plate_display'] ?? '')) ?></a>
                        <?php if (trim((string) ($note['client_name'] ?? '')) !== ''): ?>
                            <span class="notes-client"><?= e((string) $note['client_name']) ?></span>
                        <?php endif; ?>
                        <?php if (trim((string) ($note['client_phone'] ?? '')) !== ''): ?>
                            <span class="muted small"><?= e((string) $note['client_phone']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Nota"><?= e((string) $note['note']) ?></td>
                    <td data-label="Servicios">
                        <?php $svcLabel = plateNoteServicesLabel($note['services']); ?>
                        <?= $svcLabel !== '' ? e($svcLabel) : '<span class="muted">—</span>' ?>
                    </td>
                    <td data-label="Accion">
                        <?php if (!empty($note['can_deactivate'])): ?>
                        <form method="post" class="service-toggle-form">
                            <input type="hidden" name="action" value="deactivate_note">
                            <input type="hidden" name="note_id" value="<?= (int) $note['id'] ?>">
                            <input type="hidden" name="date" value="<?= e($reportDate) ?>">
                            <input type="hidden" name="from" value="<?= e($rangeFrom) ?>">
                            <input type="hidden" name="to" value="<?= e($rangeTo) ?>">
                            <button type="submit" class="btn-link">Desactivar</button>
                        </form>
                        <?php else: ?>
                            <span class="muted small">Disponible el <?= e(date('d/m/Y', strtotime((string) $note['remind_on']))) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
