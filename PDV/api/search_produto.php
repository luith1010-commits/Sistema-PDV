<?php
/**
 * API - Buscar Produto por Código de Barras ou QRCode
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

$codigo = $_GET['codigo'] ?? '';

if (empty($codigo)) {
    echo json_encode(['success' => false, 'message' => 'Código não fornecido']);
    exit;
}

// Busca por código de barras ou QRCode
$query = "SELECT id, nome_produto, modelo, valor_final, quantidade FROM estoque WHERE (codigo_barras = ? OR qrcode = ?) AND status = 'ativo' LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $codigo, $codigo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $produto = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'produto' => $produto
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Produto não encontrado']);
}

$stmt->close();
