<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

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

try {
    $idCliente = 0;
    $stmtLead = $mysqli->prepare("SELECT ID_CLIENTE FROM leads WHERE id = ? LIMIT 1");
    if ($stmtLead) {
        $stmtLead->bind_param('i', $id);
        $stmtLead->execute();
        $resLead = $stmtLead->get_result();
        $rowLead = $resLead->fetch_assoc();
        $idCliente = (int) ($rowLead['ID_CLIENTE'] ?? 0);
        $stmtLead->close();
    }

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
        PARECER = ?
        WHERE id = ?
    ");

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
    $stmt->close();

    if ($idCliente > 0) {
        $stmtCliente = $mysqli->prepare("
            UPDATE clientes
            SET ORIGEM = ?,
                ORIGEM_CANAL = ?,
                RAZAO_SOCIAL = ?,
                NOME_FANTASIA = ?,
                CEL_TEL = ?,
                EMAIL = ?,
                CPF_CNPJ = ?,
                REPRESENTANTE = ?,
                CARGO = ?,
                PARECER = ?
            WHERE ID = ?
        ");

        if ($stmtCliente) {
            $stmtCliente->bind_param(
                'iissssssisi',
                $origem,
                $origem_canal,
                $razao,
                $fantasia,
                $telefone,
                $email,
                $cpf_cnpj,
                $representante,
                $cargo,
                $parecer,
                $idCliente
            );
            $stmtCliente->execute();
            $stmtCliente->close();
        }
    }

    $temArquivo = false;

    if (isset($_FILES['docs']['error']) && is_array($_FILES['docs']['error'])) {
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
                    $id,
                    $_SESSION['id'],
                    $nomeOriginal,
                    $caminhoFinal

                );

                $stmtFiles->execute();
                $stmtFiles->close();
            }
        }
    }

    echo json_encode([
        'status' => true,
        'msg' => 'Lead atualizado com sucesso!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao atulizar leads'
    ]);
}
