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

$email = '';
$senha = '';

if (is_array($jsonInput)) {
    $email = isset($jsonInput['email']) ? strtolower(trim($jsonInput['email'])) : '';
    $senha = isset($jsonInput['senha']) ? (string) $jsonInput['senha'] : '';
} else {
    $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $senha = isset($_POST['senha']) ? (string) $_POST['senha'] : '';
}

if ($email === '' || $senha === '') {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Email e senha sao obrigatorios.',
    ]);
    exit;
}

$stmt = $mysqli->prepare('SELECT id, nome, tipo_user, password FROM users WHERE email = ? LIMIT 1');

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao preparar consulta de usuario.',
    ]);
    exit;
}

$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($senha, $user['password'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Email ou senha invalidos.',
    ]);
    exit;
}

$token = bin2hex(random_bytes(32)); // 64 caracteres
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 day'));

$tokenStmt = $mysqli->prepare('
    INSERT INTO user_tokens (user_id, token, expires_at)
    VALUES (?, ?, ?)
');

if (!$tokenStmt) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao preparar gravacao do token.',
    ]);
    exit;
}

$tokenStmt->bind_param('iss', $user['id'], $token, $expiresAt);
$saved = $tokenStmt->execute();
$tokenStmt->close();

if (!$saved) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Nao foi possivel criar o token.',
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Login realizado com sucesso.',
    'data' => [
        'id' => (int) $user['id'],
        'nome' => $user['nome'],
        'tipo_user' => $user['tipo_user'],
        'token' => $token,
    ],
]);
