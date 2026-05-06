<?php
require_once '../auth.php';
header('Content-Type: application/json');
include_once('../connection.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(['status' => false, 'msg' => 'ID inválido']);
    exit;
}

$stmt = $mysqli->prepare("DELETE FROM materiais WHERE id = ?");
$stmt->bind_param('i', $id);
if ($stmt->execute()) {
    echo json_encode(['status' => true, 'msg' => 'Material removido com sucesso']);
} else {
    echo json_encode(['status' => false, 'msg' => 'Erro ao remover material']);
}
