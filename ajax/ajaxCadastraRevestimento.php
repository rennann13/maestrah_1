<?php

require_once '../auth.php';

header('Content-Type: application/json');
include_once('../connection.php');

$nome = $_POST['nome'] ?? '';
$cod  = $_POST['cod'] ?? '';
$valorRaw = $_POST['valor'] ?? '';
// Remove tudo que nao for numero, ponto ou virgula
$valorLimpo = preg_replace('/[^\d,\.]/', '', $valorRaw);
if ($valorLimpo === '') {
    $valor = 0.0;
} else {
    // Remove separador de milhar e normaliza decimal
    $valorLimpo = str_replace('.', '', $valorLimpo);
    $valorLimpo = str_replace(',', '.', $valorLimpo);
    $valor = (float) $valorLimpo;
}

try{
    $stmt = $mysqli->prepare(
        "INSERT INTO revestimentos(
            nome,
            cod,
            valor
        )
        
        VALUES(
            ?, ?, ?
        )"
    );

    $stmt->bind_param(
        'ssd',
        $nome,
        $cod,
        $valor
    );

    $stmt->execute();

    echo json_encode([
        'status' => true,
        "msg" => 'Revestimento salvo com sucesso!'
    ]);
} catch(Exception $e){
    echo json_encode([
        'status' => false,
        'msg' => 'Erro ao salvar revestimento'
    ]);
}
