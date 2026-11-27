<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('services');

$categoryLabels = beautyServiceCategories();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_service';
    if ($action === 'toggle_service') {
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $newStatus = (int) ($_POST['new_status'] ?? 0);
        if ($serviceId > 0) {
            $stmt = $conn->prepare('UPDATE services SET is_active = ? WHERE id = ? LIMIT 1');
            $stmt->bind_param('ii', $newStatus, $serviceId);
            $stmt->execute();
            flash('success', $newStatus === 1 ? 'Servicio activado.' : 'Servicio desactivado.');
        } else {
            flash('error', 'Servicio invalido.');
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $duration = (int) ($_POST['duration_minutes'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0);
        $categoryKey = trim($_POST['category_key'] ?? 'general');
        $vehicleTier = trim($_POST['vehicle_tier'] ?? '');
        $referencePrice = $_POST['reference_price'] !== '' ? (float) $_POST['reference_price'] : null;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name !== '' && $duration > 0 && $price > 0) {
            $tier = $vehicleTier !== '' ? $vehicleTier : null;
            $refVal = ($referencePrice !== null && $referencePrice > 0) ? $referencePrice : null;
            $stmt = $conn->prepare('
                INSERT INTO services
                    (name, category_key, vehicle_tier, duration_minutes, price, reference_price, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $stmt->bind_param('sssiddi', $name, $categoryKey, $tier, $duration, $price, $refVal, $sortOrder);
            $stmt->execute();
            flash('success', 'Servicio guardado.');
        } else {
            flash('error', 'Completa todos los campos del servicio.');
        }
    }
    header('Location: services.php');
    exit;
}

$services = $conn->query('
    SELECT *
    FROM services
    ORDER BY COALESCE(sort_order, 0) ASC, id DESC
')->fetch_all(MYSQLI_ASSOC);

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Agregar servicio</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_service">
            <label>Nombre</label>
            <input type="text" name="name" required>
            <label>Categoría</label>
            <select name="category_key">
                <?php foreach ($categoryLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="vehicle_tier" value="">
            <label>Duración (minutos)</label>
            <input type="number" name="duration_minutes" min="5" required>
            <label>Precio (₡)</label>
            <input type="number" step="0.01" name="price" min="1" required>
            <label>Precio referencia (opcional, tarifa regular)</label>
            <input type="number" step="0.01" name="reference_price" min="0">
            <label>Orden en listado</label>
            <input type="number" name="sort_order" value="50">
            <button type="submit">Guardar servicio</button>
        </form>
    </article>
    <article class="card">
        <h3>Catálogo del salón</h3>
        <p class="muted">Estos servicios salen en la página de reservas. Los precios se pueden ajustar cuando quieras.</p>
        <div class="table-wrap">
            <table class="services-table">
                <thead>
                    <tr>
                        <th>Servicio</th>
                        <th>Categoría</th>
                        <th>Duración</th>
                        <th>Precio</th>
                        <th>Ref.</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service): ?>
                        <?php $isActive = (int) $service['is_active'] === 1; ?>
                        <tr>
                            <td data-label="Servicio"><?= e($service['name']) ?></td>
                            <td data-label="Categoría"><?= e($categoryLabels[$service['category_key'] ?? 'general'] ?? $service['category_key']) ?></td>
                            <td data-label="Duración"><?= (int) $service['duration_minutes'] ?> min</td>
                            <td data-label="Precio">₡<?= number_format((float) $service['price'], 0, ',', '.') ?></td>
                            <td data-label="Ref."><?= $service['reference_price'] !== null ? '₡' . number_format((float) $service['reference_price'], 0, ',', '.') : '—' ?></td>
                            <td data-label="Estado"><?= $isActive ? 'Activo' : 'Inactivo' ?></td>
                            <td data-label="Acción">
                                <form method="post" class="service-toggle-form">
                                    <input type="hidden" name="action" value="toggle_service">
                                    <input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>">
                                    <input type="hidden" name="new_status" value="<?= $isActive ? 0 : 1 ?>">
                                    <button type="submit"><?= $isActive ? 'Desactivar' : 'Activar' ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>
<?php require 'includes/footer.php'; ?>
