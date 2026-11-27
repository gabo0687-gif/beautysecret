<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('reports');

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-t');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = date('Y-m-t');
}
if (strtotime($to) < strtotime($from)) {
    $to = $from;
}

$serviceRows = $conn->query("
    SELECT sv.name AS service_name,
           COUNT(DISTINCT a.id) AS vehicle_count,
           IFNULL(SUM(ap.amount), 0) AS total
    FROM appointment_payments ap
    JOIN appointments a ON a.id = ap.appointment_id
    JOIN services sv ON sv.id = a.service_id
    WHERE DATE(ap.paid_at) BETWEEN '$from' AND '$to'
    GROUP BY sv.id, sv.name
    ORDER BY total DESC
")->fetch_all(MYSQLI_ASSOC);

$productRows = $conn->query("
    SELECT p.name AS product_name,
           SUM(ps.quantity) AS qty,
           IFNULL(SUM(ps.total_amount),0) AS sales_total,
           IFNULL(SUM(ps.unit_cost * ps.quantity),0) AS cost_total
    FROM product_sales ps
    JOIN products p ON p.id = ps.product_id
    WHERE DATE(ps.sold_at) BETWEEN '$from' AND '$to'
    GROUP BY p.name
    ORDER BY sales_total DESC
")->fetch_all(MYSQLI_ASSOC);

$expenseRows = $conn->query("
    SELECT category, IFNULL(SUM(amount),0) AS total
    FROM expenses
    WHERE expense_date BETWEEN '$from' AND '$to'
    GROUP BY category
    ORDER BY total DESC
")->fetch_all(MYSQLI_ASSOC);

$serviceTotal = 0.0;
$serviceVehicleTotal = 0;
foreach ($serviceRows as $row) {
    $serviceTotal += (float) $row['total'];
    $serviceVehicleTotal += (int) $row['vehicle_count'];
}
$productSalesTotal = 0.0;
$productCostTotal = 0.0;
foreach ($productRows as $row) {
    $productSalesTotal += (float) $row['sales_total'];
    $productCostTotal += (float) $row['cost_total'];
}
$expenseTotal = 0.0;
foreach ($expenseRows as $row) {
    $expenseTotal += (float) $row['total'];
}

$incomeTotal = $serviceTotal + $productSalesTotal;
$totalCosts = $expenseTotal + $productCostTotal;
$utility = $incomeTotal - $totalCosts;
$chartMax = max(1, $serviceTotal, $productSalesTotal, $totalCosts, abs($utility));

require 'includes/header.php';
?>
<section class="card">
    <h3>Reporteria</h3>
    <form method="get" class="grid grid-2">
        <div>
            <label>Desde</label>
            <input type="date" name="from" value="<?= e($from) ?>" required>
        </div>
        <div>
            <label>Hasta</label>
            <input type="date" name="to" value="<?= e($to) ?>" required>
        </div>
        <div style="grid-column:1 / -1;">
            <button type="submit">Filtrar rango</button>
        </div>
    </form>
</section>

<section class="grid grid-2">
    <article class="card">
        <h3>Resumen financiero del rango</h3>
        <p>Ingresos servicios: <strong>₡<?= number_format($serviceTotal, 2) ?></strong>
            <span class="muted">(<?= number_format($serviceVehicleTotal) ?> vehiculo<?= $serviceVehicleTotal === 1 ? '' : 's' ?>)</span></p>
        <p>Ingresos productos: <strong>₡<?= number_format($productSalesTotal, 2) ?></strong></p>
        <p>Costos productos vendidos: <strong>₡<?= number_format($productCostTotal, 2) ?></strong></p>
        <p>Costos operativos: <strong>₡<?= number_format($expenseTotal, 2) ?></strong></p>
        <hr>
        <p>Ingresos totales: <strong>₡<?= number_format($incomeTotal, 2) ?></strong></p>
        <p>Costos totales: <strong>₡<?= number_format($totalCosts, 2) ?></strong></p>
        <p>Utilidad: <strong>₡<?= number_format($utility, 2) ?></strong></p>
    </article>
    <article class="card">
        <h3>Grafico comparativo</h3>
        <div class="report-bars">
            <div class="report-bar"><span>Servicios</span><div style="width:<?= ($serviceTotal / $chartMax) * 100 ?>%"></div><strong>₡<?= number_format($serviceTotal, 2) ?></strong></div>
            <div class="report-bar"><span>Productos</span><div style="width:<?= ($productSalesTotal / $chartMax) * 100 ?>%"></div><strong>₡<?= number_format($productSalesTotal, 2) ?></strong></div>
            <div class="report-bar"><span>Costos</span><div style="width:<?= ($totalCosts / $chartMax) * 100 ?>%"></div><strong>₡<?= number_format($totalCosts, 2) ?></strong></div>
            <div class="report-bar"><span>Utilidad</span><div style="width:<?= (abs($utility) / $chartMax) * 100 ?>%"></div><strong>₡<?= number_format($utility, 2) ?></strong></div>
        </div>
    </article>
</section>

<section class="card">
    <h3>Cobros por servicios</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead><tr><th>Servicio</th><th>Vehiculos</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($serviceRows as $row): ?>
                    <tr>
                        <td data-label="Servicio"><?= e($row['service_name']) ?></td>
                        <td data-label="Vehiculos"><?= number_format((int) $row['vehicle_count']) ?></td>
                        <td data-label="Total">₡<?= number_format((float) $row['total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($serviceRows !== []): ?>
                    <tr class="report-total-row">
                        <td data-label="Servicio"><strong>Total</strong></td>
                        <td data-label="Vehiculos"><strong><?= number_format($serviceVehicleTotal) ?></strong></td>
                        <td data-label="Total"><strong>₡<?= number_format($serviceTotal, 2) ?></strong></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <h3>Ventas de productos</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead><tr><th>Producto</th><th>Cantidad</th><th>Ventas</th><th>Costo</th><th>Margen</th></tr></thead>
            <tbody>
                <?php foreach ($productRows as $row): ?>
                    <?php $margin = (float) $row['sales_total'] - (float) $row['cost_total']; ?>
                    <tr>
                        <td data-label="Producto"><?= e($row['product_name']) ?></td>
                        <td data-label="Cantidad"><?= (int) $row['qty'] ?></td>
                        <td data-label="Ventas">₡<?= number_format((float) $row['sales_total'], 2) ?></td>
                        <td data-label="Costo">₡<?= number_format((float) $row['cost_total'], 2) ?></td>
                        <td data-label="Margen">₡<?= number_format($margin, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <h3>Costos por categoria</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead><tr><th>Categoria</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($expenseRows as $row): ?>
                    <tr>
                        <td data-label="Categoria"><?= ucfirst(e($row['category'])) ?></td>
                        <td data-label="Total">₡<?= number_format((float) $row['total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
