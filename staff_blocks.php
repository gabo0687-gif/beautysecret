<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('staff_blocks');

if (!isAdmin()) {
    flash('error', 'Solo administradores pueden gestionar bloqueos de agenda.');
    header('Location: dashboard.php');
    exit;
}

$currentUserId = (int) $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_day_blocks';

    if ($action === 'toggle_block') {
        $blockId = (int) ($_POST['block_id'] ?? 0);
        $newStatus = (int) ($_POST['new_status'] ?? 0);
        if ($blockId > 0) {
            $stmt = $conn->prepare("UPDATE staff_time_blocks SET is_active = ? WHERE id = ? LIMIT 1");
            $stmt->bind_param('ii', $newStatus, $blockId);
            $stmt->execute();
            flash('success', $newStatus === 1 ? 'Bloqueo activado.' : 'Bloqueo desactivado.');
        } else {
            flash('error', 'Bloqueo invalido.');
        }
        header('Location: staff_blocks.php');
        exit;
    }

    if ($action === 'create_hour_block') {
        $staffId = (int) ($_POST['staff_id'] ?? 0);
        $date = $_POST['date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        if ($staffId > 0 && $date !== '' && $startTime !== '' && $endTime !== '') {
            $start = $date . ' ' . $startTime . ':00';
            $end = $date . ' ' . $endTime . ':00';
            if (strtotime($end) > strtotime($start)) {
                $stmt = $conn->prepare("
                    INSERT INTO staff_time_blocks (staff_id, block_start, block_end, is_full_day, reason, is_active, created_by)
                    VALUES (?, ?, ?, 0, ?, 1, ?)
                ");
                $stmt->bind_param('isssi', $staffId, $start, $end, $reason, $currentUserId);
                $stmt->execute();
                flash('success', 'Bloqueo por horas creado.');
            } else {
                flash('error', 'La hora final debe ser mayor a la inicial.');
            }
        } else {
            flash('error', 'Completa los datos del bloqueo por horas.');
        }

        header('Location: staff_blocks.php');
        exit;
    }

    $staffId = (int) ($_POST['staff_id'] ?? 0);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($staffId > 0 && $startDate !== '' && $endDate !== '' && strtotime($endDate) >= strtotime($startDate)) {
        $cursor = strtotime($startDate);
        $finish = strtotime($endDate);
        $stmt = $conn->prepare("
            INSERT INTO staff_time_blocks (staff_id, block_start, block_end, is_full_day, reason, is_active, created_by)
            VALUES (?, ?, ?, 1, ?, 1, ?)
        ");
        while ($cursor <= $finish) {
            $day = date('Y-m-d', $cursor);
            $blockStart = $day . ' 00:00:00';
            $blockEnd = $day . ' 23:59:59';
            $stmt->bind_param('isssi', $staffId, $blockStart, $blockEnd, $reason, $currentUserId);
            $stmt->execute();
            $cursor = strtotime('+1 day', $cursor);
        }
        flash('success', 'Bloqueo por dias creado.');
    } else {
        flash('error', 'Completa correctamente rango de fechas.');
    }
    header('Location: staff_blocks.php');
    exit;
}

$staff = $conn->query("
    SELECT u.id, u.full_name
    FROM users u
    JOIN roles r ON r.id = u.role_id
    WHERE r.name = 'staff' AND u.is_active = 1
    ORDER BY u.full_name
")->fetch_all(MYSQLI_ASSOC);

$blocks = $conn->query("
    SELECT b.id, b.staff_id, b.block_start, b.block_end, b.is_full_day, b.reason, b.is_active, u.full_name AS staff_name
    FROM staff_time_blocks b
    JOIN users u ON u.id = b.staff_id
    ORDER BY b.block_start DESC
    LIMIT 200
")->fetch_all(MYSQLI_ASSOC);

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Bloquear dias (uno o varios)</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_day_blocks">
            <label>Staff</label>
            <select name="staff_id" required>
                <option value="">Selecciona staff...</option>
                <?php foreach ($staff as $person): ?>
                    <option value="<?= (int) $person['id'] ?>"><?= e($person['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Desde</label>
            <input type="date" name="start_date" required>
            <label>Hasta</label>
            <input type="date" name="end_date" required>
            <label>Motivo</label>
            <input type="text" name="reason" placeholder="Vacaciones, descanso, etc.">
            <button type="submit">Guardar bloqueo por dias</button>
        </form>
    </article>
    <article class="card">
        <h3>Bloquear horas (un dia)</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_hour_block">
            <label>Staff</label>
            <select name="staff_id" required>
                <option value="">Selecciona staff...</option>
                <?php foreach ($staff as $person): ?>
                    <option value="<?= (int) $person['id'] ?>"><?= e($person['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Fecha</label>
            <input type="date" name="date" required>
            <label>Hora inicio</label>
            <input type="time" name="start_time" required>
            <label>Hora fin</label>
            <input type="time" name="end_time" required>
            <label>Motivo</label>
            <input type="text" name="reason" placeholder="Capacitacion, cita medica, etc.">
            <button type="submit">Guardar bloqueo por horas</button>
        </form>
    </article>
</section>

<section class="card">
    <h3>Bloqueos registrados</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead>
                <tr>
                    <th>Staff</th><th>Inicio</th><th>Fin</th><th>Tipo</th><th>Motivo</th><th>Activo</th><th>Accion</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($blocks as $block): ?>
                    <?php $isActive = (int) $block['is_active'] === 1; ?>
                    <tr>
                        <td data-label="Staff"><?= e($block['staff_name']) ?></td>
                        <td data-label="Inicio"><?= e($block['block_start']) ?></td>
                        <td data-label="Fin"><?= e($block['block_end']) ?></td>
                        <td data-label="Tipo"><?= ((int) $block['is_full_day'] === 1) ? 'Dia completo' : 'Por horas' ?></td>
                        <td data-label="Motivo"><?= e((string) $block['reason']) ?></td>
                        <td data-label="Activo"><?= $isActive ? 'Si' : 'No' ?></td>
                        <td data-label="Accion">
                            <form method="post" class="service-toggle-form">
                                <input type="hidden" name="action" value="toggle_block">
                                <input type="hidden" name="block_id" value="<?= (int) $block['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $isActive ? 0 : 1 ?>">
                                <button type="submit"><?= $isActive ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
