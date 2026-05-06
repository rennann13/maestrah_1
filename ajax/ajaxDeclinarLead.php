<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$id = (int) ($_POST['id'] ?? 0);
$motivo = trim($_POST['motivo'] ?? '');

if ($id <= 0 || $motivo === '') {
    echo json_encode([
        'status' => false,
        'msg' => 'Informe o motivo do declÃ­nio.'
    ]);
    exit;
}

$mysqli->begin_transaction();

try {
    $stmtUpdate = $mysqli->prepare("UPDATE leads SET DATA_DECLINACAO = NOW() WHERE id = ?");
    $stmtUpdate->bind_param('i', $id);
    $stmtUpdate->execute();

    $acaoCampo = 'Declinado';
    $descricao = $motivo;
    $dataAgendada = null;
    $tipoAcao = 'Lead declinado';

    $stmt = $mysqli->prepare("INSERT INTO lead_historico (lead_id, vendedor_id, acao, descricao, data_agendada, tipo_acao) VALUES(
        ?, ?, ?, ?, ?, ?
    )");

    $stmt->bind_param(
        'iissss',
        $id,
        $_SESSION['id'],
        $acaoCampo,
        $descricao,
        $dataAgendada,
        $tipoAcao
    );

    $stmt->execute();

    $mysqli->commit();

    echo json_encode([
        'status' => true,
        'msg' => 'Lead declinado com sucesso!'
    ]);
} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao declinar lead'
    ]);
}
