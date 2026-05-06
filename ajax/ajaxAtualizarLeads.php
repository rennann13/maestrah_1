<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$mysqli->begin_transaction();

$id = (int) $_GET['id'];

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
$vendedor = (int) $_POST['vendedor'];

$id = (int) $_GET['id'];


$stmtLeads = $mysqli->prepare("SELECT * FROM leads WHERE id = ?");
$stmtLeads->bind_param('i', $id);
$stmtLeads->execute();

$result = $stmtLeads->get_result();
$lead = $result->fetch_assoc();

switch ($lead['STATUS_LEADS']) {
    case 1:
        $status = 2;
        $acao = "Envio de leads ao vendedor";
        break;
    case 2:
        $status = 3;
        break;
    case 3:
        $status = 4;
        break;
    case 4:
        $status = 5;
        break;
    case 5:
        $status = 6;
        break;
    default:
        $status = 0;
        $acao = "Indefinido";
}

try{
    
    $stmt = $mysqli->prepare("
        UPDATE leads 
        SET ORIGEM = ?,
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
        PARECER = ?,
        STATUS_LEADS = ?,
        VENDEDOR = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        'iissssssssssssisiii',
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
        $status,
        $vendedor,
        $id
    );

    $stmt->execute();

    $stmtNotification = $mysqli->prepare("
        INSERT INTO notificacoes (QUEM_ENVIOU, QUEM_RECEBEU, ACAO, ID_LEADS) VALUES(?, ?, ?, ?)
    ");

    $stmtNotification->bind_param(
        'iisi',
        $_SESSION['id'],
        $vendedor,
        $acao,
        $id
    );

    $stmtNotification->execute();

    $mysqli->commit();

    echo json_encode([
        'status' => true,
        'msg' => 'Leads atualizado com sucesso!'
    ]);


} catch(Exception $e){
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao atulizar leads'
    ]);
}