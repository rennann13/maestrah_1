<?php

require_once '../auth.php';

header('Content-Type: application/json');

require('../connection.php');

$sql = "SELECT 
    l.*,
    COALESCE(c.ORIGEM, l.ORIGEM) AS ORIGEM,
    COALESCE(c.ORIGEM_CANAL, l.ORIGEM_CANAL) AS ORIGEM_CANAL,
    COALESCE(c.RAZAO_SOCIAL, l.RAZAO_SOCIAL) AS RAZAO_SOCIAL,
    COALESCE(c.CEL_TEL, l.CEL_TEL) AS CEL_TEL,
    COALESCE(c.EMAIL, l.EMAIL) AS EMAIL
    FROM leads l
    LEFT JOIN clientes c ON c.ID = l.ID_CLIENTE
    ORDER BY l.CRIADO_EM DESC";

$result = $mysqli->query($sql);

$leads = [];

while($row = $result->fetch_assoc()){
    $leads[] = $row;
}

echo json_encode($leads, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
