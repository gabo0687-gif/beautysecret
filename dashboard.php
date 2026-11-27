<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('dashboard');

$totalAppointments = (int) $conn->query('SELECT COUNT(*) AS c FROM appointments')->fetch_assoc()['c'];
$monthlyIncome = $conn->query("
    SELECT IFNULL(SUM(amount),0) AS total
    FROM appointment_payments
    WHERE DATE_FORMAT(paid_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')
")->fetch_assoc()['total'];
$activeServices = (int) $conn->query('SELECT COUNT(*) AS c FROM services WHERE is_active = 1')->fetch_assoc()['c'];
$staffCount = (int) $conn->query("
    SELECT COUNT(*) AS c
    FROM users u
    JOIN roles r ON r.id = u.role_id
    WHERE r.name IN ('staff','admin') AND u.is_active = 1
")->fetch_assoc()['c'];

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Citas registradas</h3>
        <p class="kpi"><?= $totalAppointments ?></p>
    </article>
    <article class="card">
        <h3>Ingresos del mes</h3>
        <p class="kpi">₡<?= number_format((float) $monthlyIncome, 2) ?></p>
    </article>
    <article class="card">
        <h3>Servicios activos</h3>
        <p class="kpi"><?= $activeServices ?></p>
    </article>
    <article class="card">
        <h3>Personal disponible</h3>
        <p class="kpi"><?= $staffCount ?></p>
    </article>
</section>
<?php require 'includes/footer.php'; ?>
