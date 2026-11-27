<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/staff_attendance_lib.php';

requireLogin();
requireModuleAccess('staff_attendance');

$currentUserId = (int) ($_SESSION['user']['id'] ?? 0);
$view = trim((string) ($_GET['view'] ?? 'daily'));
if (!in_array($view, ['daily', 'employees', 'report'], true)) {
    $view = 'daily';
}

$workDate = trim((string) ($_GET['date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
    $workDate = date('Y-m-d');
}

$reportFrom = trim((string) ($_GET['from'] ?? date('Y-m-01')));
$reportTo = trim((string) ($_GET['to'] ?? date('Y-m-t')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportFrom)) {
    $reportFrom = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportTo)) {
    $reportTo = date('Y-m-t');
}
if (strtotime($reportTo) < strtotime($reportFrom)) {
    $reportTo = $reportFrom;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    $redirectView = trim((string) ($_POST['redirect_view'] ?? $view));
    if (!in_array($redirectView, ['daily', 'employees', 'report'], true)) {
        $redirectView = 'daily';
    }

    if ($action === 'create_employee' || $action === 'update_employee') {
        $employeeId = $action === 'update_employee' ? (int) ($_POST['employee_id'] ?? 0) : 0;
        $result = staffEmployeeSave($conn, $_POST, $employeeId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Empleado guardado.' : ($result['error'] ?? 'Error.'));
        header('Location: staff_attendance.php?view=employees');
        exit;
    }

    if ($action === 'create_shift' || $action === 'update_shift') {
        $shiftId = $action === 'update_shift' ? (int) ($_POST['shift_id'] ?? 0) : 0;
        $result = staffShiftSave($conn, $_POST, $currentUserId, $shiftId);
        $date = trim((string) ($_POST['work_date'] ?? $workDate));
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Horario registrado.' : ($result['error'] ?? 'Error.'));
        header('Location: staff_attendance.php?view=daily&date=' . urlencode($date));
        exit;
    }

    if ($action === 'delete_shift') {
        $shiftId = (int) ($_POST['shift_id'] ?? 0);
        $date = trim((string) ($_POST['work_date'] ?? $workDate));
        if ($shiftId > 0) {
            $stmt = $conn->prepare('DELETE FROM employee_shifts WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $shiftId);
            $stmt->execute();
            flash('success', 'Registro eliminado.');
        }
        header('Location: staff_attendance.php?view=daily&date=' . urlencode($date));
        exit;
    }

    header('Location: staff_attendance.php?view=' . urlencode($redirectView));
    exit;
}

$activeEmployees = staffEmployeesList($conn, true);
$allEmployees = staffEmployeesList($conn, false);
$dailyShifts = staffShiftsByDate($conn, $workDate);
$reportData = $view === 'report' ? staffHoursReport($conn, $reportFrom, $reportTo) : ['rows' => [], 'summary' => []];

$editEmployeeId = (int) ($_GET['edit_employee'] ?? 0);
$editEmployee = null;
if ($editEmployeeId > 0) {
    foreach ($allEmployees as $emp) {
        if ((int) $emp['id'] === $editEmployeeId) {
            $editEmployee = $emp;
            break;
        }
    }
}

$editShiftId = (int) ($_GET['edit_shift'] ?? 0);
$editShift = null;
if ($editShiftId > 0) {
    $stmt = $conn->prepare('
        SELECT s.*, e.full_name AS employee_name
        FROM employee_shifts s
        INNER JOIN employees e ON e.id = s.employee_id
        WHERE s.id = ?
        LIMIT 1
    ');
    $stmt->bind_param('i', $editShiftId);
    $stmt->execute();
    $editShift = $stmt->get_result()->fetch_assoc() ?: null;
}

$dailyTotalMinutes = 0;
foreach ($dailyShifts as $shift) {
    if ($shift['minutes'] !== null) {
        $dailyTotalMinutes += (int) $shift['minutes'];
    }
}

$reportTotalMinutes = 0;
foreach ($reportData['summary'] as $sum) {
    $reportTotalMinutes += (int) $sum['total_minutes'];
}

$pageTitle = 'Personal — Cronos Plaza';
require 'includes/header.php';
?>
<section class="card staff-attendance-head">
    <h2>Control de personal</h2>
    <p class="muted">Registro diario de entrada y salida, empleados y reporte de horas.</p>
    <nav class="staff-attendance-tabs" aria-label="Secciones personal">
        <a href="staff_attendance.php?view=daily&amp;date=<?= urlencode($workDate) ?>" class="staff-tab<?= $view === 'daily' ? ' is-active' : '' ?>">Registro del dia</a>
        <a href="staff_attendance.php?view=employees" class="staff-tab<?= $view === 'employees' ? ' is-active' : '' ?>">Empleados</a>
        <a href="staff_attendance.php?view=report&amp;from=<?= urlencode($reportFrom) ?>&amp;to=<?= urlencode($reportTo) ?>" class="staff-tab<?= $view === 'report' ? ' is-active' : '' ?>">Reporte de horas</a>
    </nav>
</section>

<?php if ($view === 'daily'): ?>
<section class="grid grid-2">
    <article class="card">
        <h3>Registrar jornada — <?= e(date('d/m/Y', strtotime($workDate))) ?></h3>
        <form method="post" class="staff-shift-form">
            <input type="hidden" name="action" value="<?= $editShift ? 'update_shift' : 'create_shift' ?>">
            <?php if ($editShift): ?>
            <input type="hidden" name="shift_id" value="<?= (int) $editShift['id'] ?>">
            <?php endif; ?>
            <label>Fecha</label>
            <input type="date" name="work_date" value="<?= e($editShift['work_date'] ?? $workDate) ?>" required>
            <label>Empleado</label>
            <select name="employee_id" required>
                <option value="">Selecciona...</option>
                <?php foreach ($activeEmployees as $emp): ?>
                <option value="<?= (int) $emp['id'] ?>" <?= (int) ($editShift['employee_id'] ?? 0) === (int) $emp['id'] ? 'selected' : '' ?>>
                    <?= e($emp['full_name']) ?><?= ($emp['role_title'] ?? '') !== '' ? ' · ' . e($emp['role_title']) : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if ($activeEmployees === []): ?>
            <p class="muted small">Primero crea empleados en la pestaña <a href="staff_attendance.php?view=employees">Empleados</a>.</p>
            <?php endif; ?>
            <div class="grid grid-2">
                <div>
                    <label>Hora entrada</label>
                    <input type="time" name="clock_in" value="<?= e(isset($editShift['clock_in']) ? substr((string) $editShift['clock_in'], 0, 5) : '') ?>" required>
                </div>
                <div>
                    <label>Hora salida</label>
                    <input type="time" name="clock_out" value="<?= e(!empty($editShift['clock_out']) ? substr((string) $editShift['clock_out'], 0, 5) : '') ?>">
                </div>
            </div>
            <label>Notas (opcional)</label>
            <input type="text" name="notes" value="<?= e($editShift['notes'] ?? '') ?>" placeholder="Ej. Cubrio turno extra">
            <button type="submit" class="btn-accent"><?= $editShift ? 'Actualizar registro' : 'Guardar registro' ?></button>
            <?php if ($editShift): ?>
            <a href="staff_attendance.php?view=daily&amp;date=<?= urlencode($workDate) ?>" class="btn-link">Cancelar edicion</a>
            <?php endif; ?>
        </form>
    </article>
    <article class="card">
        <h3>Consultar otro dia</h3>
        <form method="get" class="staff-date-filter">
            <input type="hidden" name="view" value="daily">
            <label>Fecha</label>
            <input type="date" name="date" value="<?= e($workDate) ?>" required>
            <button type="submit" class="btn-accent">Ver dia</button>
        </form>
        <p class="muted">Total del dia: <strong><?= e(staffFormatMinutes($dailyTotalMinutes)) ?></strong>
            · <?= count($dailyShifts) ?> registro<?= count($dailyShifts) === 1 ? '' : 's' ?></p>
    </article>
</section>

<section class="card">
    <h3>Jornadas del <?= e(date('d/m/Y', strtotime($workDate))) ?></h3>
    <?php if ($dailyShifts === []): ?>
    <p class="muted">Sin registros para esta fecha.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="services-table staff-shifts-table">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>Entrada</th>
                    <th>Salida</th>
                    <th>Horas</th>
                    <th>Notas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dailyShifts as $shift): ?>
                <tr>
                    <td data-label="Empleado">
                        <?= e($shift['employee_name']) ?>
                        <?php if (trim((string) ($shift['role_title'] ?? '')) !== ''): ?>
                        <span class="muted small"> · <?= e($shift['role_title']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Entrada"><?= e(substr((string) $shift['clock_in'], 0, 5)) ?></td>
                    <td data-label="Salida"><?= !empty($shift['clock_out']) ? e(substr((string) $shift['clock_out'], 0, 5)) : '—' ?></td>
                    <td data-label="Horas"><?= e($shift['hours_label']) ?></td>
                    <td data-label="Notas"><?= e($shift['notes'] ?: '—') ?></td>
                    <td data-label="Acciones" class="staff-actions-cell">
                        <a href="staff_attendance.php?view=daily&amp;date=<?= urlencode($workDate) ?>&amp;edit_shift=<?= (int) $shift['id'] ?>" class="btn-link">Editar</a>
                        <form method="post" class="staff-inline-form" onsubmit="return confirm('¿Eliminar este registro?');">
                            <input type="hidden" name="action" value="delete_shift">
                            <input type="hidden" name="shift_id" value="<?= (int) $shift['id'] ?>">
                            <input type="hidden" name="work_date" value="<?= e($workDate) ?>">
                            <button type="submit" class="btn-link staff-link-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php elseif ($view === 'employees'): ?>
<section class="grid grid-2">
    <article class="card">
        <h3><?= $editEmployee ? 'Editar empleado' : 'Nuevo empleado' ?></h3>
        <form method="post">
            <input type="hidden" name="action" value="<?= $editEmployee ? 'update_employee' : 'create_employee' ?>">
            <?php if ($editEmployee): ?>
            <input type="hidden" name="employee_id" value="<?= (int) $editEmployee['id'] ?>">
            <?php endif; ?>
            <label>Nombre completo</label>
            <input type="text" name="full_name" value="<?= e($editEmployee['full_name'] ?? '') ?>" required>
            <label>Telefono</label>
            <input type="tel" name="phone" value="<?= e($editEmployee['phone'] ?? '') ?>">
            <label>Puesto / rol</label>
            <input type="text" name="role_title" value="<?= e($editEmployee['role_title'] ?? '') ?>" placeholder="Ej. Lavador, Recepcion">
            <label>Notas</label>
            <textarea name="notes" rows="2"><?= e($editEmployee['notes'] ?? '') ?></textarea>
            <?php if ($editEmployee): ?>
            <label class="staff-check-inline">
                <input type="checkbox" name="is_active" value="1" <?= !empty($editEmployee['is_active']) ? 'checked' : '' ?>>
                Empleado activo
            </label>
            <?php endif; ?>
            <button type="submit" class="btn-accent"><?= $editEmployee ? 'Guardar cambios' : 'Crear empleado' ?></button>
            <?php if ($editEmployee): ?>
            <a href="staff_attendance.php?view=employees" class="btn-link">Cancelar</a>
            <?php endif; ?>
        </form>
    </article>
    <article class="card">
        <h3>Resumen</h3>
        <p>Activos: <strong><?= count(array_filter($allEmployees, static fn($e) => !empty($e['is_active']))) ?></strong></p>
        <p>Inactivos: <strong><?= count(array_filter($allEmployees, static fn($e) => empty($e['is_active']))) ?></strong></p>
    </article>
</section>

<section class="card">
    <h3>Listado de empleados</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Telefono</th>
                    <th>Puesto</th>
                    <th>Estado</th>
                    <th>Accion</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allEmployees as $emp): ?>
                <tr>
                    <td data-label="Nombre"><?= e($emp['full_name']) ?></td>
                    <td data-label="Telefono"><?= e($emp['phone'] ?: '—') ?></td>
                    <td data-label="Puesto"><?= e($emp['role_title'] ?: '—') ?></td>
                    <td data-label="Estado"><?= !empty($emp['is_active']) ? 'Activo' : 'Inactivo' ?></td>
                    <td data-label="Accion">
                        <a href="staff_attendance.php?view=employees&amp;edit_employee=<?= (int) $emp['id'] ?>" class="btn-link">Editar</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($allEmployees === []): ?>
                <tr><td colspan="5" class="muted">Sin empleados registrados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php else: ?>
<section class="card">
    <h3>Reporte de horas trabajadas</h3>
    <form method="get" class="grid grid-2 staff-report-filter">
        <input type="hidden" name="view" value="report">
        <div>
            <label>Desde</label>
            <input type="date" name="from" value="<?= e($reportFrom) ?>" required>
        </div>
        <div>
            <label>Hasta</label>
            <input type="date" name="to" value="<?= e($reportTo) ?>" required>
        </div>
        <div style="grid-column:1 / -1;">
            <button type="submit" class="btn-accent">Filtrar</button>
        </div>
    </form>
</section>

<section class="grid grid-2">
    <article class="card">
        <h3>Resumen por empleado</h3>
        <p class="muted">Total del periodo: <strong><?= e(staffFormatMinutes($reportTotalMinutes)) ?></strong></p>
        <?php if ($reportData['summary'] === []): ?>
        <p class="muted">Sin registros en el rango.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table class="services-table">
                <thead>
                    <tr>
                        <th>Empleado</th>
                        <th>Registros</th>
                        <th>Horas totales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportData['summary'] as $sum): ?>
                    <tr>
                        <td data-label="Empleado">
                            <?= e($sum['employee_name']) ?>
                            <?php if (trim((string) ($sum['role_title'] ?? '')) !== ''): ?>
                            <span class="muted small"> · <?= e($sum['role_title']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Registros"><?= (int) $sum['shift_count'] ?></td>
                        <td data-label="Horas totales"><?= e($sum['hours_label']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </article>
    <article class="card">
        <h3>Detalle por dia</h3>
        <?php if ($reportData['rows'] === []): ?>
        <p class="muted">Sin registros en el rango.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table class="services-table staff-shifts-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Empleado</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th>Horas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportData['rows'] as $row): ?>
                    <tr>
                        <td data-label="Fecha"><?= e(date('d/m/Y', strtotime((string) $row['work_date']))) ?></td>
                        <td data-label="Empleado"><?= e($row['employee_name']) ?></td>
                        <td data-label="Entrada"><?= e(substr((string) $row['clock_in'], 0, 5)) ?></td>
                        <td data-label="Salida"><?= !empty($row['clock_out']) ? e(substr((string) $row['clock_out'], 0, 5)) : '—' ?></td>
                        <td data-label="Horas"><?= e($row['hours_label']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </article>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
