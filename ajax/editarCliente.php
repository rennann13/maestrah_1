<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$id = (int) ($_POST['id'] ?? 0);
$origem = (int) ($_POST['origem'] ?? 0);
$origem_canal = (int) ($_POST['origemcanal'] ?? 0);
$razao = trim($_POST['razao'] ?? '');
$fantasia = trim($_POST['fantasia'] ?? '');
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
$email = trim($_POST['email'] ?? '');
$cpf_cnpj = preg_replace('/\D/', '', $_POST['cpfcnpj'] ?? '');
$cep = preg_replace('/\D/', '', $_POST['cep'] ?? '');
$logradouro = trim($_POST['logradouro'] ?? '');
$numero = trim($_POST['numero'] ?? '');
$bairro = trim($_POST['bairro'] ?? '');
$uf = trim($_POST['uf'] ?? '');
$cidade = trim($_POST['cidade'] ?? '');
$representante = trim($_POST['representante'] ?? '');
$cargo = (int) ($_POST['cargo'] ?? 0);
$parecer = trim($_POST['parecer'] ?? '');

if ($id <= 0) {
    echo json_encode([
        'status' => false,
        'msg' => 'Dados invÃ¡lidos para atualizar o cliente'
    ]);
    exit;
}

try {
    $stmt = $mysqli->prepare(
        "UPDATE clientes SET
        ORIGEM = ?,
        ORIGEM_CANAL = ?,
        RAZAO_SOCIAL = ?,
        NOME_FANTASIA = ?,
        CEL_TEL = ?,
        EMAIL = ?,
        CPF_CNPJ = ?,
        CEP = ?,
        LOGRADOURO = ?,
        NUMERO = ?,
        BAIRRO = ?,
        UF = ?,
        CIDADE = ?,
        REPRESENTANTE = ?,
        CARGO = ?,
        PARECER = ?
        WHERE ID = ?"
    );

    $stmt->bind_param(
        'iissssssssssssisi',
        $origem,
        $origem_canal,
        $razao,
        $fantasia,
        $telefone,
        $email,
        $cpf_cnpj,
        $cep,
        $logradouro,
        $numero,
        $bairro,
        $uf,
        $cidade,
        $representante,
        $cargo,
        $parecer,
        $id
    );

    $stmt->execute();

    echo json_encode([
        'status' => true,
        'msg' => 'Cliente atualizado com sucesso!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao atualizar cliente'
    ]);
}
