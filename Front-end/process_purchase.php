<?php
require_once 'config.php';
if (!isLoggedIn()) { echo json_encode(['success' => false, 'message' => 'Não autenticado']); exit(); }

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    $customer_name = trim($_POST['customer_name']);

    $stmt = $pdo->prepare("SELECT price, stock_quantity FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) exit(json_encode(['success' => false, 'message' => 'Produto não encontrado']));
    if ($product['stock_quantity'] < $quantity) exit(json_encode(['success' => false, 'message' => 'Estoque insuficiente']));

    $total = $product['price'] * $quantity;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO sales (product_id, quantity, total_price, customer_name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$product_id, $quantity, $total, $customer_name]);
        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
        $stmt->execute([$quantity, $product_id]);
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Compra realizada com sucesso!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
    }
}