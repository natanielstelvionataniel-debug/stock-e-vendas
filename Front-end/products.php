<?php
require_once 'config.php';
if (!isLoggedIn() || !isAdmin()) redirect('login.php');

// Adicionar produto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $min_stock = $_POST['min_stock'];
    $stmt = $pdo->prepare("INSERT INTO products (name, category, price, stock_quantity, min_stock_level) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $category, $price, $stock, $min_stock]);
    setFlash("Produto adicionado com sucesso!");
    redirect('products.php');
}

// Actualizar produto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $category = $_POST['category'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $min_stock = $_POST['min_stock'];
    $stmt = $pdo->prepare("UPDATE products SET name=?, category=?, price=?, stock_quantity=?, min_stock_level=? WHERE id=?");
    $stmt->execute([$name, $category, $price, $stock, $min_stock, $id]);
    setFlash("Produto actualizado!");
    redirect('products.php');
}

// Eliminar produto
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
    $stmt->execute([$id]);
    setFlash("Produto removido.", "warning");
    redirect('products.php');
}

// Busca
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM products";
if ($search) $sql .= " WHERE name LIKE :search OR category LIKE :search";
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
if ($search) $stmt->execute(['search' => "%$search%"]);
else $stmt->execute();
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Produtos - StockFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background: #f4f6f9; }
        .navbar { background: linear-gradient(135deg, #667eea, #764ba2); }
        .sidebar { background: white; min-height: 100vh; box-shadow: 2px 0 5px rgba(0,0,0,0.05); }
        .sidebar .nav-link { color: #333; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .card { border-radius: 16px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; }
        .low-stock { background-color: #fff3cd; }
    </style>
</head>
<body>
<?php include 'navbar_admin.php'; // opcional, mas pode repetir o código da sidebar ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-3">
            <ul class="nav flex-column">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="products.php"><i class="bi bi-box"></i> Produtos</a></li>
                <li class="nav-item"><a class="nav-link" href="sales.php"><i class="bi bi-cart"></i> Vendas</a></li>
                <li class="nav-item"><a class="nav-link" href="purchases.php"><i class="bi bi-truck"></i> Compras</a></li>
                <li class="nav-item"><a class="nav-link" href="suppliers.php"><i class="bi bi-building"></i> Fornecedores</a></li>
                <li class="nav-item"><a class="nav-link" href="reports.php"><i class="bi bi-graph-up"></i> Relatórios</a></li>
            </ul>
        </div>
        <div class="col-md-10 p-4">
            <?php $flash = getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible"><?= $flash['message'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-header bg-white"><h5>➕ Adicionar Produto</h5></div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Nome" required></div>
                        <div class="col-md-2"><select name="category" class="form-select"><option>Electronics</option><option>Gadgets</option><option>Office</option></select></div>
                        <div class="col-md-2"><input type="number" step="0.01" name="price" class="form-control" placeholder="Preço" required></div>
                        <div class="col-md-2"><input type="number" name="stock" class="form-control" placeholder="Stock" required></div>
                        <div class="col-md-2"><input type="number" name="min_stock" class="form-control" placeholder="Min Stock" value="10"></div>
                        <div class="col-12"><button type="submit" name="add_product" class="btn btn-gradient">Salvar Produto</button></div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between">
                    <h5>📦 Lista de Produtos</h5>
                    <form method="GET" class="d-flex w-25"><input type="text" name="search" class="form-control me-2" placeholder="Buscar" value="<?= escape($search) ?>"><button class="btn btn-outline-primary"><i class="bi bi-search"></i></button></form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>ID</th><th>Nome</th><th>Categoria</th><th>Preço</th><th>Stock</th><th>Min</th><th>Status</th><th>Ações</th></tr></thead>
                            <tbody>
                                <?php foreach ($products as $p): ?>
                                <tr class="<?= $p['stock_quantity'] <= $p['min_stock_level'] ? 'low-stock' : '' ?>">
                                    <td><?= $p['id'] ?></td>
                                    <td><?= escape($p['name']) ?></td>
                                    <td><?= $p['category'] ?></td>
                                    <td>€<?= number_format($p['price'], 2) ?></td>
                                    <td><?= $p['stock_quantity'] ?></td>
                                    <td><?= $p['min_stock_level'] ?></td>
                                    <td><?= $p['stock_quantity'] <= $p['min_stock_level'] ? '<span class="badge bg-warning">Stock Baixo</span>' : '<span class="badge bg-success">OK</span>' ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="editProduct(<?= $p['id'] ?>, '<?= escape($p['name']) ?>', '<?= $p['category'] ?>', <?= $p['price'] ?>, <?= $p['stock_quantity'] ?>, <?= $p['min_stock_level'] ?>)"><i class="bi bi-pencil"></i></button>
                                        <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Eliminar este produto?')"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5>Editar Produto</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><form method="POST"><div class="modal-body"><input type="hidden" name="id" id="edit_id"><div class="mb-2"><label>Nome</label><input type="text" name="name" id="edit_name" class="form-control" required></div><div class="mb-2"><label>Categoria</label><select name="category" id="edit_category" class="form-select"><option>Electronics</option><option>Gadgets</option><option>Office</option></select></div><div class="mb-2"><label>Preço</label><input type="number" step="0.01" name="price" id="edit_price" class="form-control" required></div><div class="mb-2"><label>Stock</label><input type="number" name="stock" id="edit_stock" class="form-control" required></div><div class="mb-2"><label>Stock Mínimo</label><input type="number" name="min_stock" id="edit_min_stock" class="form-control" required></div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" name="update_product" class="btn btn-primary">Actualizar</button></div></form></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editProduct(id, name, category, price, stock, minStock) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_category').value = category;
    document.getElementById('edit_price').value = price;
    document.getElementById('edit_stock').value = stock;
    document.getElementById('edit_min_stock').value = minStock;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
</body>
</html>