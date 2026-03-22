<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Verificação de Dados</h1>";

$query_receitas = "SELECT COUNT(*) as total, SUM(total) as soma FROM receitas";
$result = $conn->query($query_receitas);
$row = $result->fetch_assoc();
echo "<p>Receitas: {$row['total']} registros, Total: R$ " . number_format($row['soma'], 2, ',', '.') . "</p>";

$query_servicos = "SELECT COUNT(*) as total, SUM(valor_total) as soma FROM servicos";
$result = $conn->query($query_servicos);
$row = $result->fetch_assoc();
echo "<p>Serviços: {$row['total']} registros, Total: R$ " . number_format($row['soma'], 2, ',', '.') . "</p>";

$query_despesas = "SELECT COUNT(*) as total, SUM(valor_despesa) as soma FROM despesas";
$result = $conn->query($query_despesas);
$row = $result->fetch_assoc();
echo "<p>Despesas: {$row['total']} registros, Total: R$ " . number_format($row['soma'], 2, ',', '.') . "</p>";

$query_estoque = "SELECT COUNT(*) as total, SUM(valor_final * quantidade) as soma FROM estoque WHERE status = 'ativo'";
$result = $conn->query($query_estoque);
$row = $result->fetch_assoc();
echo "<p>Estoque: {$row['total']} registros, Valor Total: R$ " . number_format($row['soma'], 2, ',', '.') . "</p>";
?>
