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
$os_realizada = false;
$dados_os = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_os = trim($_POST['numero_os'] ?? '');
    $id_cliente = intval($_POST['id_cliente'] ?? 0); // Agora opcional
    $nome_cliente = trim($_POST['nome_cliente'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $contato1 = trim($_POST['contato1'] ?? '');
    $contato2 = trim($_POST['contato2'] ?? '');
    $aparelho = trim($_POST['aparelho'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $defeito = trim($_POST['defeito'] ?? '');
    $senha = trim($_POST['senha'] ?? ''); // Novo: captura a senha da grade
    $valor_mao_obra = floatval($_POST['valor_mao_obra'] ?? 0);
    $valor_pecas = floatval($_POST['valor_pecas'] ?? 0);
    $valor_total = $valor_mao_obra + $valor_pecas;
$data_entrega = !empty($_POST['data_entrega']) ? $_POST['data_entrega'] : '';
if (empty($_POST['mostrar_data_entrega'])) {
    $data_entrega = '';
}
    $status = trim($_POST['status'] ?? 'aberta');

    // Validação ajustada: Cliente não é obrigatório
    if (empty($numero_os) || empty($aparelho)) {
        $error = 'Preenchimento obrigatório: Número O.S. e Aparelho.';
    } else {
        if ($_POST['type'] === 'add') {
            // Incluído 'senha' na query (requer coluna no banco; veja Parte 2)
            $stmt = $conn->prepare("INSERT INTO servicos (numero_os, id_cliente, nome_cliente, endereco, contato1, contato2, aparelho, modelo, defeito, senha, valor_mao_obra, valor_pecas, valor_total, data_entrega, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$data_entrega_bind = $data_entrega ?: '';
$stmt->bind_param("sisssssssssddss", $numero_os, $id_cliente, $nome_cliente, $endereco, $contato1, $contato2, $aparelho, $modelo, $defeito, $senha, $valor_mao_obra, $valor_pecas, $valor_total, $data_entrega_bind, $status);

            if ($stmt->execute()) {
                $os_realizada = true;
                $dados_os = [
                    'numero_os' => $numero_os,
                    'id' => $stmt->insert_id,
                    'cliente' => $nome_cliente,
                    'documento' => '', // Será preenchido depois
                    'contato' => $contato1,
                    'endereco' => $endereco,
                    'aparelho' => $aparelho,
                    'modelo' => $modelo,
                    'defeito' => $defeito,
                    'senha' => $senha, // Novo: incluído para renderização na impressão
                    'valor_mao_obra' => $valor_mao_obra,
                    'valor_pecas' => $valor_pecas,
                    'valor_total' => $valor_total,
                    'data_entrada' => date('d/m/Y H:i:s'),
'data_entrega' => !empty($data_entrega) ? date('d/m/Y', strtotime($data_entrega)) : ''
                ];
                // Busca documento do cliente (se selecionado)
                if ($id_cliente > 0) {
                    $stmt_cliente = $conn->prepare("SELECT documento FROM clientes WHERE id = ?");
                    $stmt_cliente->bind_param("i", $id_cliente);
                    $stmt_cliente->execute();
                    $result = $stmt_cliente->get_result();
                    if ($result->num_rows === 1) {
                        $cliente_data = $result->fetch_assoc();
                        $dados_os['documento'] = $cliente_data['documento'];
                    }
                    $stmt_cliente->close();
                }
            } else {
                $error = str_contains($stmt->error, 'Duplicate') ? 'Número O.S. já existe!' : 'Erro: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $id = intval($_POST['id'] ?? 0);
// Buscar status anterior para regra de receita
            $stmt_old = $conn->prepare("SELECT status FROM servicos WHERE id = ?");
            $stmt_old->bind_param("i", $id);
            $stmt_old->execute();
            $old_status = $stmt_old->get_result()->fetch_assoc()['status'] ?? 'aberta';
            $stmt_old->close();

            // Incluir 'senha' na query (requer coluna no banco; veja Parte 2)
            $stmt = $conn->prepare("UPDATE servicos SET numero_os = ?, id_cliente = ?, nome_cliente = ?, endereco = ?, contato1 = ?, contato2 = ?, aparelho = ?, modelo = ?, defeito = ?, senha = ?, valor_mao_obra = ?, valor_pecas = ?, valor_total = ?, data_entrega = ?, status = ? WHERE id = ?");
$data_entrega_bind = $data_entrega ?: '';
            $stmt->bind_param("sissssssssdddssi", $numero_os, $id_cliente, $nome_cliente, $endereco, $contato1, $contato2, $aparelho, $modelo, $defeito, $senha, $valor_mao_obra, $valor_pecas, $valor_total, $data_entrega_bind, $status, $id);

            if ($stmt->execute()) {
                $message = 'O.S. atualizada com sucesso!';
                
                // REGRA: Contabilizar receita APENAS se mudou para 'entregue' e não era antes
                if ($status === 'entregue' && $old_status !== 'entregue') {
                    // Buscar documento do cliente se existir
                    $documento_cliente = '';
                    if ($id_cliente > 0) {
                        $stmt_doc = $conn->prepare("SELECT documento FROM clientes WHERE id = ?");
                        $stmt_doc->bind_param("i", $id_cliente);
                        $stmt_doc->execute();
                        $doc_result = $stmt_doc->get_result();
                        if ($doc_result->num_rows > 0) {
                            $documento_cliente = $doc_result->fetch_assoc()['documento'] ?? '';
                        }
                        $stmt_doc->close();
                    }
                    
                    // Inserir na tabela receitas
                    $nome_produto = "Serviço OS #{$numero_os}";
$nome_produto_bind = $nome_produto;
                    $stmt_receita = $conn->prepare("INSERT INTO receitas (id_cliente, documento_cliente, contato_cliente, codigo_barras, qrcode, nome_produto, valor_produto, quantidade, total, data_venda, status) VALUES (?, ?, ?, '', '', ?, ?, 1, ?, NOW(), 'concluida')");
                    $stmt_receita->bind_param("isssdd", $id_cliente, $documento_cliente, $contato1 ?: $contato2, $nome_produto_bind, $valor_total, $valor_total);
                    
                    if ($stmt_receita->execute()) {
                        $message .= ' Receita contabilizada!';
                    } else {
                        // Não falha o UPDATE, só log
                    }
                    $stmt_receita->close();
                }
            } else {
                $error = 'Erro ao atualizar.';
            }
            $stmt->close();
        }
    }
}

// Deletar
if ($action === 'delete' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("UPDATE servicos SET status = 'cancelada' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'O.S. cancelada com sucesso!';
    } else {
        $error = 'Erro ao cancelar.';
    }
    $stmt->close();
    $action = 'list';
}

// Imprimir
if ($action === 'print' && $id) {
    $id = intval($id);
    // Incluído 'senha' na query (requer coluna no banco; veja Parte 2)
    $stmt = $conn->prepare("SELECT s.*, c.documento FROM servicos s LEFT JOIN clientes c ON s.id_cliente = c.id WHERE s.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $servico = $result->fetch_assoc();
        $dados_os = [
            'numero_os' => $servico['numero_os'],
            'cliente' => $servico['nome_cliente'],
            'documento' => $servico['documento'] ?? '',
            'contato' => $servico['contato1'],
            'endereco' => $servico['endereco'],
            'aparelho' => $servico['aparelho'],
            'modelo' => $servico['modelo'],
            'defeito' => $servico['defeito'],
            'senha' => $servico['senha'] ?? '', // Novo: incluído para renderização
            'valor_mao_obra' => $servico['valor_mao_obra'],
            'valor_pecas' => $servico['valor_pecas'],
            'valor_total' => $servico['valor_total'],
            'data_entrada' => date('d/m/Y H:i:s', strtotime($servico['data_entrada'])),
'data_entrega' => !empty($servico['data_entrega']) && $servico['data_entrega'] !== '0000-00-00 00:00:00' ? date('d/m/Y', strtotime($servico['data_entrega'])) : '',
            'status' => ucfirst($servico['status'])
        ];
        $os_realizada = true;
    } else {
        $error = 'O.S. não encontrada!';
    }
    $stmt->close();
    $action = 'list'; // Para mostrar a impressão
}

// Editar
$servico = null;
if ($action === 'edit' && $id) {
    $id = intval($id);
    // Incluído 'senha' na query (requer coluna no banco; veja Parte 2)
    $stmt = $conn->prepare("SELECT * FROM servicos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $servico = $result->fetch_assoc();
    }
    $stmt->close();
}

// Listar
$servicos = [];
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $query = "SELECT * FROM servicos WHERE status != 'cancelada'";
    if (!empty($search)) {
        $search = "%$search%";
        $query .= " AND (numero_os LIKE ? OR nome_cliente LIKE ? OR aparelho LIKE ?)";
        $stmt = $conn->prepare($query . " ORDER BY data_entrada DESC");
        $stmt->bind_param("sss", $search, $search, $search);
    } else {
        $stmt = $conn->prepare($query . " ORDER BY data_entrada DESC");
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $servicos[] = $row;
    }
    $stmt->close();
}

// Gerar número O.S. automático quando for nova O.S.
$numero_os_gerado = '';
if ($action === 'add') {
    // Busca o próximo número O.S. baseado no ano
    $ano = date('Y');
    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(numero_os, '-', -1) AS UNSIGNED)) as max_num FROM servicos WHERE numero_os LIKE ?");
    $pattern = $ano . '-%';
    $stmt->bind_param("s", $pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $proximo_num = ($row['max_num'] ?? 0) + 1;
    $numero_os_gerado = $ano . '-' . str_pad($proximo_num, 4, '0', STR_PAD_LEFT);
    $stmt->close();
}

// Buscar clientes
$clientes = [];
$stmt = $conn->prepare("SELECT id, nome, documento, endereco, contato1, contato2 FROM clientes WHERE status = 'ativo' ORDER BY nome");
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
    <title>Serviços - Cell PDV</title>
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

                <!-- O.S. Emitida -->
                <?php if ($os_realizada && $dados_os): ?>
                    <div class="mb-8 max-w-2xl mx-auto bg-white dark:bg-gray-800 border-2 border-blue-500 rounded-lg shadow-lg p-8">
                        <div id="os" class="space-y-2">
                            <!-- Cabeçalho -->
                            <div class="border-b-2 border-gray-300 pb-0 relative">
                                <!-- Empresa no canto superior esquerdo -->
                                <div class="text-left mb-2">
                                    <h1 class="text-lg font-bold text-red-600 dark:text-red-500">STILO CELL</h1>
                                    <p class="text-xs text-gray-700 dark:text-gray-300">Assistência Técnica</p>
                                    <p class="text-xs text-gray-700 dark:text-gray-300">WhatsApp: 41 9 9934-3102</p>
                                </div>

                                <!-- Imagem no canto superior direito -->
                                <div class="absolute top-0 right-0">
                                    <img src="http://localhost/StiloCell%20pdv/public_html/assets/images/stilo1.JPG" alt="Logo Stilo Cell" class="w-20 h-20 object-contain">
                                </div>

                                <!-- ORDEM DE SERVIÇO no centro -->
                                <div class="text-left mb-1 ml-6">
                                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">ORDEM DE SERVIÇO</h2>
                                </div>

                                <!-- Número O.S. à esquerda e Data/Hora à direita -->
                                <div class="flex justify-between">
                                    <div>
                                        <p class="text-xs text-gray-600 dark:text-gray-400">O.S. Nº <?= htmlspecialchars($dados_os['numero_os']) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-600 dark:text-gray-400">Data/Hora: <?= $dados_os['data_entrada'] ?></p>
                                    </div>
                                </div>
                            </div>
                            <!-- Dados da Empresa e Cliente -->
                            <div class="text-xs text-gray-700 dark:text-gray-300">
                                <p><strong>CLIENTE:</strong> <?= htmlspecialchars($dados_os['cliente']) ?></p>
                                <p><strong>CONTATO:</strong> <?= htmlspecialchars($dados_os['contato']) ?></p>
                            </div>
                            <!-- Problema -->
                            <div class="border-t border-b border-gray-300 py-1">
                                <h3 class="font-bold text-gray-800 dark:text-white mb-0 flex justify-between text-sm">
                                    <span>Descrição do Defeito</span>
                                    <span>Senha</span>
                                </h3>
                                <div class="grid grid-cols-5">
                                    <div class="col-span-4 mr-0">
                                        <div class="p-1 bg-gray-100 dark:bg-gray-700 rounded text-xs text-gray-700 dark:text-gray-300 min-h-16">
                                            <strong>Equipamento:</strong> <?= htmlspecialchars($dados_os['aparelho']) ?> - <?= htmlspecialchars($dados_os['modelo']) ?><br>
                                            <strong>Defeito:</strong> <?= nl2br(htmlspecialchars($dados_os['defeito'])) ?>
                                        </div>
                                    </div>
                                     <div class="col-span-1 flex justify-end">
                                        <div>
                                            <!-- Substituído: Grade Interativa em vez da imagem -->
                                            <div class="grid grid-cols-3 gap-1 w-20 h-20">
                                                <?php
                                                // Parse password with cell positions (formato: cellIndex:value)
                                                $senha_map = [];
                                                $senha_str = $dados_os['senha'] ?? '';
                                                if (!empty($senha_str)) {
                                                    $senha_pairs = explode(',', $senha_str);
                                                    foreach ($senha_pairs as $pair) {
                                                        $parts = explode(':', $pair);
                                                        if (count($parts) === 2) {
                                                            $senha_map[$parts[0]] = $parts[1];
                                                        }
                                                    }
                                                }
                                                for ($i = 0; $i < 9; $i++) {
                                                    $value = $senha_map[$i] ?? '';
                                                    $filled_class = $value ? 'filled' : '';
                                                    echo '<div class="cell-senha-print ' . $filled_class . '">' . htmlspecialchars($value) . '</div>';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Valores -->
                             <div class="space-y-2">                                
                                <div class="flex justify-between text-xs text-gray-700 dark:text-gray-300">
                                    <span>Data Entrega: <?= $dados_os['data_entrega'] ?: '' ?></span>
                                    <span class="font-bold text-gray-800 dark:text-white text-sm">VALOR: <?= number_format($dados_os['valor_total'], 2, ',', '.') ?></span>
                                </div>
                            </div>
                            <!-- Assinatura -->
                            <div class="grid grid-cols-2 gap-8 pt-4 border-t border-gray-300">
                                <div class="text-center">
                                    <div class="border-t border-gray-400 mt-9 pt-2">
                                        <p class="text-xs text-gray-600 dark:text-gray-400">Assinatura do Cliente</p>
                                    </div>
                                </div>

                            </div>

                            <!-- Atenção para o Prazo de Retirada -->
                            <div class="mt-4 text-center">
                                <p class="text-[8px] text-gray-600 dark:text-gray-400 leading-tight">
                                    ATENÇÃO PARA O PRAZO DE RETIRADA DO APARELHO:<br>
                                    Após o término do serviço, o CONSUMIDOR terá um prazo de até 30(trinta) dias para a retirada do aparelho com o PRESTADOR DE SERVIÇOS, neste caso a loja Stilo Cell. Após esse prazo, pasará a incidir multa diária no valor de R$ 15,00 (cinquenta reais). Ainda, transcorrido o prazo de 60 (sessenta dias) sem a retirada do equipamento, o PRESTADOR DE SERVIÇOS, Stilo Cell, ficará autorizado a vender o equipamento pelo valor do conserto.
                                </p>
                            </div>
                        </div>

                        <!-- Segunda OS para duplicação na impressão -->
                        <div id="os" class="space-y-2">
                            <!-- Cabeçalho -->
                            <div class="border-b-2 border-gray-300 pb-0 relative">
                                <!-- Empresa no canto superior esquerdo -->
                                <div class="text-left mb-2">
                                    <h1 class="text-lg font-bold text-red-600 dark:text-red-500">STILO CELL</h1>
                                    <p class="text-xs text-gray-700 dark:text-gray-300">Assistência Técnica</p>
                                    <p class="text-xs text-gray-700 dark:text-gray-300">WhatsApp: 41 9 9934-3102</p>
                                </div>

                                <!-- Imagem no canto superior direito -->
                                <div class="absolute top-0 right-0">
                                    <img src="http://localhost/StiloCell%20pdv/public_html/assets/images/stilo1.JPG" alt="Logo Stilo Cell" class="w-20 h-20 object-contain">
                                </div>

                                <!-- ORDEM DE SERVIÇO no centro -->
                                <div class="text-left mb-1 ml-6">
                                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">ORDEM DE SERVIÇO</h2>
                                </div>

                                <!-- Número O.S. à esquerda e Data/Hora à direita -->
                                <div class="flex justify-between">
                                    <div>
                                        <p class="text-xs text-gray-600 dark:text-gray-400">O.S. Nº <?= htmlspecialchars($dados_os['numero_os']) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-600 dark:text-gray-400">Data/Hora: <?= $dados_os['data_entrada'] ?></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Dados da Empresa e Cliente -->
                            <div class="text-xs text-gray-700 dark:text-gray-300">
                                <p><strong>CLIENTE:</strong> <?= htmlspecialchars($dados_os['cliente']) ?></p>
                                <p><strong>CONTATO:</strong> <?= htmlspecialchars($dados_os['contato']) ?></p>
                            </div>

                            <!-- Problema -->
                            <div class="border-t border-b border-gray-300 py-1">
                                <h3 class="font-bold text-gray-800 dark:text-white mb-0 flex justify-between text-sm">
                                    <span>Descrição do Defeito</span>
                                    <span>Senha</span>
                                </h3>
                                <div class="grid grid-cols-5">
                                    <div class="col-span-4 mr-0">
                                        <div class="p-1 bg-gray-100 dark:bg-gray-700 rounded text-xs text-gray-700 dark:text-gray-300 min-h-16">
                                            <strong>Equipamento:</strong> <?= htmlspecialchars($dados_os['aparelho']) ?> - <?= htmlspecialchars($dados_os['modelo']) ?><br>
                                            <strong>Defeito:</strong> <?= nl2br(htmlspecialchars($dados_os['defeito'])) ?>
                                        </div>
                                    </div>
                                     <div class="col-span-1 flex justify-end">
                                        <div>
                                            <!-- Substituído: Grade Interativa em vez da imagem -->
                                            <div class="grid grid-cols-3 gap-1 w-20 h-20">
                                                <?php
                                                // Parse password with cell positions (formato: cellIndex:value)
                                                $senha_map = [];
                                                $senha_str = $dados_os['senha'] ?? '';
                                                if (!empty($senha_str)) {
                                                    $senha_pairs = explode(',', $senha_str);
                                                    foreach ($senha_pairs as $pair) {
                                                        $parts = explode(':', $pair);
                                                        if (count($parts) === 2) {
                                                            $senha_map[$parts[0]] = $parts[1];
                                                        }
                                                    }
                                                }
                                                for ($i = 0; $i < 9; $i++) {
                                                    $value = $senha_map[$i] ?? '';
                                                    $filled_class = $value ? 'filled' : '';
                                                    echo '<div class="cell-senha-print ' . $filled_class . '">' . htmlspecialchars($value) . '</div>';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Valores -->
                            <div class="space-y-1">
                                
                                <div class="flex justify-between text-xs text-gray-700 dark:text-gray-300">
                                    <span>Data Entrega: <?= $dados_os['data_entrega'] ?: '' ?></span>
                                    <span class="font-bold text-gray-800 dark:text-white text-sm">VALOR: <?= number_format($dados_os['valor_total'], 2, ',', '.') ?></span>
                                </div>
                            </div>
                            <!-- Assinatura -->
                            <div class="grid grid-cols-2 gap-8 pt-4 border-t border-gray-300">
                                <div class="text-center">
                                    <div class="border-t border-gray-400 mt-9 pt-2">
                                        <p class="text-xs text-gray-600 dark:text-gray-400">Assinatura do Cliente</p>
                                    </div>
                                </div>

                            </div>
                            <!-- Atenção para o Prazo de Retirada -->
                            <div class="mt-4 text-center">
                                <p class="text-[8px] text-gray-600 dark:text-gray-400 leading-tight">
                                    ATENÇÃO PARA O PRAZO DE RETIRADA DO APARELHO:<br>
                                    Após o término do serviço, o CONSUMIDOR terá um prazo de até 30(trinta) dias para a retirada do aparelho com o PRESTADOR DE SERVIÇOS, neste caso a loja Stilo Cell. Após esse prazo, passará a incidir multa diária no valor de R$ 15,00 (cinquenta reais). Ainda, transcorrido o prazo de 60 (sessenta dias) sem a retirada do equipamento, o PRESTADOR DE SERVIÇOS, Stilo Cell, ficará autorizado a vender o equipamento pelo valor do conserto.
                                </p>
                            </div>
                        </div>
                        <!-- Botões de Ação -->
                        <div class="flex space-x-2 mt-8 pt-6 border-t border-gray-300">
                            <button onclick="window.print()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg transition font-semibold">
                                <i class="fas fa-print mr-2"></i>Imprimir O.S.
                            </button>
                            <a href="servicos.php?action=add" class="flex-1 bg-green-600 hover:bg-green-700 text-white px-4 py-3 rounded-lg transition text-center font-semibold">
                                <i class="fas fa-plus mr-2"></i>Nova O.S.
                            </a>
                            <a href="servicos.php" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white px-4 py-3 rounded-lg transition text-center font-semibold">
                                <i class="fas fa-list mr-2"></i>Listar O.S.
                            </a>
                        </div>
                    </div>
                    <!-- CSS para Impressão -->
                    <style>
                        @media print {
                            @page {
                                size: A4;
                                margin: 0;
                            }
                            body * {
                                visibility: hidden;
                            }
                            #os, #os * {
                                visibility: visible;
                            }
                            #os {
                                position: absolute;
                                left: 0;
                                top: 0;
                                width: 10cm;
                                height: 15cm;
                                margin: 0,5;
                                padding: 0.5cm;
                                background: white;
                                color: black;
                                box-shadow: none;
                                border: none;
                                text-align: left;
                                font-size: 10px;
                            }
                            #os:nth-child(2) {
                                left: 10cm;
                                top: 0;
                            }
                        }
                        .cell-senha-print {
                            width: 50%;
                            height: 50%;
                            background-color: #bfdbfe;
                            border-radius: 50%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 10px;
                            font-weight: bold;
                            color: #1f2937;
                            border: 1px solid #93c5fd;
                            aspect-ratio: 1;
                        }
                        .cell-senha-print.filled {
                            background-color: #60a5fa;
                        }

                    </style>
                <?php endif; ?>
                <?php if ($action === 'list'): ?>
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white">Serviços (O.S.)</h2>
                        <a href="servicos.php?action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Nova O.S.</span>
                        </a>
                    </div>
                    <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg p-4 shadow">
                        <form method="GET" class="flex space-x-2">
                            <input type="text" name="search" placeholder="Buscar..." class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition">
                                <i class="fas fa-search mr-2"></i>Buscar
                            </button>
                        </form>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b">
                                <tr>
                                    <th class="px-6 py-4 text-left font-semibold">O.S.</th>
                                    <th class="px-6 py-4 text-left font-semibold">Cliente</th>
                                    <th class="px-6 py-4 text-left font-semibold">Aparelho</th>
                                    <th class="px-6 py-4 text-right font-semibold">Total</th>
                                    <th class="px-6 py-4 text-center font-semibold">Status</th>
                                    <th class="px-6 py-4 text-center font-semibold">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($servicos as $s): ?>
                                    <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-6 py-4 font-bold text-blue-600 dark:text-blue-400"><?= htmlspecialchars($s['numero_os']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($s['nome_cliente']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($s['aparelho']) ?></td>
                                        <td class="px-6 py-4 text-right font-bold">R$ <?= number_format($s['valor_total'], 2, ',', '.') ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold <?=
                                                $s['status'] === 'aberta' ? 'bg-blue-100 text-blue-800' :
                                                ($s['status'] === 'andamento' ? 'bg-yellow-100 text-yellow-800' :
                                                ($s['status'] === 'entregue' ? 'bg-green-100 text-green-800' :
                                                'bg-red-100 text-red-800'))
                                            ?>">
                                                <?= ucfirst($s['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center space-x-2">
                                            <a href="servicos.php?action=print&id=<?= $s['id'] ?>" class="text-green-600 hover:text-green-800" title="Imprimir O.S.">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="servicos.php?action=edit&id=<?= $s['id'] ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="servicos.php?action=delete&id=<?= $s['id'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Confirmar?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="max-w-4xl mx-auto">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-8">
                            <?= $action === 'add' ? 'Nova O.S.' : 'Editar O.S.' ?>
                        </h2>
                        <form method="POST" class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 space-y-6">
                            <input type="hidden" name="type" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="id" value="<?= $servico['id'] ?>">
                            <?php endif; ?>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Número O.S. *</label>
                                    <input type="text" name="numero_os" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600 <?= $action === 'add' ? 'bg-blue-50 dark:bg-blue-900' : '' ?>" value="<?= htmlspecialchars($action === 'add' ? $numero_os_gerado : ($servico['numero_os'] ?? '')) ?>" <?= $action === 'add' ? 'readonly' : '' ?>>
                                    <?php if ($action === 'add'): ?>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            <i class="fas fa-info-circle mr-1"></i>Número gerado automaticamente
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Cliente</label>
                                    <select name="id_cliente" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" onchange="preencherClienteOS()">
                                        <option value="">Selecione...</option>
                                        <?php foreach ($clientes as $c): ?>
                                            <option value="<?= $c['id'] ?>" <?= ($servico['id_cliente'] ?? '') == $c['id'] ? 'selected' : '' ?> data-nome="<?= htmlspecialchars($c['nome']) ?>" data-endereco="<?= htmlspecialchars($c['endereco'] ?? '') ?>" data-contato1="<?= htmlspecialchars($c['contato1'] ?? '') ?>" data-contato2="<?= htmlspecialchars($c['contato2'] ?? '') ?>">
                                                <?= htmlspecialchars($c['nome']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Nome Cliente</label>
                                    <input type="text" name="nome_cliente" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($servico['nome_cliente'] ?? '') ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Endereço</label>
                                    <input type="text" name="endereco" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($servico['endereco'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Contato 1</label>
                                    <input type="text" name="contato1" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($servico['contato1'] ?? '') ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Contato 2</label>
                                    <input type="text" name="contato2" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($servico['contato2'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Aparelho *</label>
                                    <input type="text" name="aparelho" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($servico['aparelho'] ?? '') ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Modelo</label>
                                    <input type="text" name="modelo" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($servico['modelo'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="grid grid-cols-6">
                                <div class="col-span-5 mr-[2px]">
                                    <label class="block text-sm font-semibold mb-2">Defeito</label>
                                    <textarea name="defeito" rows="10" class="w-full px-2 py-2 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600 text-sm resize-none h-40"></textarea>
                                </div>
                                    <div class="col-span-1 flex justify-end">
                                    <div>
                                        <label class="block text-sm font-semibold mb-1">Senha</label>
                                        <input type="hidden" name="senha" id="senha-input" value="<?= htmlspecialchars($servico['senha'] ?? '') ?>">
                                        <div class="grid grid-cols-3 gap-1 w-32 h-38">
                                            <?php
                                            // Carrega valores existentes da senha para edição (formato: cellIndex:value)
                                            $senha_map = [];
                                            $senha_str = $servico['senha'] ?? '';
                                            if (!empty($senha_str)) {
                                                $senha_pairs = explode(',', $senha_str);
                                                foreach ($senha_pairs as $pair) {
                                                    $parts = explode(':', $pair);
                                                    if (count($parts) === 2) {
                                                        $senha_map[$parts[0]] = $parts[1];
                                                    }
                                                }
                                            }
                                            for ($i = 0; $i < 9; $i++) {
                                                $value = $senha_map[$i] ?? '';
                                                $filled_class = $value ? 'filled' : '';
                                                echo '<div class="cell-senha" id="cell-senha-' . $i . '" onclick="fillCellSenha(' . $i . ')">' . htmlspecialchars($value) . '</div>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-1">Valor (R$)</label>
                                    <input type="number" name="valor_mao_obra" step="0.01" min="0" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= $servico['valor_mao_obra'] ?? 0 ?>">
                                </div>
                                <div>
                                    <label class="flex items-center text-sm font-semibold mb-2">
                                        <input type="checkbox" name="mostrar_data_entrega" id="mostrar_data_entrega" class="mr-2 rounded border-gray-300 dark:border-gray-600 focus:ring-2 focus:ring-blue-600" <?= !empty($servico['data_entrega']) ? 'checked' : '' ?> onchange="toggleDataEntrega()">
                                        <span>Definir Data Entrega?</span>
                                    </label>
                                    <div id="data_entrega_container">
                                        <label class="block text-sm font-semibold mb-1">Data Entrega</label>
                                        <input type="datetime-local" name="data_entrega" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= !empty($servico['data_entrega']) && $servico['data_entrega'] !== '0000-00-00 00:00:00' ? str_replace(' ', 'T', $servico['data_entrega']) : '' ?>">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Status</label>
                                    <select name="status" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                                        <option value="aberta" <?= ($servico['status'] ?? 'aberta') === 'aberta' ? 'selected' : '' ?>>Aberta</option>
                                        <option value="andamento" <?= ($servico['status'] ?? 'aberta') === 'andamento' ? 'selected' : '' ?>>Andamento</option>
                                        <option value="entregue" <?= ($servico['status'] ?? 'aberta') === 'entregue' ? 'selected' : '' ?>>Entregue</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex space-x-4 pt-4">
                                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                                    <i class="fas fa-save mr-2"></i><?= $action === 'add' ? 'EMITIR O.S.' : 'Atualizar' ?>
                                </button>
                                <a href="servicos.php" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 rounded-lg transition text-center">
                                    <i class="fas fa-times mr-2"></i>Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                    <style>
                        .cell-senha {
                            width: 100%;
                            height: 100%;
                            background-color: #60a5fa;
                            border-radius: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 14px;
                            font-weight: bold;
                            color: #374151;
                            cursor: pointer;
                            border: 2px solid #93c5fd;
                            aspect-ratio: 1;
                        }
                        .cell-senha:hover {
                            background-color: #3b82f6;
                        }
                        .cell-senha.filled {
                            cursor: default;
                            background-color: #bfdbfe;
                        }
                    </style>
                    <script>
                        function preencherClienteOS() {
                            const select = document.querySelector('select[name="id_cliente"]');
                            const option = select.options[select.selectedIndex];
                            if (option.value) {
                                document.querySelector('input[name="nome_cliente"]').value = option.dataset.nome;
                                document.querySelector('input[name="endereco"]').value = option.dataset.endereco;
                                document.querySelector('input[name="contato1"]').value = option.dataset.contato1;
                                document.querySelector('input[name="contato2"]').value = option.dataset.contato2;
                            }
                        }
                        
                        let currentNumber = 1;
                        function fillCellSenha(index) {
                            const cell = document.getElementById('cell-senha-' + index);
                            if (cell.textContent === '') {
                                cell.textContent = currentNumber;
                                cell.classList.add('filled');
                                currentNumber++;
                                
                                // Atualiza o campo oculto com os valores da senha (formato: cellIndex:value)
                                let senhaValues = [];
                                for (let i = 0; i < 9; i++) {
                                    const c = document.getElementById('cell-senha-' + i);
                                    if (c.textContent) {
                                        senhaValues.push(i + ':' + c.textContent);
                                    }
                                }
                                document.getElementById('senha-input').value = senhaValues.join(',');
                                
                                // Se preenchidos todos os 9 números, submete o formulário automaticamente
                                if (senhaValues.length === 9) {
                                    document.querySelector('form').submit();
                                }
                            }
                        }
                        
                        function toggleDataEntrega() {
                            const checkbox = document.getElementById('mostrar_data_entrega');
                            const container = document.getElementById('data_entrega_container');
                            const input = container.querySelector('input[name="data_entrega"]');
                            
                            if (checkbox.checked) {
                                container.classList.remove('hidden');
                                input.disabled = false;
                            } else {
                                container.classList.add('hidden');
                                input.disabled = true;
                                input.value = ''; // Limpa o valor
                            }
                        }
                        
                        // Inicializa estado no load
                        document.addEventListener('DOMContentLoaded', function() {
                            toggleDataEntrega();
                        });
                    </script>
                <?php endif; ?>
            </div>
            <?php require_once __DIR__ . '/../includes/footer.php'; ?>
        </main>
    </div>
</body>
</html>

