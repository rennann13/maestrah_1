<?php

use FontLib\Table\Type\name;

require_once '../auth.php';
include_once('../connection.php');

$origem = (int) ($_POST['origem'] ?? 0);
$origem_canal = (int) ($_POST['origemcanal'] ?? 0);
$id_cliente = (int) ($_POST['cliente_id'] ?? 0);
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
$status_leads = 1;
$vendedor = NULL;

try {
    $stmt = $mysqli->prepare(
        "INSERT INTO leads (
        ID_CLIENTE,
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
        PARECER,
        STATUS_LEADS,
        VENDEDOR
    ) 

    VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )"
    );

    $stmt->bind_param(
        'iiissssssssssssisii',
        $id_cliente,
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
        $status_leads,
        $vendedor
    );

    $stmt->execute();

    $id_lead = $stmt->insert_id;

    $temArquivo = false;
    if (!empty($_FILES['docs']) && isset($_FILES['docs']['error'])) {
        foreach ($_FILES['docs']['error'] as $erro) {
            if ($erro === UPLOAD_ERR_OK) {
                $temArquivo = true;
                break;
            }
        }
    }

    if ($temArquivo) {
        $diretorio = '../uploads/';

        if (!is_dir($diretorio)) {
            mkdir($diretorio, 0755, true);
        }


        foreach ($_FILES['docs']['tmp_name'] as $key => $tmp_name) {

            if ($_FILES['docs']['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }

            $nomeOriginal = $_FILES['docs']['name'][$key];
            $extensao = pathinfo($nomeOriginal, PATHINFO_EXTENSION);

            $novoNome = uniqid() . '.' . $extensao;

            $caminhoFinal = $diretorio . $novoNome;

            if (move_uploaded_file($tmp_name, $caminhoFinal)) {
                $stmtFiles = $mysqli->prepare("INSERT INTO ANEXOS_LEADS (LEAD_ID, USER_ID, NOME_ARQUIVO, CAMINHO_ARQUIVO) VALUES (
                ?, ?, ?, ?
            )");
                $stmtFiles->bind_param(
                    'iiss',
                    $id_lead,
                    $_SESSION['id'],
                    $nomeOriginal,
                    $caminhoFinal

                );

                $stmtFiles->execute();
                $stmtFiles->close();
            }
        }
    }

    $acao = "Cadastro de leads";

    $stmtHistoricoCadastro = $mysqli->prepare(
        'INSERT INTO LEAD_HISTORICO (LEAD_ID, VENDEDOR_ID, tipo_acao) VALUES (?, ?, ?)'
    );
    $stmtHistoricoCadastro->bind_param(
        'iis',
        $id_lead,
        $_SESSION['id'],
        $acao
    );
    $stmtHistoricoCadastro->execute();



    echo json_encode([
        'status' => true,
        'msg' => 'Lead salvo com sucesso!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao salvar lead'
    ]);
}
