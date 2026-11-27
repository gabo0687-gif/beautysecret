<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('products');

$currentUserId = (int) $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create_product';

    if ($action === 'create_product') {
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $salePrice = (float) ($_POST['sale_price'] ?? 0);
        $costPrice = (float) ($_POST['cost_price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        if ($name !== '' && $salePrice > 0) {
            $stmt = $conn->prepare("INSERT INTO products (name, sku, sale_price, cost_price, stock, is_active) VALUES (?,?,?,?,?,1)");
            $stmt->bind_param('ssddi', $name, $sku, $salePrice, $costPrice, $stock);
            $stmt->execute();
            flash('success', 'Producto creado.');
        } else {
            flash('error', 'Completa nombre y precio de venta.');
        }
    } elseif ($action === 'update_product') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $salePrice = (float) ($_POST['sale_price'] ?? 0);
        $costPrice = (float) ($_POST['cost_price'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        $isActive = (int) ($_POST['is_active'] ?? 0);
        if ($id > 0 && $name !== '' && $salePrice > 0) {
            $stmt = $conn->prepare("
                UPDATE products
                SET name = ?, sku = ?, sale_price = ?, cost_price = ?, stock = ?, is_active = ?
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->bind_param('ssddiii', $name, $sku, $salePrice, $costPrice, $stock, $isActive, $id);
            $stmt->execute();
            flash('success', 'Producto actualizado.');
        } else {
            flash('error', 'Datos invalidos para actualizar producto.');
        }
    } elseif ($action === 'register_sale') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 0);
        $soldAt = trim($_POST['sold_at'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if ($productId > 0 && $quantity > 0 && $soldAt !== '') {
            $productStmt = $conn->prepare("SELECT sale_price, cost_price, stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1");
            $productStmt->bind_param('i', $productId);
            $productStmt->execute();
            $product = $productStmt->get_result()->fetch_assoc();
            if ($product) {
                $unitPrice = (float) $product['sale_price'];
                $unitCost = (float) $product['cost_price'];
                $total = $unitPrice * $quantity;

                $insert = $conn->prepare("
                    INSERT INTO product_sales (product_id, quantity, unit_price, unit_cost, total_amount, sold_at, notes, sold_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->bind_param('iidddssi', $productId, $quantity, $unitPrice, $unitCost, $total, $soldAt, $notes, $currentUserId);
                $insert->execute();

                $updateStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? LIMIT 1");
                $updateStock->bind_param('ii', $quantity, $productId);
                $updateStock->execute();

                flash('success', 'Venta registrada.');
            } else {
                flash('error', 'Producto invalido o inactivo.');
            }
        } else {
            flash('error', 'Completa los datos de la venta.');
        }
    }

    header('Location: products.php');
    exit;
}

$products = $conn->query("SELECT * FROM products ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$sales = $conn->query("
    SELECT ps.id, ps.quantity, ps.unit_price, ps.total_amount, ps.sold_at, p.name AS product_name
    FROM product_sales ps
    JOIN products p ON p.id = ps.product_id
    ORDER BY ps.sold_at DESC
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);

require 'includes/header.php';
?>
<section class="grid grid-2">
    <article class="card">
        <h3>Nuevo producto</h3>
        <form method="post">
            <input type="hidden" name="action" value="create_product">
            <label>Nombre</label>
            <input type="text" name="name" required>
            <label>SKU</label>
            <input type="text" name="sku">
            <label>Precio venta (₡)</label>
            <input type="number" step="0.01" min="1" name="sale_price" required>
            <label>Costo unitario (₡)</label>
            <input type="number" step="0.01" min="0" name="cost_price" required>
            <label>Stock inicial</label>
            <input type="number" min="0" name="stock" value="0" required>
            <button type="submit">Guardar producto</button>
        </form>
    </article>
    <article class="card">
        <h3>Registrar venta de producto</h3>
        <form method="post" id="productSaleForm">
            <input type="hidden" name="action" value="register_sale">
            <label>Producto</label>
            <select name="product_id" id="sale_product_id" required>
                <option value="">Selecciona producto...</option>
                <?php foreach ($products as $product): ?>
                    <?php if ((int) $product['is_active'] === 1): ?>
                        <option value="<?= (int) $product['id'] ?>" data-price="<?= number_format((float) $product['sale_price'], 2, '.', '') ?>">
                            <?= e($product['name']) ?> (Stock: <?= (int) $product['stock'] ?>)
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <label>Cantidad</label>
            <input type="number" min="1" name="quantity" id="sale_quantity" required>
            <label>Total de venta (₡)</label>
            <input type="number" step="0.01" id="sale_total_preview" readonly>
            <label>Fecha y hora</label>
            <input type="datetime-local" name="sold_at" value="<?= date('Y-m-d\TH:i') ?>" required>
            <label>Notas</label>
            <input type="text" name="notes" placeholder="Detalle de venta...">
            <button type="submit">Guardar venta</button>
        </form>
    </article>
</section>

<section class="card">
    <h3>Productos (CRUD rapido)</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead>
                <tr><th>Nombre</th><th>SKU</th><th>Venta</th><th>Costo</th><th>Stock</th><th>Activo</th><th>Accion</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <form method="post">
                            <input type="hidden" name="action" value="update_product">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <td data-label="Nombre"><input type="text" name="name" value="<?= e($product['name']) ?>" required></td>
                            <td data-label="SKU"><input type="text" name="sku" value="<?= e((string) $product['sku']) ?>"></td>
                            <td data-label="Venta"><input type="number" step="0.01" min="1" name="sale_price" value="<?= number_format((float) $product['sale_price'], 2, '.', '') ?>" required></td>
                            <td data-label="Costo"><input type="number" step="0.01" min="0" name="cost_price" value="<?= number_format((float) $product['cost_price'], 2, '.', '') ?>" required></td>
                            <td data-label="Stock"><input type="number" min="0" name="stock" value="<?= (int) $product['stock'] ?>" required></td>
                            <td data-label="Activo">
                                <select name="is_active" required>
                                    <option value="1" <?= ((int) $product['is_active'] === 1) ? 'selected' : '' ?>>Si</option>
                                    <option value="0" <?= ((int) $product['is_active'] === 0) ? 'selected' : '' ?>>No</option>
                                </select>
                            </td>
                            <td data-label="Accion"><button type="submit">Guardar</button></td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <h3>Ultimas ventas de productos</h3>
    <div class="table-wrap">
        <table class="services-table">
            <thead><tr><th>Fecha</th><th>Producto</th><th>Cantidad</th><th>Precio</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td data-label="Fecha"><?= e($sale['sold_at']) ?></td>
                        <td data-label="Producto"><?= e($sale['product_name']) ?></td>
                        <td data-label="Cantidad"><?= (int) $sale['quantity'] ?></td>
                        <td data-label="Precio">₡<?= number_format((float) $sale['unit_price'], 2) ?></td>
                        <td data-label="Total">₡<?= number_format((float) $sale['total_amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var productSelect = document.getElementById('sale_product_id');
    var quantityInput = document.getElementById('sale_quantity');
    var totalInput = document.getElementById('sale_total_preview');
    if (!productSelect || !quantityInput || !totalInput) return;

    function calculateTotal() {
        var selected = productSelect.options[productSelect.selectedIndex];
        if (!selected) {
            totalInput.value = '';
            return;
        }
        var price = parseFloat(selected.getAttribute('data-price') || '0');
        var qty = parseInt(quantityInput.value || '0', 10);
        var total = price * Math.max(qty, 0);
        totalInput.value = total > 0 ? total.toFixed(2) : '';
    }

    productSelect.addEventListener('change', calculateTotal);
    quantityInput.addEventListener('input', calculateTotal);
    calculateTotal();
});
</script>
<?php require 'includes/footer.php'; ?>
