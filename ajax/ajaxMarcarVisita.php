<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$mysqli->begin_transaction();

$id = (int) $_GET['id'];

$dataVisita = $_POST['datavisita'] ?? '';

$acao = "Visita Marcada";

function hasUploadedFiles($filesKey)
{
    if (!isset($_FILES[$filesKey]) || !isset($_FILES[$filesKey]['error'])) {
        return false;
    }
    foreach ($_FILES[$filesKey]['error'] as $erro) {
        if ($erro === UPLOAD_ERR_OK) {
            return true;
        }
    }
    return false;
}

function salvarAnexosLead($mysqli, $id, $userId, $filesKey)
{
    if (!isset($_FILES[$filesKey]) || !isset($_FILES[$filesKey]['tmp_name'])) {
        return;
    }

    $diretorio = '../uploads/';
    if (!is_dir($diretorio)) {
        mkdir($diretorio, 0755, true);
    }

    foreach ($_FILES[$filesKey]['tmp_name'] as $key => $tmp_name) {
        if ($_FILES[$filesKey]['error'][$key] !== UPLOAD_ERR_OK) {
            continue;
        }

        $nomeOriginal = $_FILES[$filesKey]['name'][$key];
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
                $userId,
                $nomeOriginal,
                $caminhoFinal
            );
            $stmtFiles->execute();
            $stmtFiles->close();
        }
    }
}


try{
    if (trim($dataVisita) === '') {
        $mysqli->rollback();
        echo json_encode([
            'status' => false,
            'msg' => 'Informe a data da visita.'
        ]);
        exit;
    }

    $stmtCount = $mysqli->prepare("SELECT COUNT(*) AS total FROM anexos_leads WHERE lead_id = ?");
    $stmtCount->bind_param('i', $id);
    $stmtCount->execute();
    $resCount = $stmtCount->get_result();
    $rowCount = $resCount->fetch_assoc();
    $totalAnexos = (int) ($rowCount['total'] ?? 0);
    $stmtCount->close();

    $temNovosArquivos = hasUploadedFiles('docs');
    if ($totalAnexos === 0 && !$temNovosArquivos) {
        $mysqli->rollback();
        echo json_encode([
            'status' => false,
            'msg' => 'Anexos sÃ£o obrigatÃ³rios para agendar visita.'
        ]);
        exit;
    }

    $stmt = $mysqli->prepare("INSERT INTO lead_historico (lead_id, vendedor_id, data_agendada, tipo_acao) VALUES(
        ?, ?, ?, ?
    )");

    $stmt->bind_param(
        'iiss',
        $id,
        $_SESSION['id'],
        $dataVisita,
        $acao
    );

    $stmt->execute();

    $stmtUpdate = $mysqli->prepare("UPDATE leads SET DATA_VISITA = ? WHERE ID = ?");
    $stmtUpdate->bind_param('si', $dataVisita, $id);
    $stmtUpdate->execute();

    if ($temNovosArquivos) {
        salvarAnexosLead($mysqli, $id, $_SESSION['id'], 'docs');
    }

    $mysqli->commit();

    echo json_encode([
        'status' => true,
        'msg' => 'Visita marcada com sucesso!'
    ]);
    
} catch (Exception $e){
    $mysqli->rollback();
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao marcar visita leads'
    ]);
}
