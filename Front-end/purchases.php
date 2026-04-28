<?php
require_once 'config.php';
if (!isAdmin()) redirect('login.php');

$suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll();
$products = $pdo->query("SELECT * FROM products")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_purchase'])) {
    $supplier_id = $_POST['supplier_id'];
    $product_id = $_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $total_cost = $_POST['total_cost'];

    $stmt = $pdo->prepare("INSERT INTO purchase_orders (supplier_id, product_id, quantity, total_cost, status) VALUES (?, ?, ?, ?, 'completed')");
    $stmt->execute([$supplier_id, $product_id, $quantity, $total_cost]);
    $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->execute([$quantity, $product_id]);
    setFlash("Compra registada e stock actualizado!");
    redirect('purchases.php');
}

$purchases = $pdo->query("SELECT po.*, s.name as supplier_name, p.name as product_name FROM purchase_orders po JOIN suppliers s ON po.supplier_id = s.id JOIN products p ON po.product_id = p.id ORDER BY po.order_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Compras - StockFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>/* mesmo estilo anterior */ body { background: #f4f6f9; } .navbar { background: linear-gradient(135deg, #667eea, #764ba2); } .sidebar { background: white; } .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }</style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-3"><?php include 'sidebar_menu.php'; // ou repetir os links ?></div>
        <div class="col-md-10 p-4">
            <?php $flash = getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            <div class="card mb-4"><div class="card-header bg-white"><h5>📦 Nova Encomenda</h5></div><div class="card-body"><form method="POST" class="row g-3"><div class="col-md-3"><select name="supplier_id" class="form-select" required><option value="">Fornecedor</option><?php foreach($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= escape($s['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-3"><select name="product_id" id="product_id" class="form-select" required onchange="updateTotal()"><option value="">Produto</option><?php foreach($products as $p): ?><option value="<?= $p['id'] ?>" data-price="<?= $p['price'] ?>"><?= escape($p['name']) ?> (€<?= $p['price'] ?>)</option><?php endforeach; ?></select></div><div class="col-md-2"><input type="number" name="quantity" id="quantity" class="form-control" placeholder="Quantidade" min="1" required oninput="updateTotal()"></div><div class="col-md-2"><input type="text" name="total_cost" id="total_cost" class="form-control" readonly placeholder="Custo Total"></div><div class="col-md-2"><button type="submit" name="register_purchase" class="btn btn-gradient w-100">Registar Compra</button></div></form></div></div>
            <div class="card"><div class="card-header bg-white"><h5>📋 Histórico de Compras</h5></div><div class="card-body"><table class="table"><thead><tr><th>Data</th><th>Fornecedor</th><th>Produto</th><th>Qtd</th><th>Custo Total</th><th>Status</th></tr></thead><tbody><?php foreach($purchases as $po): ?><tr><td><?= date('d/m/Y', strtotime($po['order_date'])) ?></td><td><?= escape($po['supplier_name']) ?></td><td><?= escape($po['product_name']) ?></td><td><?= $po['quantity'] ?></td><td>€<?= number_format($po['total_cost'], 2) ?></td><td><span class="badge bg-success"><?= $po['status'] ?></span></td></tr><?php endforeach; ?></tbody></table></div></div>
        </div>
    </div>
</div>
<script>
function updateTotal() {
    let select = document.getElementById('product_id');
    let price = select.options[select.selectedIndex]?.dataset.price || 0;
    let qty = document.getElementById('quantity').value;
    document.getElementById('total_cost').value = (price * qty).toFixed(2);
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>