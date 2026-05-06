<?php
require_once '../auth.php';
header('Content-Type: application/json');
include_once('../connection.php');

$id = (int)($_POST['id'] ?? 0);
$nome = trim($_POST['nome'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$tipo = trim($_POST['tipo'] ?? '');
$unidade = trim($_POST['unidade'] ?? '');
$preco_raw = $_POST['preco_unitario'] ?? '0';
$preco_clean = preg_replace('/[^0-9,\.]/', '', $preco_raw);
$preco_clean = str_replace('.', '', $preco_clean);
$preco_clean = str_replace(',', '.', $preco_clean);
$preco = $preco_clean !== '' ? (float)$preco_clean : 0;
$estoque_atual = (int)($_POST['estoque_atual'] ?? 0);
$estoque_minimo = (int)($_POST['estoque_minimo'] ?? 0);
$reutilizavel = isset($_POST['reutilizavel']) && ($_POST['reutilizavel'] == 1 || $_POST['reutilizavel'] === 'on') ? 1 : 0;
$ativo = isset($_POST['ativo']) && ($_POST['ativo'] == 1 || $_POST['ativo'] === 'on') ? 1 : 0;

if ($id <= 0 || $nome === '') {
    echo json_encode(['status' => false, 'msg' => 'ID e nome são obrigatórios']);
    exit;
}

try {
    $stmt = $mysqli->prepare("UPDATE acessorios SET nome=?, descricao=?, tipo=?, unidade=?, preco_unitario=?, estoque_atual=?, estoque_minimo=?, reutilizavel=?, ativo=? WHERE id=?");
    $stmt->bind_param('ssssdiiiii', $nome, $descricao, $tipo, $unidade, $preco, $estoque_atual, $estoque_minimo, $reutilizavel, $ativo, $id);
    $stmt->execute();
    echo json_encode(['status' => true, 'msg' => 'Acessório atualizado com sucesso']);
} catch (Exception $e) {
    echo json_encode(['status' => false, 'msg' => 'Erro ao atualizar acessório']);
}
