<?php

require_once '../auth.php';
include_once('../connection.php');

$origem = (int) ($_POST['origem'] ?? 0);
$origem_canal = (int) ($_POST['origemcanal'] ?? 0);
$razao = $_POST['razao'] ?? '';
$fantasia = $_POST['fantasia'] ?? '';
$telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
$email = $_POST['email'] ?? '';
$cpf_cnpj = preg_replace('/\D/', '', $_POST['cpfcnpj'] ?? '');
$cep = preg_replace('/\D/', '', $_POST['cep'] ?? '');
$logradouro = $_POST['logradouro'] ?? '';
$numero = $_POST['numero'] ?? '';
$bairro = $_POST['bairro'] ?? '';
$uf = $_POST['uf'] ?? '';
$cidade = $_POST['cidade'] ?? '';
$representante = $_POST['representante'] ?? '';
$cargo = (int) ($_POST['cargo'] ?? 0);
$parecer = $_POST['parecer'] ?? '';

try {
    $stmt = $mysqli->prepare(
        "INSERT INTO clientes (
        ORIGEM,
        ORIGEM_CANAL,
        RAZAO_SOCIAL,
        NOME_FANTASIA,
        CEL_TEL,
        EMAIL,
        CPF_CNPJ,
        CEP,
        LOGRADOURO,
        NUMERO,
        BAIRRO,
        UF,
        CIDADE,
        REPRESENTANTE,
        CARGO,
        PARECER
    ) 

    VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )"
    );

    $stmt->bind_param(
        'iissssssssssssis',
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
        $parecer
    );

    $stmt->execute();

    echo json_encode([
        'status' => true,
        'msg' => 'Cliente salvo com sucesso!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao salvar cliente'
    ]);
}
