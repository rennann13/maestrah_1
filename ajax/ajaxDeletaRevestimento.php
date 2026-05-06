<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

// pega o ID da URL
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// valida
if ($id <= 0) {
    echo json_encode([
        'status' => false,
        'msg' => 'ID inválido'
    ]);
    exit;
}

// prepara o DELETE (seguro contra SQL Injection)
$stmt = $mysqli->prepare("DELETE FROM revestimentos WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode([
        'status' => true,
        'msg' => 'Registro excluído com sucesso'
    ]);
} else {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao excluir'
    ]);
}

$stmt->close();
$mysqli->close();