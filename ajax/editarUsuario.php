<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$id = (int) ($_POST['id'] ?? 0);
$nome = trim($_POST['nome'] ?? '');
$tipouser = (int) ($_POST['tipoUser'] ?? 0);

if ($id <= 0 || $nome === '' || $tipouser < 1 || $tipouser > 4) {
    echo json_encode([
        'status' => false,
        'msg' => 'Dados inválidos para atualizar o usuário'
    ]);
    exit;
}

try {
    $stmt = $mysqli->prepare(
        "UPDATE users SET nome = ?, tipo_user = ? WHERE id = ?"
    );

    $stmt->bind_param(
        'sii',
        $nome,
        $tipouser,
        $id
    );

    $stmt->execute();

    echo json_encode([
        'status' => true,
        'msg' => 'Usuário atualizado com sucesso!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao atualizar usuário'
    ]);
}