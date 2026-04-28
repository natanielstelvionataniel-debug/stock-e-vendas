<?php
require_once 'config.php';
if (!isLoggedIn() || isAdmin()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Produtos disponíveis (com busca)
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM products WHERE stock_quantity > 0";
if ($search) {
    $sql .= " AND (name LIKE :search OR category LIKE :search)";
}
$sql .= " ORDER BY name";
$stmt = $pdo->prepare($sql);
if ($search) {
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt->execute();
}
$products = $stmt->fetchAll();

// Histórico de compras
$stmt = $pdo->prepare("
    SELECT s.*, p.name as product_name 
    FROM sales s 
    JOIN products p ON s.product_id = p.id 
    WHERE s.customer_name = ? 
    ORDER BY s.sale_date DESC 
    LIMIT 20
");
$stmt->execute([$user['full_name']]);
$purchases = $stmt->fetchAll();

// Estatísticas
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_purchases,
        SUM(total_price) as total_spent,
        SUM(quantity) as total_items
    FROM sales WHERE customer_name = ?
");
$stmt->execute([$user['full_name']]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Cliente - StockFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .navbar { background: linear-gradient(135deg, #667eea, #764ba2); box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .navbar-brand, .navbar-text { color: white !important; }
        .stat-card { background: white; border-radius: 20px; padding: 1.5rem; transition: 0.3s; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .stat-card:hover { transform: translateY(-5px); }
        .product-card { background: white; border-radius: 16px; padding: 1rem; margin-bottom: 1rem; transition: 0.3s; height: 100%; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .btn-buy { background: linear-gradient(135deg, #667eea, #764ba2); border: none; color: white; border-radius: 40px; }
        .btn-buy:hover { background: #5a67d8; color: white; }
        .welcome-banner { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 20px; padding: 2rem; color: white; margin-bottom: 2rem; }
        .table-custom { background: white; border-radius: 16px; overflow: hidden; }
        .fade-in { animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <span class="navbar-brand"><i class="bi bi-box-seam"></i> StockFlow - Cliente</span>
        <div class="d-flex align-items-center">
            <span class="navbar-text me-3"><i class="bi bi-person-circle"></i> Olá, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-light"><i class="bi bi-box-arrow-right"></i> Sair</a>
        </div>
    </div>
</nav>

<div class="container-fluid mt-4">
    <div class="row">
        <!-- Sidebar simples -->
        <div class="col-md-2 mb-4">
            <div class="list-group shadow-sm rounded-3">
                <a href="#" class="list-group-item list-group-item-action active bg-gradient"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="#products" class="list-group-item list-group-item-action" onclick="scrollToProducts()"><i class="bi bi-grid-3x3-gap-fill"></i> Produtos</a>
                <a href="#purchases" class="list-group-item list-group-item-action" onclick="scrollToPurchases()"><i class="bi bi-clock-history"></i> Meus Pedidos</a>
            </div>
        </div>

        <div class="col-md-10">
            <div class="welcome-banner fade-in">
                <h3><i class="bi bi-emoji-smile"></i> Bem-vindo de volta, <?= htmlspecialchars($user['full_name']) ?></h3>
                <p>Encontre os melhores produtos e acompanhe suas compras.</p>
            </div>

            <!-- Estatísticas -->
            <div class="row fade-in">
                <div class="col-md-4">
                    <div class="stat-card"><div class="stat-title">Total de Compras</div><div class="stat-value fs-2 fw-bold"><?= number_format($stats['total_purchases'] ?? 0) ?></div></div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card"><div class="stat-title">Total Gasto</div><div class="stat-value fs-2 fw-bold">€<?= number_format($stats['total_spent'] ?? 0, 2) ?></div></div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card"><div class="stat-title">Itens Comprados</div><div class="stat-value fs-2 fw-bold"><?= number_format($stats['total_items'] ?? 0) ?></div></div>
                </div>
            </div>

            <!-- Produtos com busca -->
            <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
                <h4 id="products"><i class="bi bi-grid-3x3-gap-fill"></i> Produtos Disponíveis</h4>
                <form method="GET" class="d-flex w-25">
                    <input type="text" name="search" class="form-control me-2" placeholder="Buscar produto..." value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
                </form>
            </div>

            <div class="row fade-in">
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="product-card">
                            <h6><?= htmlspecialchars($product['name']) ?></h6>
                            <p class="text-muted small"><?= $product['category'] ?></p>
                            <p class="fw-bold">€<?= number_format($product['price'], 2) ?></p>
                            <small class="text-success">Estoque: <?= $product['stock_quantity'] ?> un.</small>
                            <button class="btn btn-buy w-100 mt-2" onclick="buyProduct(<?= $product['id'] ?>, '<?= htmlspecialchars($product['name']) ?>', <?= $product['price'] ?>)">
                                <i class="bi bi-cart-plus"></i> Comprar
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">Nenhum produto disponível no momento.</div>
                <?php endif; ?>
            </div>

            <!-- Histórico -->
            <h4 id="purchases" class="mt-5 mb-3"><i class="bi bi-clock-history"></i> Meus Pedidos</h4>
            <div class="table-responsive table-custom shadow-sm rounded-3 p-3 bg-white fade-in">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Data</th><th>Produto</th><th>Qtd</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($purchases as $p): ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($p['sale_date'])) ?></td>
                            <td><?= htmlspecialchars($p['product_name']) ?></td>
                            <td><?= $p['quantity'] ?></td>
                            <td>€<?= number_format($p['total_price'], 2) ?></td>
                            <td><span class="badge bg-success">Concluído</span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (count($purchases) == 0): ?>
                        <tr><td colspan="5" class="text-center">Nenhuma compra registada.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Compra (igual ao original melhorado) -->
<div class="modal fade" id="buyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Confirmar Compra</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form id="buyForm" action="process_purchase.php" method="POST">
                    <input type="hidden" name="product_id" id="buy_product_id">
                    <p><strong>Produto:</strong> <span id="buy_product_name"></span></p>
                    <p><strong>Preço unitário:</strong> €<span id="buy_product_price"></span></p>
                    <div class="mb-3">
                        <label>Quantidade</label>
                        <input type="number" name="quantity" id="quantity" class="form-control" min="1" value="1" required>
                    </div>
                    <p><strong>Total:</strong> €<span id="total_amount">0.00</span></p>
                    <input type="hidden" name="customer_name" value="<?= htmlspecialchars($user['full_name']) ?>">
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary" onclick="submitPurchase()">Confirmar Compra</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let currentPrice = 0;
    function scrollToProducts() { document.getElementById('products').scrollIntoView({ behavior: 'smooth' }); }
    function scrollToPurchases() { document.getElementById('purchases').scrollIntoView({ behavior: 'smooth' }); }
    function buyProduct(id, name, price) {
        currentPrice = price;
        document.getElementById('buy_product_id').value = id;
        document.getElementById('buy_product_name').innerText = name;
        document.getElementById('buy_product_price').innerText = price.toFixed(2);
        document.getElementById('quantity').value = 1;
        updateTotal();
        new bootstrap.Modal(document.getElementById('buyModal')).show();
    }
    function updateTotal() { const qty = document.getElementById('quantity').value; document.getElementById('total_amount').innerText = (currentPrice * qty).toFixed(2); }
    document.getElementById('quantity').addEventListener('input', updateTotal);
    function submitPurchase() {
        const formData = new FormData(document.getElementById('buyForm'));
        fetch('process_purchase.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => { alert(data.message); if (data.success) location.reload(); })
            .catch(() => alert('Erro na compra'));
    }
</script>
</body>
</html>