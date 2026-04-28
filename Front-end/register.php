<?php
require_once 'config.php';
if (isLoggedIn()) redirect(isAdmin() ? 'index.php' : 'client_dashboard.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $user_type = $_POST['user_type'] ?? 'client';

    $errors = [];
    if (strlen($username) < 3) $errors[] = "Usuário deve ter pelo menos 3 caracteres.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "E-mail inválido.";
    if (strlen($password) < 6) $errors[] = "Senha deve ter pelo menos 6 caracteres.";
    if ($password !== $confirm) $errors[] = "As senhas não coincidem.";
    if (empty($full_name)) $errors[] = "Nome completo é obrigatório.";

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = "Usuário ou e-mail já registado.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, user_type) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$username, $email, $hashed, $full_name, $user_type])) {
                setFlash("Registo efectuado com sucesso! Faça login.", "success");
                redirect('login.php');
            } else {
                $errors[] = "Erro ao registar. Tente novamente.";
            }
        }
    }
    if (!empty($errors)) $error = implode("<br>", $errors);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Registo - StockFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #667eea, #764ba2); min-height: 100vh; display: flex; align-items: center; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 20px; border: none; backdrop-filter: blur(10px); background: rgba(255,255,255,0.95); }
        .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; }
        .btn-gradient:hover { transform: translateY(-2px); color: white; }
        .user-type-card { cursor: pointer; transition: 0.3s; border: 2px solid #dee2e6; border-radius: 16px; padding: 12px; text-align: center; }
        .user-type-card.selected { border-color: #667eea; background: #f0f0ff; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4">
                <div class="text-center mb-4">
                    <i class="bi bi-person-plus" style="font-size: 3rem; color: #667eea;"></i>
                    <h3>Criar Conta</h3>
                    <p class="text-muted">Junte-se ao StockFlow</p>
                </div>

                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label>Nome Completo</label>
                        <input type="text" name="full_name" class="form-control" value="<?= escape($_POST['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Usuário</label>
                        <input type="text" name="username" class="form-control" value="<?= escape($_POST['username'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>E-mail</label>
                        <input type="email" name="email" class="form-control" value="<?= escape($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Senha</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Confirmar Senha</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>

                    <label class="form-label">Tipo de Conta</label>
                    <div class="row mb-3">
                        <div class="col-6">
                            <div class="user-type-card" data-type="client">
                                <i class="bi bi-person fs-1"></i>
                                <h6>Cliente</h6>
                                <small>Comprar produtos</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="user-type-card" data-type="admin">
                                <i class="bi bi-shield-lock fs-1"></i>
                                <h6>Administrador</h6>
                                <small>Gestão total</small>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="user_type" id="user_type" value="client">

                    <button type="submit" class="btn btn-gradient w-100">Registar <i class="bi bi-check-circle"></i></button>
                </form>
                <div class="mt-3 text-center">Já tem conta? <a href="login.php">Login</a></div>
            </div>
        </div>
    </div>
</div>
<script>
    document.querySelectorAll('.user-type-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.user-type-card').forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            document.getElementById('user_type').value = this.dataset.type;
        });
    });
    document.querySelector('.user-type-card[data-type="client"]').classList.add('selected');
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>