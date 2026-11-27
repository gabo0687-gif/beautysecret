<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('expenses');

$currentUserId = (int) $_SESSION['user']['id'];
$categories = ['implementos', 'facturas', 'servicios', 'nomina', 'renta', 'productos', 'otros'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_expense';
    if ($action === 'create_expense') {
        $category = trim($_POST['category'] ?? 'otros');
        $description = trim($_POST['description'] ?? '');
        $amount = (float) ($_POST['amount'] ?? 0);
        $expenseDate = $_POST['expense_date'] ?? '';
        if (!in_array($category, $categories, true)) {
            $category = 'otros';
        }
        if ($description !== '' && $amount > 0 && $expenseDate !== '') {
            $stmt = $conn->prepare("
                INSERT INTO expenses (category, description, amount, expense_date, created_by)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param('ssdsi', $category, $description, $amount, $expenseDate, $currentUserId);
            $stmt->execute();
            flash('success', 'Costo registrado.');
        } else {
            flash('error', 'Completa los datos del costo.');
        }
    } elseif ($action === 'delete_expense') {
        $expenseId = (int) ($_POST['expense_id'] ?? 0);
        if ($expenseId > 0) {
            $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ? LIMIT 1");
            $stmt->bind_param('i', $expenseId);
            $stmt->execute();
            flash('success', 'Costo eliminado.');
        }
    }
    header('Location: expenses.php');
    exit;
}

$expenses = $conn->query("
    SELECT e.id, e.category, e.description, e.amount, e.expense_date
    FROM expenses e
    ORDER BY e.expense_date DESC, e.id DESC
    LIMIT 300
")->fetch_all(MYSQLI_ASSOC);

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Registrar costo/gasto</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_expense">
            <label>Categoria</label>
            <select name="category" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category) ?>"><?= ucfirst(e($category)) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Descripcion</label>
            <input type="text" name="description" required placeholder="Compra de implementos, pago de factura...">
            <label>Monto (₡)</label>
            <input type="number" step="0.01" min="1" name="amount" required>
            <label>Fecha</label>
            <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required>
            <button type="submit">Guardar costo</button>
        </form>
    </article>
    <article class="card">
        <h3>Resumen rapido</h3>
        <?php
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $summaryStmt = $conn->query("
            SELECT IFNULL(SUM(amount),0) AS total
            FROM expenses
            WHERE expense_date BETWEEN '$monthStart' AND '$monthEnd'
        ");
        $monthTotal = (float) ($summaryStmt->fetch_assoc()['total'] ?? 0);
        ?>
        <p>Costos del mes: <strong>₡<?= number_format($monthTotal, 2) ?></strong></p>
        <p class="muted">Incluye implementos, facturas y otros egresos operativos.</p>
    </article>
</section>

<section class="card">
    <h3>Costos registrados</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead><tr><th>Fecha</th><th>Categoria</th><th>Descripcion</th><th>Monto</th><th>Accion</th></tr></thead>
            <tbody>
                <?php foreach ($expenses as $expense): ?>
                    <tr>
                        <td data-label="Fecha"><?= e($expense['expense_date']) ?></td>
                        <td data-label="Categoria"><?= ucfirst(e($expense['category'])) ?></td>
                        <td data-label="Descripcion"><?= e($expense['description']) ?></td>
                        <td data-label="Monto">₡<?= number_format((float) $expense['amount'], 2) ?></td>
                        <td data-label="Accion">
                            <form method="post" class="service-toggle-form">
                                <input type="hidden" name="action" value="delete_expense">
                                <input type="hidden" name="expense_id" value="<?= (int) $expense['id'] ?>">
                                <button type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
