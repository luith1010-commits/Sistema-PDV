<?php
/**
 * API Dashboard - Retorna dados para o dashboard
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../auth/middleware.php';

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

// Data do dia atual
$dia_atual = date('d');
$mes_atual = date('m');
$ano_atual = date('Y');

// Total de vendas do dia
$query = "SELECT COALESCE(SUM(total), 0) as total FROM receitas WHERE DAY(data_venda) = ? AND MONTH(data_venda) = ? AND YEAR(data_venda) = ? AND status = 'concluida'";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $dia_atual, $mes_atual, $ano_atual);
$stmt->execute();
$result = $stmt->get_result();
$total_vendas = $result->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Total de serviços entregues do dia (REGRA: só contabiliza entregues)
$query = "SELECT COALESCE(SUM(valor_total), 0) as total FROM servicos WHERE DAY(data_entrada) = ? AND MONTH(data_entrada) = ? AND YEAR(data_entrada) = ? AND status = 'entregue'";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $dia_atual, $mes_atual, $ano_atual);
$stmt->execute();
$result = $stmt->get_result();
$total_servicos = $result->fetch_assoc()['total'] ?? 0;
$stmt->close();

// Total de despesas do dia
$query = "SELECT COALESCE(SUM(valor_despesa), 0) as total FROM despesas WHERE DAY(data_despesa) = ? AND MONTH(data_despesa) = ? AND YEAR(data_despesa) = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $dia_atual, $mes_atual, $ano_atual);
$stmt->execute();
$result = $stmt->get_result();
$total_despesas = $result->fetch_assoc()['total'] ?? 0;
$stmt->close();



// Vendas por mês (últimos 12 meses)
$meses = [];
$vendas_por_mes = [];
$servicos_por_mes = [];
$despesas_por_mes = [];

for ($i = 11; $i >= 0; $i--) {
    $mes = date('m', strtotime("-$i month"));
    $ano = date('Y', strtotime("-$i month"));
    $mes_nome = strftime('%b', mktime(0, 0, 0, $mes, 1));

    $meses[] = $mes_nome;

    // Vendas
    $query = "SELECT COALESCE(SUM(total), 0) as total FROM receitas WHERE MONTH(data_venda) = ? AND YEAR(data_venda) = ? AND status = 'concluida'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $mes, $ano);
    $stmt->execute();
    $result = $stmt->get_result();
    $vendas_por_mes[] = floatval($result->fetch_assoc()['total'] ?? 0);
    $stmt->close();

// Serviços entregues (REGRA: só contabiliza entregues)
    $query = "SELECT COALESCE(SUM(valor_total), 0) as total FROM servicos WHERE MONTH(data_entrada) = ? AND YEAR(data_entrada) = ? AND status = 'entregue'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $mes, $ano);
    $stmt->execute();
    $result = $stmt->get_result();
    $servicos_por_mes[] = floatval($result->fetch_assoc()['total'] ?? 0);
    $stmt->close();

    // Despesas
    $query = "SELECT COALESCE(SUM(valor_despesa), 0) as total FROM despesas WHERE MONTH(data_despesa) = ? AND YEAR(data_despesa) = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $mes, $ano);
    $stmt->execute();
    $result = $stmt->get_result();
    $despesas_por_mes[] = floatval($result->fetch_assoc()['total'] ?? 0);
    $stmt->close();
}

// Ranking de categorias que mais gastam
$ranking = [];

// Top despesas
$query = "SELECT nome, valor_despesa as valor, 'Despesa' as categoria FROM despesas WHERE MONTH(data_despesa) = ? AND YEAR(data_despesa) = ? ORDER BY valor_despesa DESC LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $mes_atual, $ano_atual);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $ranking[] = $row;
}
$stmt->close();

// Resposta
echo json_encode([
    'success' => true,
    'total_vendas' => floatval($total_vendas),
    'total_servicos' => floatval($total_servicos),
    'total_despesas' => floatval($total_despesas),
    'meses' => $meses,
    'vendas_por_mes' => $vendas_por_mes,
    'servicos_por_mes' => $servicos_por_mes,
    'despesas_por_mes' => $despesas_por_mes,
    'ranking' => $ranking
]);
