<?php
require_once '../auth.php';
header('Content-Type: application/json');
include_once('../connection.php');

$id = (int)($_POST['id'] ?? 0);
$nome = trim($_POST['nome'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$unidade = trim($_POST['unidade'] ?? '');
$preco_raw = $_POST['preco_unitario'] ?? '0';
$preco_clean = preg_replace('/[^0-9,\.]/', '', $preco_raw);
$preco_clean = str_replace('.', '', $preco_clean);
$preco_clean = str_replace(',', '.', $preco_clean);
$preco = $preco_clean !== '' ? (float)$preco_clean : 0;
$estoque_atual = (float)($_POST['estoque_atual'] ?? 0);
$estoque_minimo = (float)($_POST['estoque_minimo'] ?? 0);
$ativo = isset($_POST['ativo']) && ($_POST['ativo'] == 1 || $_POST['ativo'] === 'on') ? 1 : 0;

if ($id <= 0 || $nome === '' || $unidade === '') {
    echo json_encode(['status' => false, 'msg' => 'ID, nome e unidade são obrigatórios']);
    exit;
}

try {
    $stmt = $mysqli->prepare("UPDATE materiais SET nome=?, descricao=?, unidade=?, preco_unitario=?, estoque_atual=?, estoque_minimo=?, ativo=? WHERE id=?");
    $stmt->bind_param('sssdddi', $nome, $descricao, $unidade, $preco, $estoque_atual, $estoque_minimo, $ativo, $id);
    $stmt->execute();
    echo json_encode(['status' => true, 'msg' => 'Material atualizado com sucesso']);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'msg' => 'Erro ao atualizar material']);
}
