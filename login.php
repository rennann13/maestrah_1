<?php

session_start();
include_once('./connection.php');

$erro = [];

if (empty($_POST['email'])) {
    $erro[] = "Preencha o email";
} elseif (empty($_POST['senha'])) {
    $erro[] = "Preencha a senha";
} else {
    $email = strtolower(trim(($_POST['email'])));
    $senha = $_POST['senha'];

    $stmt = $mysqli->prepare('
        SELECT * FROM users WHERE email = ?
    ');

    $stmt->bind_param(
        's',
        $email
    );

    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if(!$user){

    } elseif (!password_verify($senha, $user['password'])) {

    } else {

        session_regenerate_id(true);

        $_SESSION['nome'] = $user['nome'];
        $_SESSION['tipo_user'] = $user['tipo_user'];
        $_SESSION['id'] = $user['id'];

        header("Location: /mgpx/index.php");
        exit;
    }
}

?>


<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Login</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons (opcional) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0d6efd, #6610f2);
        }

        .login-card {
            max-width: 380px;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, .2);
        }

        .login-icon {
            font-size: 3rem;
            color: #0d6efd;
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center">

    <div class="card login-card p-4">
        <div class="text-center mb-4">
            <i class="bi bi-person-circle login-icon"></i>
            <h4 class="mt-2">Bem-vindo</h4>
            <small class="text-muted">Faça login para continuar</small>
        </div>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">E-mail</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Senha</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="senha" class="form-control" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Entrar
            </button>
        </form>
    </div>

</body>

</html>
