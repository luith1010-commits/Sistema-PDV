<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../auth/middleware.php';

requireAuth();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = '';
$error = '';

$venda_realizada = false;
$dados_venda = null;
$itens_venda = [];

// Imprimir venda
if ($action === 'print' && isset($_GET['id']) && isset($_GET['data'])) {
    $id_cliente = intval($_GET['id']);
    $data_venda = $_GET['data'];
    // Busca todos os itens da venda
    $stmt = $conn->prepare("SELECT r.*, c.nome as cliente_nome FROM receitas r JOIN clientes c ON r.id_cliente = c.id WHERE r.id_cliente = ? AND r.data_venda = ? ORDER BY r.data_venda");
    $stmt->bind_param("is", $id_cliente, $data_venda);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $itens_venda = [];
        $total_venda = 0;
        $cliente_nome = '';
        $documento = '';
        $contato = '';
        while ($row = $result->fetch_assoc()) {
            $itens_venda[] = $row;
            $total_venda += $row['total'];
            $cliente_nome = $row['cliente_nome'];
            $documento = $row['documento_cliente'];
            $contato = $row['contato_cliente'];
        }
        $stmt->close();

        $dados_venda = [
            'cliente' => $cliente_nome,
            'documento' => $documento,
            'contato' => $contato,
            'data' => date('d/m/Y H:i:s', strtotime($data_venda)),
            'itens' => array_map(function($i) {
                return [
                    'nome' => $i['nome_produto'],
                    'quantidade' => $i['quantidade'],
                    'valor_unitario' => $i['valor_produto'],
                    'subtotal' => $i['total']
                ];
            }, $itens_venda),
            'total' => $total_venda
        ];
        $venda_realizada = true;
    } else {
        $error = 'Venda não encontrada!';
    }
}
$action = $action === 'print' ? 'list' : $action;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id_cliente = intval($_POST['id_cliente'] ?? 0);
    
    // Processar carrinho
    if ($_POST['action'] === 'finalizar_venda') {
        $produtos = json_decode($_POST['produtos_json'] ?? '[]', true);
        
        if ($id_cliente <= 0) {
            $error = 'Cliente é obrigatório!';
        } elseif (empty($produtos)) {
            $error = 'Adicione pelo menos um produto!';
        } else {
            // Busca dados do cliente
            $stmt = $conn->prepare("SELECT id, nome, documento, contato1, contato2 FROM clientes WHERE id = ?");
            $stmt->bind_param("i", $id_cliente);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $cliente = $result->fetch_assoc();
                $stmt->close();
                
                $venda_realizada = true;
                $total_venda = 0;
                $dados_venda = [
                    'cliente' => $cliente['nome'],
                    'documento' => $cliente['documento'],
                    'contato' => $cliente['contato1'],
                    'data' => date('d/m/Y H:i:s'),
                    'itens' => []
                ];
                
                // Verificar estoque antes de processar a venda
                $estoque_insuficiente = [];
                foreach ($produtos as $produto) {
                    $codigo_barras = $produto['codigo_barras'] ?? null;
                    $qrcode = $produto['qrcode'] ?? null;
                    $quantidade = intval($produto['quantidade']);

                    if ($codigo_barras || $qrcode) {
                        $stmt_check = $conn->prepare("SELECT id, quantidade FROM estoque WHERE (codigo_barras = ? OR qrcode = ?) AND status = 'ativo' LIMIT 1");
                        $stmt_check->bind_param("ss", $codigo_barras, $qrcode);
                        $stmt_check->execute();
                        $result_check = $stmt_check->get_result();

                        if ($result_check->num_rows === 1) {
                            $estoque_item = $result_check->fetch_assoc();
                            if ($estoque_item['quantidade'] < $quantidade) {
                                $estoque_insuficiente[] = $produto['nome'] . " (disponível: {$estoque_item['quantidade']})";
                            }
                        }
                        $stmt_check->close();
                    }
                }

                if (!empty($estoque_insuficiente)) {
                    $error = 'Estoque insuficiente para: ' . implode(', ', $estoque_insuficiente);
                } else {
                    // Insere cada item da venda e atualiza estoque
                    foreach ($produtos as $produto) {
                        $nome_produto = $produto['nome'];
                        $valor_unitario = floatval($produto['valor']);
                        $quantidade = intval($produto['quantidade']);
                        $subtotal = $valor_unitario * $quantidade;
                        $codigo_barras = $produto['codigo_barras'] ?? null;
                        $qrcode = $produto['qrcode'] ?? null;

                        $stmt2 = $conn->prepare("INSERT INTO receitas (id_cliente, documento_cliente, contato_cliente, codigo_barras, qrcode, nome_produto, valor_produto, quantidade, total, data_venda) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $stmt2->bind_param("isssssidi", $id_cliente, $cliente['documento'], $cliente['contato1'], $codigo_barras, $qrcode, $nome_produto, $valor_unitario, $quantidade, $subtotal);

                        if ($stmt2->execute()) {
                            $dados_venda['itens'][] = [
                                'nome' => $nome_produto,
                                'quantidade' => $quantidade,
                                'valor_unitario' => $valor_unitario,
                                'subtotal' => $subtotal
                            ];
                            $total_venda += $subtotal;

                            // Deduzir do estoque se houver código
                            if ($codigo_barras || $qrcode) {
                                $stmt_update = $conn->prepare("UPDATE estoque SET quantidade = quantidade - ? WHERE (codigo_barras = ? OR qrcode = ?) AND status = 'ativo'");
                                $stmt_update->bind_param("iss", $quantidade, $codigo_barras, $qrcode);
                                $stmt_update->execute();
                                $stmt_update->close();
                            }
                        }
                        $stmt2->close();
                    }
                }
                
                $dados_venda['total'] = $total_venda;
            } else {
                $error = 'Cliente não encontrado!';
                $stmt->close();
            }
        }
    }
}

// Deletar
if ($action === 'delete' && isset($_GET['id']) && isset($_GET['data'])) {
    $id_cliente = intval($_GET['id']);
    $data_venda = $_GET['data'];

    // Primeiro, buscar os itens da venda para restaurar o estoque
    $stmt_select = $conn->prepare("SELECT codigo_barras, qrcode, quantidade FROM receitas WHERE id_cliente = ? AND data_venda = ? AND status = 'concluida'");
    $stmt_select->bind_param("is", $id_cliente, $data_venda);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();

    $itens_venda = [];
    while ($row = $result_select->fetch_assoc()) {
        $itens_venda[] = $row;
    }
    $stmt_select->close();

    // Cancelar a venda
    $stmt = $conn->prepare("UPDATE receitas SET status = 'cancelada' WHERE id_cliente = ? AND data_venda = ?");
    $stmt->bind_param("is", $id_cliente, $data_venda);
    if ($stmt->execute()) {
        $message = 'Venda cancelada com sucesso!';

        // Restaurar estoque para cada item
        foreach ($itens_venda as $item) {
            if ($item['codigo_barras'] || $item['qrcode']) {
                $stmt_restore = $conn->prepare("UPDATE estoque SET quantidade = quantidade + ? WHERE (codigo_barras = ? OR qrcode = ?) AND status = 'ativo'");
                $stmt_restore->bind_param("iss", $item['quantidade'], $item['codigo_barras'], $item['qrcode']);
                $stmt_restore->execute();
                $stmt_restore->close();
            }
        }
    } else {
        $error = 'Erro ao cancelar venda.';
    }
    $stmt->close();
    $action = 'list';
}

// Listar vendas (agrupadas por venda)
$vendas = [];
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $query = "SELECT r.id_cliente, r.data_venda, c.nome as cliente_nome, SUM(r.total) as total, COUNT(*) as itens FROM receitas r JOIN clientes c ON r.id_cliente = c.id WHERE r.status = 'concluida'";
    if (!empty($search)) {
        $search = "%$search%";
        $query .= " AND (c.nome LIKE ? OR r.nome_produto LIKE ?)";
        $stmt = $conn->prepare($query . " GROUP BY r.id_cliente, r.data_venda ORDER BY r.data_venda DESC");
        $stmt->bind_param("ss", $search, $search);
    } else {
        $stmt = $conn->prepare($query . " GROUP BY r.id_cliente, r.data_venda ORDER BY r.data_venda DESC");
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $vendas[] = $row;
    }
    $stmt->close();
}

// Buscar clientes para autocomplete
$clientes = [];
$stmt = $conn->prepare("SELECT id, nome, documento FROM clientes WHERE status = 'ativo' ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas - Cell PDV</title>
<?php require_once __DIR__ . '/../includes/head.php'; ?>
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
                <!-- Mensagens -->
                <?php if ($message): ?>
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg flex items-center">
                        <i class="fas fa-check-circle mr-3"></i>
                        <span><?= htmlspecialchars($message) ?></span>
                    </div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Cupom de Venda Não Fiscal -->
                <?php if ($venda_realizada && $dados_venda): ?>
                    <div class="mb-8 max-w-md mx-auto bg-white dark:bg-gray-800 border-2 border-green-500 rounded-lg shadow-lg p-6">
                        <div id="cupom" class="space-y-3 text-sm font-mono">
                            <!-- Cabeçalho com Logo à Direita e Dados à Esquerda -->
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <h2 class="text-lg font-bold text-gray-800 dark:text-white">STILO CELL</h2>
                                    <p class="text-xs text-gray-600 dark:text-gray-400">Assistência Técnica</p>
                                    <p class="text-xs text-gray-600 dark:text-gray-400">WhatsApp: 41 9 9934-3102</p>
                                </div>
                                <div>
                                    <img src="../assets/images/cuponos2.png" alt="STILO CELL" class="h-24 w-24 object-contain">
                                </div>
                            </div>

                            <!-- Título Cupom -->
                            <div class="text-center">
                                <p class="text-base font-bold text-gray-800 dark:text-white">CUPOM</p>
                            </div>

                            <!-- Data e Hora -->
                            <div class="text-right text-xs text-gray-600 dark:text-gray-400">
                                <?= $dados_venda['data'] ?>
                            </div>

                            <!-- Linha Divisória -->
                            <div class="border-t-2 border-gray-300 dark:border-gray-600"></div>

                            <!-- Dados do Cliente -->
                            <div class="text-xs text-gray-700 dark:text-gray-300 space-y-1">
                                <p><strong>Cliente:</strong> <?= htmlspecialchars($dados_venda['cliente']) ?></p>
                                <p><strong>CPF/CNPJ:</strong> <?= htmlspecialchars($dados_venda['documento']) ?></p>
                                <p><strong>Contato:</strong> <?= htmlspecialchars($dados_venda['contato']) ?></p>
                            </div>

                            <!-- Linha Divisória -->
                            <div class="border-t-2 border-gray-300 dark:border-gray-600"></div>

                            <!-- Itens do Cupom (Otimizado) -->
                            <div class="text-xs text-gray-700 dark:text-gray-300 space-y-2">
                                <!-- Cabeçalho da Tabela -->
                                <div class="flex justify-between font-bold border-b border-gray-300">
                                    <span class="flex-1">Descrição</span>
                                    <div class="flex space-x-1">
                                        <span class="w-6 text-center">Qtd</span>
                                        <span class="w-16 text-right">Valor</span>
                                        <span class="w-16 text-right">Total</span>
                                    </div>
                                </div>

                                <!-- Itens -->
                                <?php foreach ($dados_venda['itens'] as $item): ?>
                                    <div>
                                        <div class="flex justify-between">
                                            <span class="flex-1"><?= htmlspecialchars($item['nome']) ?></span>
                                            <div class="flex space-x-1">
                                                <span class="w-6 text-center"><?= $item['quantidade'] ?></span>
                                                <span class="w-16 text-right">R$ <?= number_format($item['valor_unitario'], 2, ',', '.') ?></span>
                                                <span class="w-16 text-right font-semibold">R$ <?= number_format($item['subtotal'], 2, ',', '.') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Linha Divisória -->
                            <div class="border-t-2 border-gray-300 dark:border-gray-600"></div>

                            <!-- Total -->
                            <div class="flex justify-between text-sm font-bold text-gray-800 dark:text-white pt-2">
                                <span>TOTAL:</span>
                                <span>R$ <?= number_format($dados_venda['total'], 2, ',', '.') ?></span>
                            </div>

                            <!-- Rodapé -->
                            <div class="text-center text-xs text-gray-600 dark:text-gray-400 pt-4 space-y-1">
                                <p><?= count($dados_venda['itens']) ?> item(ns)</p>
                                <p>Grato pela preferência!</p>
                            </div>
                        </div>

                        <!-- Botões de Ação -->
                        <div class="flex space-x-2 mt-6 pt-4 border-t border-gray-300">
                            <button onclick="window.print()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition text-sm">
                                <i class="fas fa-print mr-2"></i>Imprimir
                            </button>
                            <a href="vendas.php?action=add" class="flex-1 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition text-center text-sm">
                                <i class="fas fa-plus mr-2"></i>Nova Venda
                            </a>
                        </div>
                    </div>

                    <!-- CSS para Impressão -->
                    <style>
                        @media print {
                            * {
                                margin: 0;
                                padding: 0;
                                box-sizing: border-box;
                            }
                            body * {
                                visibility: hidden;
                            }
                            #cupom, #cupom * {
                                visibility: visible;
                            }
                            #cupom {
                                position: absolute;
                                left: 0;
                                top: 0;
                                width: 100%;
                                max-width: 80mm;
                                margin: 0;
                                margin-left: 4mm;
                                margin-top: 4mm;
                                padding: 0;
                                padding-right: 4mm;
                                background: white;
                                color: black;
                                text-align: left;
                            }
                            @page {
                                size: 80mm auto;
                                margin: 0;
                                padding: 0;
                            }
                        }
                    </style>
                <?php endif; ?>

                <?php if ($action === 'list'): ?>
                    <!-- Lista de Vendas -->
                    <div class="mb-8">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-3xl font-bold text-gray-800 dark:text-white">Vendas</h2>
                            <a href="vendas.php?action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition flex items-center space-x-2">
                                <i class="fas fa-plus"></i>
                                <span>Nova Venda</span>
                            </a>
                        </div>

                        <!-- Busca -->
                        <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg p-4 shadow">
                            <form method="GET" class="flex space-x-2">
                                <input type="text" name="search" placeholder="Buscar por cliente ou produto..." class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition">
                                    <i class="fas fa-search mr-2"></i>Buscar
                                </button>
                            </form>
                        </div>

                        <!-- Tabela -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                            <table class="w-full">
                                <thead class="bg-gray-100 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-600">
                                    <tr>
                                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700 dark:text-gray-300">Cliente</th>
                                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700 dark:text-gray-300">Itens</th>
                                        <th class="px-6 py-4 text-right text-sm font-semibold text-gray-700 dark:text-gray-300">Total</th>
                                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700 dark:text-gray-300">Data</th>
                                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700 dark:text-gray-300">Ações</th>
                                    </tr>
                                <tbody>
                                    <?php foreach ($vendas as $v): ?>
                                        <tr class="border-b border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                            <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white"><?= htmlspecialchars($v['cliente_nome']) ?></td>
                                            <td class="px-6 py-4 text-center"><span class="inline-block bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300 px-3 py-1 rounded-full text-sm font-medium"><?= $v['itens'] ?></span></td>
                                            <td class="px-6 py-4 text-right font-semibold text-gray-800 dark:text-white">R$ <?= number_format($v['total'], 2, ',', '.') ?></td>
                                            <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400"><?= date('d/m/Y H:i', strtotime($v['data_venda'])) ?></td>
                                            <td class="px-6 py-4 text-center space-x-2">
                                                <a href="vendas.php?action=print&id=<?= $v['id_cliente'] ?>&data=<?= urlencode($v['data_venda']) ?>" class="text-blue-600 hover:text-blue-800" title="Reimprimir nota">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <a href="vendas.php?action=delete&id=<?= $v['id_cliente'] ?>&data=<?= urlencode($v['data_venda']) ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Cancelar venda?')" title="Cancelar venda">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (empty($vendas)): ?>
                                <div class="text-center py-12 text-gray-500 dark:text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-4"></i>
                                    <p>Nenhuma venda registrada</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Formulário de Nova Venda com Carrinho -->
                    <div class="max-w-4xl mx-auto">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-8">Nova Venda</h2>

                        <div class="grid grid-cols-3 gap-6">
                            <!-- Coluna Esquerda: Formulário -->
                            <div class="col-span-2">
                                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 space-y-6">
                                    <!-- Cliente -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Cliente *</label>
                                        <select id="cliente" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                                            <option value="">Selecione um cliente...</option>
                                            <?php foreach ($clientes as $c): ?>
                                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?> (<?= $c['documento'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <!-- Divisor -->
                                    <hr class="border-gray-300 dark:border-gray-600">

                                    <!-- Scanner -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                            <i class="fas fa-barcode mr-2"></i>Código de Barras / QRCode
                                        </label>
                                        <input type="text" id="scanner" autofocus class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Escanear código aqui...">
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pressione Enter após escanear</p>
                                    </div>

                                    <!-- Nome do Produto -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Produto</label>
                                        <input type="text" id="nome_produto" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Preenchido automaticamente" readonly>
                                        <div id="estoque-info" class="mt-1 text-xs text-gray-500 dark:text-gray-400 hidden">
                                            Estoque disponível: <span id="estoque-quantidade" class="font-semibold"></span>
                                        </div>
                                    </div>

                                    <!-- Valor e Quantidade -->
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Valor Unit.</label>
                                            <div class="relative">
                                                <span class="absolute left-4 top-3 text-gray-500 dark:text-gray-400">R$</span>
                                                <input type="number" id="valor_produto" step="0.01" min="0" class="w-full pl-10 px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="0,00" readonly>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Quantidade *</label>
                                            <input type="number" id="quantidade" min="1" value="1" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Coluna Direita: Carrinho -->
                            <div>
                                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 sticky top-24">
                                    <h3 class="text-xl font-bold text-gray-800 dark:text-white mb-4">
                                        <i class="fas fa-shopping-cart mr-2"></i>Carrinho
                                    </h3>

                                    <!-- Itens do Carrinho -->
                                    <div id="carrinho-itens" class="space-y-2 mb-6 max-h-96 overflow-y-auto">
                                        <p class="text-center text-gray-500 dark:text-gray-400 text-sm">Carrinho vazio</p>
                                    </div>

                                    <!-- Total -->
                                    <div class="border-t border-gray-300 dark:border-gray-600 pt-4 mb-6">
                                        <div class="flex justify-between mb-2">
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">Subtotal:</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">R$ <span id="subtotal-valor">0,00</span></span>
                                        </div>
                                        <div class="flex justify-between text-lg font-bold text-blue-600 dark:text-blue-400">
                                            <span>TOTAL:</span>
                                            <span>R$ <span id="total-valor">0,00</span></span>
                                        </div>
                                    </div>

                                    <!-- Botões de Ação -->
                                    <div class="space-y-2">
                                        <button type="button" onclick="finalizarVenda()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-lg transition">
                                            <i class="fas fa-check mr-2"></i>Finalizar Venda
                                        </button>
                                        <a href="vendas.php" class="block text-center bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 rounded-lg transition">
                                            <i class="fas fa-times mr-2"></i>Cancelar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Hidden para enviar carrinho -->
                        <form id="form-finalizar" method="POST" style="display:none;">
                            <input type="hidden" name="action" value="finalizar_venda">
                            <input type="hidden" name="id_cliente" id="hidden-cliente">
                            <input type="hidden" name="produtos_json" id="hidden-produtos">
                        </form>
                    </div>

                    <!-- Script do Carrinho -->
                    <script>
                        let carrinho = [];

                        const scannerInput = document.getElementById('scanner');
                        const nomeProductoInput = document.getElementById('nome_produto');
                        const valorProductoInput = document.getElementById('valor_produto');
                        const quantidadeInput = document.getElementById('quantidade');

                        // Scanner search
                        scannerInput.addEventListener('keypress', async (e) => {
                            if (e.key === 'Enter') {
                                const codigo = scannerInput.value.trim();
                                if (!codigo) return;

                                try {
                                    const response = await fetch(`<?= BASE_URL ?>/api/search_produto.php?codigo=${encodeURIComponent(codigo)}`);
                                    const data = await response.json();

                                    if (data.success) {
                                        const produto = data.produto;
                                        nomeProductoInput.value = produto.nome_produto;
                                        valorProductoInput.value = produto.valor_final;

                                        // Mostrar informações de estoque
                                        const estoqueInfo = document.getElementById('estoque-info');
                                        const estoqueQuantidade = document.getElementById('estoque-quantidade');
                                        estoqueQuantidade.textContent = produto.quantidade;
                                        estoqueInfo.classList.remove('hidden');

                                        // Verificar estoque baixo
                                        if (produto.quantidade <= 5) {
                                            estoqueInfo.classList.add('text-orange-600', 'dark:text-orange-400');
                                            estoqueInfo.classList.remove('text-gray-500', 'dark:text-gray-400');
                                            if (produto.quantidade <= 2) {
                                                alert(`ATENÇÃO: Estoque baixo! Produto "${produto.nome_produto}" tem apenas ${produto.quantidade} unidade(s) disponível.`);
                                            }
                                        } else {
                                            estoqueInfo.classList.remove('text-orange-600', 'dark:text-orange-400');
                                            estoqueInfo.classList.add('text-gray-500', 'dark:text-gray-400');
                                        }

                                        // Adicionar automaticamente ao carrinho
                                        adicionarProdutoCarrinho();
                                    } else {
                                        alert('Produto não encontrado!');
                                        scannerInput.value = '';
                                        scannerInput.focus();
                                    }
                                } catch (error) {
                                    console.error('Erro:', error);
                                    alert('Erro ao buscar produto');
                                }
                            }
                        });

                        // Adicionar ao carrinho
                        function adicionarProdutoCarrinho() {
                            const cliente = document.getElementById('cliente').value;
                            const nomeProduto = nomeProductoInput.value.trim();
                            const valor = parseFloat(valorProductoInput.value);
                            const quantidade = parseInt(quantidadeInput.value);

                            if (!cliente) {
                                alert('Selecione um cliente!');
                                return;
                            }
                            if (!nomeProduto) {
                                alert('Selecione um produto!');
                                return;
                            }
                            if (valor <= 0) {
                                alert('Produto sem valor!');
                                return;
                            }
                            if (quantidade <= 0) {
                                alert('Quantidade inválida!');
                                return;
                            }

                            const item = {
                                nome: nomeProduto,
                                valor: valor,
                                quantidade: quantidade,
                                subtotal: valor * quantidade,
                                codigo_barras: document.getElementById('scanner').value || null,
                                qrcode: null
                            };

                            carrinho.push(item);
                            atualizarCarrinho();

                            // Limpar campos
                            scannerInput.value = '';
                            nomeProductoInput.value = '';
                            valorProductoInput.value = '';
                            quantidadeInput.value = '1';
                            scannerInput.focus();
                        }

                        function removerDoCarrinho(index) {
                            carrinho.splice(index, 1);
                            atualizarCarrinho();
                        }

                        function atualizarCarrinho() {
                            const container = document.getElementById('carrinho-itens');
                            
                            if (carrinho.length === 0) {
                                container.innerHTML = '<p class="text-center text-gray-500 dark:text-gray-400 text-sm">Carrinho vazio</p>';
                            } else {
                                container.innerHTML = carrinho.map((item, index) => `
                                    <div class="bg-gray-100 dark:bg-gray-700 p-3 rounded-lg">
                                        <div class="flex justify-between items-start mb-2">
                                            <div class="flex-1">
                                                <p class="font-semibold text-sm text-gray-800 dark:text-white">${item.nome}</p>
                                                <p class="text-xs text-gray-600 dark:text-gray-400">${item.quantidade}x R$ ${item.valor.toFixed(2)}</p>
                                            </div>
                                            <button type="button" onclick="removerDoCarrinho(${index})" class="text-red-600 hover:text-red-800 ml-2">
                                                <i class="fas fa-trash text-sm"></i>
                                            </button>
                                        </div>
                                        <div class="text-right text-sm font-bold text-green-600 dark:text-green-400">
                                            R$ ${item.subtotal.toFixed(2)}
                                        </div>
                                    </div>
                                `).join('');
                            }

                            // Atualizar total
                            const total = carrinho.reduce((sum, item) => sum + item.subtotal, 0);
                            document.getElementById('subtotal-valor').textContent = total.toFixed(2).replace('.', ',');
                            document.getElementById('total-valor').textContent = total.toFixed(2).replace('.', ',');
                        }

                        function finalizarVenda() {
                            const cliente = document.getElementById('cliente').value;
                            
                            if (!cliente) {
                                alert('Selecione um cliente!');
                                return;
                            }
                            if (carrinho.length === 0) {
                                alert('Adicione pelo menos um produto!');
                                return;
                            }

                            document.getElementById('hidden-cliente').value = cliente;
                            document.getElementById('hidden-produtos').value = JSON.stringify(carrinho);
                            document.getElementById('form-finalizar').submit();
                        }
                    </script>

                <?php endif; ?>
            </div>

            <?php require_once __DIR__ . '/../includes/footer.php'; ?>
        </main>
    </div>
</body>

</html>
