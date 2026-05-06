<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$id = (int) ($_POST['id'] ?? 0);
$status = (int) ($_POST['status'] ?? 0);

$allowed = [1, 2, 3, 4, 5, 6];
if ($id <= 0 || !in_array($status, $allowed, true)) {
    echo json_encode([
        'status' => false,
        'msg' => 'Dados inválidos para atualizar o status'
    ]);
    exit;
}

try {
    $stmt = $mysqli->prepare("UPDATE leads SET STATUS_LEADS = ? WHERE id = ?");
    $stmt->bind_param('ii', $status, $id);
    $stmt->execute();

    echo json_encode([
        'status' => true,
        'msg' => 'Status atualizado com sucesso!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao atualizar status'
    ]);
}