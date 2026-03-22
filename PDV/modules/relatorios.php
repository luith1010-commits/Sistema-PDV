<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../auth/middleware.php';

requireAuth();

$tipo = $_GET['tipo'] ?? 'vendas';
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-d');

$relatorio = [];
$total = 0;
$valor_total = 0;
$titulo = '';

// Buscar dados baseado no tipo
if ($tipo === 'vendas') {
    $titulo = 'Relatório de Vendas';
    $query = "SELECT r.*, c.nome as cliente_nome FROM receitas r 
              JOIN clientes c ON r.id_cliente = c.id 
              WHERE DATE(r.data_venda) BETWEEN ? AND ? AND r.status = 'concluida'
              ORDER BY r.data_venda DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $data_inicio, $data_fim);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $relatorio[] = $row;
        $total += $row['total'];
    }
    $stmt->close();
} elseif ($tipo === 'servicos') {
    $titulo = 'Relatório de Serviços';
    $query = "SELECT s.* FROM servicos s 
              WHERE DATE(s.data_entrada) BETWEEN ? AND ? AND s.status != 'cancelada'
              ORDER BY s.data_entrada DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $data_inicio, $data_fim);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $relatorio[] = $row;
        $total += $row['valor_total'];
    }
    $stmt->close();
} elseif ($tipo === 'estoque') {
    $titulo = 'Relatório de Estoque';
    $query = "SELECT * FROM estoque WHERE status = 'ativo' ORDER BY nome_produto";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    $valor_total_fornecedor = 0;
    $valor_total_final = 0;
    while ($row = $result->fetch_assoc()) {
        $relatorio[] = $row;
        $total += $row['quantidade'];
        $valor_total_fornecedor += $row['valor_fornecedor'] * $row['quantidade'];
        $valor_total_final += $row['valor_final'] * $row['quantidade'];
        $valor_total += $row['valor_final'] * $row['quantidade'];
    }
    $stmt->close();
} elseif ($tipo === 'despesas') {
    $titulo = 'Relatório de Despesas';
    $query = "SELECT * FROM despesas
              WHERE DATE(data_despesa) BETWEEN ? AND ?
              ORDER BY data_despesa DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $data_inicio, $data_fim);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $relatorio[] = $row;
        $total += $row['valor_despesa'];
    }
    $stmt->close();
} elseif ($tipo === 'balancete') {
    $titulo = 'Balancete';
    // Calcular totais de receitas, serviços, despesas e valor do estoque (todos os dados, não filtrados por período ou status)
    $query_receitas = "SELECT SUM(total) as total_receitas FROM receitas";
    $stmt = $conn->prepare($query_receitas);
    $stmt->execute();
    $result = $stmt->get_result();
    $receitas = $result->fetch_assoc()['total_receitas'] ?? 0;
    $stmt->close();

$query_servicos = "SELECT SUM(valor_total) as total_servicos FROM servicos WHERE status = 'entregue'";
    $stmt = $conn->prepare($query_servicos);
    $stmt->execute();
    $result = $stmt->get_result();
    $servicos = $result->fetch_assoc()['total_servicos'] ?? 0;
    $stmt->close();

    $query_despesas = "SELECT SUM(valor_despesa) as total_despesas FROM despesas";
    $stmt = $conn->prepare($query_despesas);
    $stmt->execute();
    $result = $stmt->get_result();
    $despesas = $result->fetch_assoc()['total_despesas'] ?? 0;
    $stmt->close();

    $query_estoque = "SELECT SUM(valor_final * quantidade) as valor_estoque FROM estoque WHERE status = 'ativo'";
    $stmt = $conn->prepare($query_estoque);
    $stmt->execute();
    $result = $stmt->get_result();
    $estoque = $result->fetch_assoc()['valor_estoque'] ?? 0;
    $stmt->close();

    // Debug: mostrar valores calculados
    echo "<!-- Debug Balancete: Receitas=$receitas, Serviços=$servicos, Despesas=$despesas, Estoque=$estoque -->";

    $relatorio = [
        ['conta' => 'Receitas (Vendas)', 'debito' => $receitas, 'credito' => 0],
        ['conta' => 'Receitas (Serviços)', 'debito' => $servicos, 'credito' => 0],
        ['conta' => 'Despesas', 'debito' => 0, 'credito' => $despesas],
        ['conta' => 'Estoque', 'debito' => $estoque, 'credito' => 0]
    ];

    $total_debito = $receitas + $servicos + $estoque;
    $total_credito = $despesas;
} elseif ($tipo === 'balanco') {
    $titulo = 'Balanço Patrimonial';
    // Calcular ativos, passivos e patrimônio líquido (todos os dados, não filtrados por período ou status)
    $query_estoque = "SELECT SUM(valor_final * quantidade) as valor_estoque FROM estoque WHERE status = 'ativo'";
    $stmt = $conn->prepare($query_estoque);
    $stmt->execute();
    $result = $stmt->get_result();
    $estoque = $result->fetch_assoc()['valor_estoque'] ?? 0;
    $stmt->close();

    $query_receitas = "SELECT SUM(total) as total_receitas FROM receitas";
    $stmt = $conn->prepare($query_receitas);
    $stmt->execute();
    $result = $stmt->get_result();
    $receitas = $result->fetch_assoc()['total_receitas'] ?? 0;
    $stmt->close();

$query_servicos = "SELECT SUM(valor_total) as total_servicos FROM servicos WHERE status = 'entregue'";
    $stmt = $conn->prepare($query_servicos);
    $stmt->execute();
    $result = $stmt->get_result();
    $servicos = $result->fetch_assoc()['total_servicos'] ?? 0;
    $stmt->close();

    $query_despesas = "SELECT SUM(valor_despesa) as total_despesas FROM despesas";
    $stmt = $conn->prepare($query_despesas);
    $stmt->execute();
    $result = $stmt->get_result();
    $despesas = $result->fetch_assoc()['total_despesas'] ?? 0;
    $stmt->close();

    $ativo_circulante = $estoque;
    $ativo_nao_circulante = 0; // Não temos dados para ativos não circulantes
    $total_ativo = $ativo_circulante + $ativo_nao_circulante;

    $passivo_circulante = 0; // Não temos dados para passivos
    $passivo_nao_circulante = 0;
    $total_passivo = $passivo_circulante + $passivo_nao_circulante;

    $lucro_prejuizo = ($receitas + $servicos) - $despesas;
    $patrimonio_liquido = $lucro_prejuizo;
    $total_passivo_pl = $total_passivo + $patrimonio_liquido;

    $total = $total_ativo; // Definir o total para exibição no campo "Total" azul

    $relatorio = [
        'ativo' => [
            ['conta' => 'Ativo Circulante', 'valor' => $ativo_circulante],
            ['conta' => 'Estoque', 'valor' => $estoque],
            ['conta' => 'Ativo Não Circulante', 'valor' => $ativo_nao_circulante],
            ['conta' => 'Total do Ativo', 'valor' => $total_ativo, 'total' => true]
        ],
        'passivo' => [
            ['conta' => 'Passivo Circulante', 'valor' => $passivo_circulante],
            ['conta' => 'Passivo Não Circulante', 'valor' => $passivo_nao_circulante],
            ['conta' => 'Patrimônio Líquido', 'valor' => $patrimonio_liquido],
            ['conta' => 'Lucro/Prejuízo do Período', 'valor' => $lucro_prejuizo],
            ['conta' => 'Total do Passivo + PL', 'valor' => $total_passivo_pl, 'total' => true]
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Cell PDV</title>
<?php require_once __DIR__ . '/../includes/head.php'; ?>
    <style>
        @media print {
            body {
                background: white;
            }
            .no-print {
                display: none;
            }
            .print-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
            }
            .print-header .left-section {
                text-align: left;
            }
            .print-header .right-section {
                text-align: right;
            }
        }
    </style>
</head>

<body class="bg-gray-50 dark:bg-gray-900">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="flex">
        <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

        <main class="flex-1 pt-20 md:pt-0 min-h-screen">
            <div class="md:hidden fixed top-20 left-4 z-20">
                <button id="sidebar-toggle" class="p-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div class="p-4 md:p-8">
                <!-- Filtros -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 mb-8 no-print">
                    <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-6">Relatórios</h2>
                    
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <!-- Tipo de Relatório -->
                        <div>
                            <label class="block text-sm font-semibold mb-2">Tipo</label>
                            <select name="tipo" onchange="this.form.submit()" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                                <option value="vendas" <?= $tipo === 'vendas' ? 'selected' : '' ?>>Vendas</option>
                                <option value="servicos" <?= $tipo === 'servicos' ? 'selected' : '' ?>>Serviços</option>
                                <option value="estoque" <?= $tipo === 'estoque' ? 'selected' : '' ?>>Estoque</option>
                                <option value="despesas" <?= $tipo === 'despesas' ? 'selected' : '' ?>>Despesas</option>
                                <option value="balancete" <?= $tipo === 'balancete' ? 'selected' : '' ?>>Balancete</option>
                                <option value="balanco" <?= $tipo === 'balanco' ? 'selected' : '' ?>>Balanço Patrimonial</option>
                            </select>
                        </div>

                        <!-- Data Início -->
                        <?php if ($tipo !== 'estoque'): ?>
                            <div>
                                <label class="block text-sm font-semibold mb-2">Data Início</label>
                                <input type="date" name="data_inicio" value="<?= $data_inicio ?>" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                            </div>

                            <!-- Data Fim -->
                            <div>
                                <label class="block text-sm font-semibold mb-2">Data Fim</label>
                                <input type="date" name="data_fim" value="<?= $data_fim ?>" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                            </div>
                        <?php endif; ?>

                        <!-- Botões -->
                        <div class="flex items-end space-x-2">
                            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                                <i class="fas fa-filter mr-2"></i>Filtrar
                            </button>
                            <button type="button" onclick="window.print()" class="flex-1 bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg transition">
                                <i class="fas fa-print mr-2"></i>Imprimir
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Relatório -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8">
                    <!-- Cabeçalho Relatório -->
                    <div class="print-header mb-8 border-b-2 border-gray-300 dark:border-gray-600 pb-6">
                        <div class="left-section">
                            <h1 class="text-2xl font-bold text-gray-800 dark:text-white"><?= $titulo ?></h1>
                        </div>
                        <div class="right-section">
                            <?php if ($tipo !== 'estoque'): ?>
                                <p class="text-sm text-gray-500 dark:text-gray-500">
                                    Período: <?= date('d/m/Y', strtotime($data_inicio)) ?> a <?= date('d/m/Y', strtotime($data_fim)) ?>
                                </p>
                            <?php endif; ?>
                            <p class="text-sm text-gray-500 dark:text-gray-500">Emitido em: <?= date('d/m/Y H:i') ?></p>
                        </div>
                    </div>

                    <!-- Conteúdo Relatório -->
                    <?php if ($tipo === 'vendas'): ?>
                        <table class="w-full text-sm mb-8">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b-2">
                                <tr>
                                    <th class="px-4 py-3 text-left">Data</th>
                                    <th class="px-4 py-3 text-left">Cliente</th>
                                    <th class="px-4 py-3 text-left">Produto</th>
                                    <th class="px-4 py-3 text-center">Qtd</th>
                                    <th class="px-4 py-3 text-right">Valor Unit.</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relatorio as $r): ?>
                                    <tr class="border-b dark:border-gray-600">
                                        <td class="px-4 py-3"><?= date('d/m/Y H:i', strtotime($r['data_venda'])) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['cliente_nome']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['nome_produto']) ?></td>
                                        <td class="px-4 py-3 text-center"><?= $r['quantidade'] ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['valor_produto'], 2, ',', '.') ?></td>
                                        <td class="px-4 py-3 text-right font-semibold">R$ <?= number_format($r['total'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                    <?php elseif ($tipo === 'servicos'): ?>
                        <table class="w-full text-sm mb-8">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b-2">
                                <tr>
                                    <th class="px-4 py-3 text-left">O.S.</th>
                                    <th class="px-4 py-3 text-left">Cliente</th>
                                    <th class="px-4 py-3 text-left">Aparelho</th>
                                    <th class="px-4 py-3 text-right">Mão de Obra</th>
                                    <th class="px-4 py-3 text-right">Peças</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relatorio as $r): ?>
                                    <tr class="border-b dark:border-gray-600">
                                        <td class="px-4 py-3 font-bold text-blue-600"><?= htmlspecialchars($r['numero_os']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['nome_cliente']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['aparelho']) ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['valor_mao_obra'], 2, ',', '.') ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['valor_pecas'], 2, ',', '.') ?></td>
                                        <td class="px-4 py-3 text-right font-semibold">R$ <?= number_format($r['valor_total'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                    <?php elseif ($tipo === 'estoque'): ?>
                        <table class="w-full text-sm mb-8">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b-2">
                                <tr>
                                    <th class="px-4 py-3 text-left">Produto</th>
                                    <th class="px-4 py-3 text-left">Modelo</th>
                                    <th class="px-4 py-3 text-center">Quantidade</th>
                                    <th class="px-4 py-3 text-right">Valor Fornecedor</th>
                                    <th class="px-4 py-3 text-right">Valor Final</th>
                                    <th class="px-4 py-3 text-right">Total em Estoque</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relatorio as $r): ?>
                                    <tr class="border-b dark:border-gray-600">
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['nome_produto']) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['modelo']) ?></td>
                                        <td class="px-4 py-3 text-center"><?= $r['quantidade'] ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['valor_fornecedor'], 2, ',', '.') ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['valor_final'], 2, ',', '.') ?></td>
                                        <td class="px-4 py-3 text-right font-semibold">R$ <?= number_format($r['valor_final'] * $r['quantidade'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                    <?php elseif ($tipo === 'despesas'): ?>
                        <table class="w-full text-sm mb-8">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b-2">
                                <tr>
                                    <th class="px-4 py-3 text-left">Data</th>
                                    <th class="px-4 py-3 text-left">Nome</th>
                                    <th class="px-4 py-3 text-left">Descrição</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                    <th class="px-4 py-3 text-right">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relatorio as $r): ?>
                                    <tr class="border-b dark:border-gray-600">
                                        <td class="px-4 py-3"><?= date('d/m/Y', strtotime($r['data_despesa'])) ?></td>
                                        <td class="px-4 py-3"><?= htmlspecialchars($r['nome']) ?></td>
                                        <td class="px-4 py-3 text-xs"><?= htmlspecialchars(substr($r['descricao'] ?? '', 0, 40)) ?></td>
                                        <td class="px-4 py-3 text-center"><span class="text-xs px-2 py-1 rounded <?= $r['status'] === 'pago' ? 'bg-green-100' : 'bg-yellow-100' ?>"><?= ucfirst($r['status']) ?></span></td>
                                        <td class="px-4 py-3 text-right font-semibold">R$ <?= number_format($r['valor_despesa'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                    <?php elseif ($tipo === 'balancete'): ?>
                        <table class="w-full text-sm mb-8">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b-2">
                                <tr>
                                    <th class="px-4 py-3 text-left">Conta</th>
                                    <th class="px-4 py-3 text-right">Débito</th>
                                    <th class="px-4 py-3 text-right">Crédito</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relatorio as $r): ?>
                                    <tr class="border-b dark:border-gray-600">
                                        <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($r['conta']) ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['debito'], 2, ',', '.') ?></td>
                                        <td class="px-4 py-3 text-right">R$ <?= number_format($r['credito'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="border-t-2 border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700">
                                    <td class="px-4 py-3 font-bold">TOTAL</td>
                                    <td class="px-4 py-3 text-right font-bold">R$ <?= number_format($total_debito, 2, ',', '.') ?></td>
                                    <td class="px-4 py-3 text-right font-bold">R$ <?= number_format($total_credito, 2, ',', '.') ?></td>
                                </tr>
                            </tbody>
                        </table>

                    <?php elseif ($tipo === 'balanco'): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                            <!-- Ativo -->
                            <div>
                                <h3 class="text-lg font-bold mb-4 text-center">ATIVO</h3>
                                <table class="w-full text-sm">
                                    <tbody>
                                        <?php foreach ($relatorio['ativo'] as $item): ?>
                                            <tr class="border-b dark:border-gray-600">
                                                <td class="px-4 py-2 <?= isset($item['total']) ? 'font-bold' : '' ?>"><?= htmlspecialchars($item['conta']) ?></td>
                                                <td class="px-4 py-2 text-right <?= isset($item['total']) ? 'font-bold' : '' ?>">R$ <?= number_format($item['valor'], 2, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Passivo + Patrimônio Líquido -->
                            <div>
                                <h3 class="text-lg font-bold mb-4 text-center">PASSIVO + PATRIMÔNIO LÍQUIDO</h3>
                                <table class="w-full text-sm">
                                    <tbody>
                                        <?php foreach ($relatorio['passivo'] as $item): ?>
                                            <tr class="border-b dark:border-gray-600">
                                                <td class="px-4 py-2 <?= isset($item['total']) ? 'font-bold' : '' ?>"><?= htmlspecialchars($item['conta']) ?></td>
                                                <td class="px-4 py-2 text-right <?= isset($item['total']) ? 'font-bold' : '' ?>">R$ <?= number_format($item['valor'], 2, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Totalizações -->
                    <div class="border-t-2 border-gray-300 dark:border-gray-600 pt-6">
                        <div class="flex justify-end mb-6">
                            <div class="text-right">
                                <?php if ($tipo === 'estoque'): ?>
                                    <p class="text-gray-600 dark:text-gray-400 mb-2">Valor Total Fornecedor:</p>
                                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400 mb-3">
                                        R$ <?= number_format($valor_total_fornecedor, 2, ',', '.') ?>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-400 mb-2">Valor Total Final:</p>
                                    <p class="text-2xl font-bold text-purple-600 dark:text-purple-400 mb-3">
                                        R$ <?= number_format($valor_total_final, 2, ',', '.') ?>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-400 mb-2">Valor Total Estoque:</p>
                                    <p class="text-2xl font-bold text-green-600 dark:text-green-400 mb-3">
                                        R$ <?= number_format($valor_total, 2, ',', '.') ?>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-400 mb-2">Total de Itens:</p>
                                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                                        <?= $total ?> un.
                                    </p>
                                <?php else: ?>
                                    <p class="text-gray-600 dark:text-gray-400 mb-2">Total:</p>
                                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">
                                        R$ <?= number_format($total, 2, ',', '.') ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Rodapé -->
                    <div class="border-t border-gray-300 dark:border-gray-600 pt-6 mt-6 text-center text-xs text-gray-500 dark:text-gray-500">
                        <p></p>
                    </div>
                </div>
            </div>

            <?php require_once __DIR__ . '/../includes/footer.php'; ?>
        </main>
    </div>
</body>

</html>
