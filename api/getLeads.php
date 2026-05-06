<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Metodo nao permitido. Use POST.',
    ]);
    exit;
}

$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);

$token = '';
if (is_array($jsonInput) && isset($jsonInput['token'])) {
    $token = trim((string) $jsonInput['token']);
} elseif (isset($_POST['token'])) {
    $token = trim((string) $_POST['token']);
}

if ($token === '') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Token obrigatorio.',
    ]);
    exit;
}

$tokenStmt = $mysqli->prepare('
    SELECT ut.user_id, u.tipo_user
    FROM user_tokens ut
    INNER JOIN users u ON u.id = ut.user_id
    WHERE ut.token = ?
      AND ut.expires_at > NOW()
    LIMIT 1
');

if (!$tokenStmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao preparar validacao do token.',
    ]);
    exit;
}

$tokenStmt->bind_param('s', $token);
$tokenStmt->execute();
$tokenResult = $tokenStmt->get_result();
$authUser = $tokenResult->fetch_assoc();
$tokenStmt->close();

if (!$authUser) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Token invalido ou expirado.',
    ]);
    exit;
}

$userId = (int) $authUser['user_id'];
$tipoUser = (int) $authUser['tipo_user'];

if ($tipoUser === 4) {
    $leadsStmt = $mysqli->prepare('SELECT * FROM leads ORDER BY ID DESC');
} elseif ($tipoUser === 1) {
    $leadsStmt = $mysqli->prepare('SELECT * FROM leads WHERE VENDEDOR = ? ORDER BY ID DESC');
} else {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Usuario sem permissao para listar leads.',
    ]);
    exit;
}

if (!$leadsStmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao preparar consulta de leads.',
    ]);
    exit;
}

if ($tipoUser === 1) {
    $leadsStmt->bind_param('i', $userId);
}

$leadsStmt->execute();
$leadsResult = $leadsStmt->get_result();

$leads = [];
while ($lead = $leadsResult->fetch_assoc()) {
    $leads[] = $lead;
}

$leadsStmt->close();

echo json_encode([
    'success' => true,
    'message' => 'Leads carregados com sucesso.',
    'data' => [
        'user_id' => $userId,
        'tipo_user' => $tipoUser,
        'leads' => $leads,
    ],
]);
