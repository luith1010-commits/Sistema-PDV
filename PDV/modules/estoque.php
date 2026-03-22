<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../auth/middleware.php';

requireAuth();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = '';
$error = '';

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo_barras = !empty(trim($_POST['codigo_barras'] ?? '')) ? trim($_POST['codigo_barras']) : null;
    $qrcode = !empty(trim($_POST['qrcode'] ?? '')) ? trim($_POST['qrcode']) : null;
    $nome_produto = trim($_POST['nome_produto'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $quantidade = intval($_POST['quantidade'] ?? 0);
    $valor_fornecedor = floatval($_POST['valor_fornecedor'] ?? 0);
    $lucro_percentual = floatval($_POST['lucro_percentual'] ?? 0);
    $valor_final = $valor_fornecedor * (1 + $lucro_percentual / 100);

    // Validações
    if (empty($nome_produto) || $quantidade < 0 || $valor_fornecedor <= 0) {
        $error = 'Preenchimento obrigatório: Nome, Quantidade e Valor do Fornecedor.';
    } else {
        if ($_POST['type'] === 'add') {
            // Inserir novo
            $stmt = $conn->prepare("INSERT INTO estoque (codigo_barras, qrcode, nome_produto, modelo, quantidade, valor_fornecedor, lucro_percentual, valor_final) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssiddd", $codigo_barras, $qrcode, $nome_produto, $modelo, $quantidade, $valor_fornecedor, $lucro_percentual, $valor_final);

            try {
                if ($stmt->execute()) {
                    $message = 'Produto cadastrado com sucesso!';
                } else {
                    $error = 'Erro ao cadastrar produto.';
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) { // Duplicate entry error code
                    $error = 'Código de barras ou QRCode já existe!';
                } else {
                    $error = 'Erro ao cadastrar: ' . $e->getMessage();
                }
            }
            $stmt->close();
        } else {
            // Atualizar
            $id = intval($_POST['id'] ?? 0);
            $stmt = $conn->prepare("UPDATE estoque SET codigo_barras = ?, qrcode = ?, nome_produto = ?, modelo = ?, quantidade = ?, valor_fornecedor = ?, lucro_percentual = ?, valor_final = ? WHERE id = ?");
            $stmt->bind_param("ssssiiddi", $codigo_barras, $qrcode, $nome_produto, $modelo, $quantidade, $valor_fornecedor, $lucro_percentual, $valor_final, $id);

            if ($stmt->execute()) {
                $message = 'Produto atualizado com sucesso!';
            } else {
                $error = 'Erro ao atualizar: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Deletar
if ($action === 'delete' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("DELETE FROM estoque WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'Produto deletado com sucesso!';
    } else {
        $error = 'Erro ao deletar.';
    }
    $stmt->close();
    $action = 'list';
}

// Editar - Buscar dados
$produto = null;
if ($action === 'edit' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("SELECT * FROM estoque WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $produto = $result->fetch_assoc();
    }
    $stmt->close();
}

// Calcular estatísticas do estoque - Relatório Completo
$estatisticas_estoque = [];
if ($action === 'list') {
    // Total de Itens
    $stmt = $conn->prepare("SELECT COUNT(*) as total_itens FROM estoque WHERE status = 'ativo'");
    $stmt->execute();
    $result = $stmt->get_result();
    $estatisticas_estoque['total_itens'] = $result->fetch_assoc()['total_itens'];
    $stmt->close();

    // Valor Total Fornecedor (SUM(valor_fornecedor * quantidade))
    $stmt = $conn->prepare("SELECT SUM(quantidade * valor_fornecedor) as valor_total_fornecedor FROM estoque WHERE status = 'ativo'");
    $stmt->execute();
    $result = $stmt->get_result();
    $estatisticas_estoque['valor_total_fornecedor'] = $result->fetch_assoc()['valor_total_fornecedor'] ?? 0;
    $stmt->close();

    // Valor Total Estoque (SUM(valor_final * quantidade))
    $stmt = $conn->prepare("SELECT SUM(quantidade * valor_final) as valor_total_estoque FROM estoque WHERE status = 'ativo'");
    $stmt->execute();
    $result = $stmt->get_result();
    $estatisticas_estoque['valor_total_estoque'] = $result->fetch_assoc()['valor_total_estoque'] ?? 0;
    $stmt->close();

    // Valor Total Final (diferença entre estoque e fornecedor)
    $estatisticas_estoque['valor_total_final'] = $estatisticas_estoque['valor_total_estoque'] - $estatisticas_estoque['valor_total_fornecedor'];

    // Estatísticas adicionais (mantidas)
    $stmt = $conn->prepare("SELECT COUNT(*) as produtos_baixo_estoque FROM estoque WHERE status = 'ativo' AND quantidade <= 5");
    $stmt->execute();
    $result = $stmt->get_result();
    $estatisticas_estoque['produtos_baixo_estoque'] = $result->fetch_assoc()['produtos_baixo_estoque'];
    $stmt->close();

    $stmt = $conn->prepare("SELECT COUNT(*) as produtos_sem_estoque FROM estoque WHERE status = 'ativo' AND quantidade = 0");
    $stmt->execute();
    $result = $stmt->get_result();
    $estatisticas_estoque['produtos_sem_estoque'] = $result->fetch_assoc()['produtos_sem_estoque'];
    $stmt->close();
}

// Listar produtos
$produtos = [];
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $query = "SELECT * FROM estoque WHERE status = 'ativo'";
    if (!empty($search)) {
        $search = "%$search%";
        $query .= " AND (nome_produto LIKE ? OR codigo_barras LIKE ? OR qrcode LIKE ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sss", $search, $search, $search);
    } else {
        $stmt = $conn->prepare($query);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $produtos[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque - Cell PDV</title>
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

                <?php if ($action === 'list'): ?>
                    <?php if (isAdmin()): ?>
                    <!-- Relatório de Estoque -->
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 mb-8">
                        <h3 class="text-2xl font-bold text-gray-800 dark:text-white mb-6">Relatório de Estoque</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                            <!-- Total de Itens -->
                            <div class="text-center p-6 bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800 rounded-xl">
                                <i class="fas fa-boxes text-blue-600 dark:text-blue-400 text-3xl mb-3"></i>
                                <p class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide">Total de Itens:</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white"><?= number_format($estatisticas_estoque['total_itens'], 0, ',', '.') ?></p>
                            </div>

                            <!-- Valor Total Fornecedor -->
                            <div class="text-center p-6 bg-orange-50 dark:bg-orange-900/30 border border-orange-200 dark:border-orange-800 rounded-xl">
                                <i class="fas fa-truck text-orange-600 dark:text-orange-400 text-3xl mb-3"></i>
                                <p class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide">Valor Total Fornecedor:</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white">R$ <?= number_format($estatisticas_estoque['valor_total_fornecedor'], 2, ',', '.') ?></p>
                            </div>

                            <!-- Valor Total Estoque -->
                            <div class="text-center p-6 bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 rounded-xl">
                                <i class="fas fa-warehouse text-green-600 dark:text-green-400 text-3xl mb-3"></i>
                                <p class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide">Valor Total Estoque:</p>
                                <p class="text-3xl font-bold text-gray-900 dark:text-white">R$ <?= number_format($estatisticas_estoque['valor_total_estoque'], 2, ',', '.') ?></p>
                            </div>

                            <!-- Valor Total Final (Lucro) -->
                            <div class="text-center p-6 bg-purple-50 dark:bg-purple-900/30 border border-purple-200 dark:border-purple-800 rounded-xl">
                                <i class="fas fa-chart-line text-purple-600 dark:text-purple-400 text-3xl mb-3"></i>
                                <p class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wide">Valor Total Final:</p>
                                <p class="text-3xl font-bold <?= $estatisticas_estoque['valor_total_final'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' ?>">R$ <?= number_format($estatisticas_estoque['valor_total_final'], 2, ',', '.') ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Lista de Produtos -->
                    <div class="mb-8">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-3xl font-bold text-gray-800 dark:text-white">Estoque</h2>
                            <a href="estoque.php?action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition flex items-center space-x-2">
                                <i class="fas fa-plus"></i>
                                <span>Novo Produto</span>
                            </a>
                        </div>

                        <!-- Busca -->
                        <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg p-4 shadow">
                            <form method="GET" class="flex space-x-2">
                                <input type="text" name="search" placeholder="Buscar por nome, código de barras ou QRCode..." class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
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
                                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700 dark:text-gray-300">Produto</th>
                                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700 dark:text-gray-300">Código</th>
                                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700 dark:text-gray-300">Quantidade</th>
                                        <th class="px-6 py-4 text-right text-sm font-semibold text-gray-700 dark:text-gray-300">Valor Final</th>
                                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700 dark:text-gray-300">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos as $p): ?>
                                        <tr class="border-b border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                            <td class="px-6 py-4">
                                                <div>
                                                    <p class="font-semibold text-gray-800 dark:text-white"><?= htmlspecialchars($p['nome_produto']) ?></p>
                                                    <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($p['modelo']) ?></p>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400"><?= htmlspecialchars($p['codigo_barras'] ?: $p['qrcode']) ?></td>
                                            <td class="px-6 py-4">
                                                <?php if ($p['quantidade'] <= 2): ?>
                                                    <span class="inline-block bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 px-3 py-1 rounded-full text-sm font-medium">
                                                        <i class="fas fa-exclamation-triangle mr-1"></i><?= $p['quantidade'] ?> (Crítico)
                                                    </span>
                                                <?php elseif ($p['quantidade'] === 3): ?>
                                                    <span class="inline-block bg-orange-100 dark:bg-orange-900 text-orange-700 dark:text-orange-300 px-3 py-1 rounded-full text-sm font-medium">
                                                        <i class="fas fa-exclamation-circle mr-1"></i><?= $p['quantidade'] ?> (Baixo)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-block bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 px-3 py-1 rounded-full text-sm font-medium">
                                                        <?= $p['quantidade'] ?> (Normal)
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right font-semibold text-gray-800 dark:text-white">R$ <?= number_format($p['valor_final'], 2, ',', '.') ?></td>
                                            <td class="px-6 py-4 text-center">
                                                <a href="estoque.php?action=edit&id=<?= $p['id'] ?>" class="text-blue-600 hover:text-blue-800 mr-3 inline-block">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="estoque.php?action=delete&id=<?= $p['id'] ?>" class="text-red-600 hover:text-red-800 onclick="return confirm('Tem certeza?')" inline-block">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (empty($produtos)): ?>
                                <div class="text-center py-12 text-gray-500 dark:text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-4"></i>
                                    <p>Nenhum produto cadastrado</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Formulário de Adição/Edição -->
                    <div class="max-w-2xl mx-auto">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-8">
                            <?= $action === 'add' ? 'Novo Produto' : 'Editar Produto' ?>
                        </h2>

                        <form method="POST" class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 space-y-6">
                            <input type="hidden" name="type" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="id" value="<?= $produto['id'] ?>">
                            <?php endif; ?>

                            <!-- Código de Barras -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Código de Barras</label>
                                <input type="text" id="codigo_barras" name="codigo_barras" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Escanear ou digitar..." value="<?= htmlspecialchars($produto['codigo_barras'] ?? '') ?>">
                            </div>

                            <!-- QRCode -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">QRCode</label>
                                <input type="text" name="qrcode" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Escanear ou digitar..." value="<?= htmlspecialchars($produto['qrcode'] ?? '') ?>">
                            </div>

                            <!-- Nome do Produto -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Nome do Produto *</label>
                                <input type="text" name="nome_produto" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Ex: iPhone 13 Pro" value="<?= htmlspecialchars($produto['nome_produto'] ?? '') ?>">
                            </div>

                            <!-- Modelo -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Modelo</label>
                                <input type="text" name="modelo" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Ex: A2757" value="<?= htmlspecialchars($produto['modelo'] ?? '') ?>">
                            </div>

                            <!-- Quantidade -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Quantidade *</label>
                                <input type="number" name="quantidade" required min="0" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="0" value="<?= $produto['quantidade'] ?? 0 ?>">
                            </div>

                            <!-- Valor do Fornecedor -->
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Valor do Fornecedor *</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-3 text-gray-500 dark:text-gray-400">R$</span>
                                    <input type="number" id="valor_fornecedor" name="valor_fornecedor" required step="0.01" min="0" class="w-full pl-10 px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="0.00" value="<?= $produto['valor_fornecedor'] ?? 0 ?>">
                                </div>
                            </div>

                            <!-- Lucro em Porcentagem e Valor Total -->
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Lucro em % *</label>
                                    <input type="number" id="lucro_percentual" name="lucro_percentual" required step="0.01" min="0" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="20" value="<?= $produto['lucro_percentual'] ?? 0 ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Valor Total</label>
                                    <div class="relative">
                                        <span class="absolute left-4 top-3 text-gray-500 dark:text-gray-400">R$</span>
                                        <input type="number" id="valor_total" readonly step="0.01" class="w-full pl-10 px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none bg-gray-100 dark:bg-gray-600" placeholder="0.00" value="<?= number_format($produto['valor_final'] ?? 0, 2, '.', '') ?>">
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">O valor total será calculado automaticamente</p>

                            <!-- Botões -->
                            <div class="flex space-x-4 pt-4">
                                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                                    <i class="fas fa-save mr-2"></i><?= $action === 'add' ? 'Cadastrar' : 'Atualizar' ?>
                                </button>
                                <a href="estoque.php" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 rounded-lg transition text-center">
                                    <i class="fas fa-times mr-2"></i>Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <?php require_once __DIR__ . '/../includes/footer.php'; ?>
        </main>
    </div>

    <!-- Script para cálculo automático e controle de formulário -->
    <script>
        function calcularValorTotal() {
            try {
                const fornecedorInput = document.getElementById('valor_fornecedor');
                const lucroInput = document.getElementById('lucro_percentual');
                const totalInput = document.getElementById('valor_total');

                // console.log removed
                    lucro: !!lucroInput,
                    total: !!totalInput
                });

                if (!fornecedorInput || !lucroInput || !totalInput) {
                    console.error('Um ou mais campos não encontrados');
                    return;
                }

                const valorFornecedor = parseFloat(fornecedorInput.value) || 0;
                const lucroPercentual = parseFloat(lucroInput.value) || 0;
                const valorTotal = valorFornecedor * (1 + lucroPercentual / 100);

                console.log('Valores:', {
                    fornecedor: fornecedorInput.value,
                    lucro: lucroInput.value,
                    calculo: valorTotal
                });

                totalInput.value = valorTotal.toFixed(2);
                console.log('Valor total definido:', totalInput.value);
            } catch (error) {
                console.error('Erro no cálculo:', error);
            }
        }

        // Inicialização quando a página carrega completamente
        window.addEventListener('load', function() {
            console.log('Página carregada completamente, inicializando cálculo...');

            // Aguardar um pouco mais para garantir que tudo está pronto
            setTimeout(function() {
                console.log('Executando inicialização...');

                // Verificar se os campos existem
                const fornecedorInput = document.getElementById('valor_fornecedor');
                const lucroInput = document.getElementById('lucro_percentual');
                const totalInput = document.getElementById('valor_total');

                console.log('Campos na inicialização:', {
                    fornecedor: !!fornecedorInput,
                    lucro: !!lucroInput,
                    total: !!totalInput
                });

                // Adicionar event listeners
                if (fornecedorInput) {
                    fornecedorInput.addEventListener('input', function() {
                        console.log('Input no campo fornecedor');
                        calcularValorTotal();
                    });
                    fornecedorInput.addEventListener('change', function() {
                        console.log('Change no campo fornecedor');
                        calcularValorTotal();
                    });
                    fornecedorInput.addEventListener('blur', function() {
                        console.log('Blur no campo fornecedor');
                        calcularValorTotal();
                    });
                }

                if (lucroInput) {
                    lucroInput.addEventListener('input', function() {
                        console.log('Input no campo lucro');
                        calcularValorTotal();
                    });
                    lucroInput.addEventListener('change', function() {
                        console.log('Change no campo lucro');
                        calcularValorTotal();
                    });
                    lucroInput.addEventListener('blur', function() {
                        console.log('Blur no campo lucro');
                        calcularValorTotal();
                    });
                }

                // Prevenir auto-submit do formulário ao escanear código
                const form = document.querySelector('form');
                const barcodeInput = document.getElementById('codigo_barras');

                if (form && barcodeInput) {
                    barcodeInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            const nextField = document.getElementById('qrcode');
                            if (nextField) {
                                nextField.focus();
                            }
                            return false;
                        }
                    });

                    form.addEventListener('submit', function(e) {
                        if (e.submitter && e.submitter.type === 'submit') {
                            return true;
                        }
                        e.preventDefault();
                        return false;
                    });
                }

                // Executar cálculo inicial
                console.log('Executando cálculo inicial...');
                calcularValorTotal();

            }, 500); // Aumentar o delay para 500ms
        });
    </script>
</body>

</html>
