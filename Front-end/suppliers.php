<?php
require_once 'config.php';
if (!isAdmin()) redirect('login.php');

// Adicionar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_supplier'])) {
    $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_person, email, phone, address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['name'], $_POST['contact_person'], $_POST['email'], $_POST['phone'], $_POST['address']]);
    setFlash("Fornecedor adicionado!");
    redirect('suppliers.php');
}

// Editar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_supplier'])) {
    $stmt = $pdo->prepare("UPDATE suppliers SET name=?, contact_person=?, email=?, phone=?, address=? WHERE id=?");
    $stmt->execute([$_POST['name'], $_POST['contact_person'], $_POST['email'], $_POST['phone'], $_POST['address'], $_POST['id']]);
    setFlash("Fornecedor actualizado!");
    redirect('suppliers.php');
}

// Eliminar
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    setFlash("Fornecedor removido.", "warning");
    redirect('suppliers.php');
}

$suppliers = $pdo->query("SELECT * FROM suppliers ORDER BY name")->fetchAll();
?>
<!-- HTML com tabela, formulário e modal de edição semelhante ao products.php -->