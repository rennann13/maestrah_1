<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$nome = $_POST['nome'] ?? '';
$email = $_POST['email'] ?? '';
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
$tipouser = (int) ($_POST['tipoUser']  ?? 0);
$pass = $_POST['pass'] ?? '';

$senha = password_hash($pass, PASSWORD_DEFAULT);

try{
    $stmt = $mysqli->prepare(
        "INSERT INTO users (
            nome,
            tipo_user,
            email,
            telefone,
            password
        )
        
        VALUES(
            ?, ?, ?, ?, ?
        )
        "
    );

    $stmt->bind_param(
        'sisss',
        $nome,
        $tipouser,
        $email,
        $telefone,
        $senha
    );

    $stmt->execute();

    echo json_encode([
        'status' => true,
        "msg" => 'Usuário salvo com sucesso!'
    ]);
} catch(Exception $e){
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao salvar usuário'
    ]);
}