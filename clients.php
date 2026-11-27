<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/clients_lib.php';

requireLogin();
requireModuleAccess('clients');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_client';
    if ($action === 'create_client') {
        $result = clientCreate($conn, $_POST);
        if ($result['ok']) {
            flash('success', 'Cliente creado.');
            header('Location: client_view.php?id=' . (int) $result['client_id']);
            exit;
        }
        flash('error', $result['error'] ?? 'Error al crear cliente.');
    }
    header('Location: clients.php');
    exit;
}

$query = trim($_GET['q'] ?? '');
$includeInactive = !empty($_GET['inactivos']);

if ($query !== '' && clientPhoneGroupKey($query) !== '') {
    $dupIds = clientFindIdsByPhoneGroup($conn, $query, true);
    if (count($dupIds) > 1) {
        clientMergePhoneDuplicates($conn, $dupIds[0]);
        flash('success', count($dupIds) . ' cuentas con el mismo celular unificadas en una sola ficha.');
    }
}

$clients = clientsSearch($conn, $query, $includeInactive);

require 'includes/header.php';
?>
<section class="grid grid-2 clients-admin-grid">
    <article class="card">
        <h2>Clientes</h2>
        <p class="muted">Directorio de clientes con placas, citas y boletas.</p>

        <form method="get" class="clients-search-form">
            <label for="client_q">Buscar</label>
            <input type="search" id="client_q" name="q" value="<?= e($query) ?>" placeholder="Nombre, telefono, email o placa">
            <label class="clients-check-inline">
                <input type="checkbox" name="inactivos" value="1" <?= $includeInactive ? 'checked' : '' ?>>
                Incluir inactivos
            </label>
            <button type="submit" class="btn-accent">Buscar</button>
            <?php if ($query !== '' || $includeInactive): ?>
            <a href="clients.php" class="btn-link clients-clear-link">Limpiar</a>
            <?php endif; ?>
        </form>
    </article>

    <article class="card">
        <h3>Nuevo cliente</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_client">
            <label>Nombre completo</label>
            <input type="text" name="full_name" required>
            <label>Telefono / WhatsApp</label>
            <input type="tel" name="phone">
            <label>Email</label>
            <input type="email" name="email" placeholder="Opcional si hay telefono">
            <button type="submit" class="btn-accent">Crear cliente</button>
        </form>
    </article>
</section>

<section class="card">
    <?php if ($clients === []): ?>
        <p class="muted">No hay clientes<?= $query !== '' ? ' con esa busqueda' : '' ?>.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="data-table clients-table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Contacto</th>
                    <th>Placas</th>
                    <th>Citas</th>
                    <th>Boletas</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr class="<?= empty($c['is_active']) ? 'is-inactive-row' : '' ?>">
                    <td>
                        <strong><?= e($c['full_name']) ?></strong>
                        <?php if ((int) ($c['merged_count'] ?? 1) > 1): ?>
                            <span class="client-badge client-badge-merged" title="Cuentas unificadas por celular">Unificado ×<?= (int) $c['merged_count'] ?></span>
                        <?php endif; ?>
                        <div class="muted small">Desde <?= e(date('d/m/Y', strtotime((string) $c['created_at']))) ?></div>
                    </td>
                    <td>
                        <?php if (!empty($c['phone'])): ?><div><?= e($c['phone']) ?></div><?php endif; ?>
                        <div class="muted small"><?= e($c['email']) ?></div>
                    </td>
                    <td><?= (int) ($c['plate_count'] ?? 0) ?></td>
                    <td><?= (int) ($c['appt_count'] ?? 0) ?></td>
                    <td><?= (int) ($c['boleta_count'] ?? 0) ?></td>
                    <td>
                        <?php if (!empty($c['is_active'])): ?>
                            <span class="client-badge client-badge-active">Activo</span>
                        <?php else: ?>
                            <span class="client-badge client-badge-inactive">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="client_view.php?id=<?= (int) $c['id'] ?>" class="btn-link">Ver ficha</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
