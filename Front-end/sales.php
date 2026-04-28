<?php
require_once 'config.php';
if (!isAdmin()) redirect('login.php');

$products = $pdo->query("SELECT id, name, price, stock_quantity FROM products WHERE stock_quantity > 0")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_sale'])) {
    $product_id = $_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $customer_name = trim($_POST['customer_name']);

    $stmt = $pdo->prepare("SELECT price, stock_quantity FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if ($product && $product['stock_quantity'] >= $quantity) {
        $total = $product['price'] * $quantity;
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO sales (product_id, quantity, total_price, customer_name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$product_id, $quantity, $total, $customer_name]);
        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
        $stmt->execute([$quantity, $product_id]);
        $pdo->commit();
        setFlash("Venda registada com sucesso!");
    } else {
        setFlash("Stock insuficiente!", "danger");
    }
    redirect('sales.php');
}

$sales = $pdo->query("SELECT s.*, p.name as product_name FROM sales s JOIN products p ON s.product_id = p.id ORDER BY s.sale_date DESC")->fetchAll();
?>
<!-- HTML similar ao purchases.php mas com campos de venda -->
<!DOCTYPE html>
<html lang="pt">
<head><title>Vendas - StockFlow</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css"></head>
<body><div class="container-fluid"><div class="row"><div class="col-md-2 sidebar p-3"><?php include 'sidebar_menu.php'; ?></div><div class="col-md-10 p-4">
<?php $flash = getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
<div class="card mb-4"><div class="card-header"><h5>🛒 Nova Venda</h5></div><div class="card-body"><form method="POST" class="row g-3"><div class="col-md-3"><select name="product_id" id="product_id" class="form-select" required onchange="updateTotalSale()"><option value="">Seleccione Produto</option><?php foreach($products as $p): ?><option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>" data-stock="<?= $p['stock_quantity'] ?>"><?= escape($p['name']) ?> (€<?= $p['price'] ?>) - Stock: <?= $p['stock_quantity'] ?></option><?php endforeach; ?></select></div><div class="col-md-2"><input type="number" name="quantity" id="quantity" class="form-control" placeholder="Quantidade" min="1" required oninput="updateTotalSale()"></div><div class="col-md-2"><input type="text" id="total_price" class="form-control" readonly placeholder="Total"></div><div class="col-md-3"><input type="text" name="customer_name" class="form-control" placeholder="Nome do Cliente" required></div><div class="col-md-2"><button type="submit" name="register_sale" class="btn btn-gradient w-100">Registar Venda</button></div></form></div></div>
<div class="card"><div class="card-header"><h5>📜 Histórico de Vendas</h5></div><div class="card-body"><table class="table"><thead><tr><th>Data</th><th>Produto</th><th>Qtd</th><th>Total</th><th>Cliente</th></tr></thead><tbody><?php foreach($sales as $sale): ?><tr><td><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td><td><?= escape($sale['product_name']) ?></td><td><?= $sale['quantity'] ?></td><td>€<?= number_format($sale['total_price'], 2) ?></td><td><?= escape($sale['customer_name']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</div></div></div>
<script>function updateTotalSale() { let select=document.getElementById('product_id'), price=select.options[select.selectedIndex]?.dataset.price||0, qty=document.getElementById('quantity').value; document.getElementById('total_price').value=(price*qty).toFixed(2); }</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>