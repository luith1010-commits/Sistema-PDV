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
    $nome = trim($_POST['nome'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $valor_despesa = floatval($_POST['valor_despesa'] ?? 0);

    if (empty($nome) || $valor_despesa <= 0) {
        $error = 'Preenchimento obrigatório: Nome e Valor.';
    } else {
        if ($_POST['type'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO despesas (nome, descricao, valor_despesa) VALUES (?, ?, ?)");
            $stmt->bind_param("ssd", $nome, $descricao, $valor_despesa);

            if ($stmt->execute()) {
                $message = 'Despesa cadastrada com sucesso!';
            } else {
                $error = 'Erro ao cadastrar: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $conn->prepare("UPDATE despesas SET nome = ?, descricao = ?, valor_despesa = ? WHERE id = ?");
            $stmt->bind_param("ssdi", $nome, $descricao, $valor_despesa, $id);

            if ($stmt->execute()) {
                $message = 'Despesa atualizada com sucesso!';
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
    $stmt = $conn->prepare("DELETE FROM despesas WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'Despesa deletada com sucesso!';
    } else {
        $error = 'Erro ao deletar.';
    }
    $stmt->close();
    $action = 'list';
}

// Editar
$despesa = null;
if ($action === 'edit' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("SELECT * FROM despesas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $despesa = $result->fetch_assoc();
    }
    $stmt->close();
}

// Listar
$despesas = [];
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $query = "SELECT * FROM despesas";
    if (!empty($search)) {
        $search = "%$search%";
        $query .= " WHERE nome LIKE ? OR descricao LIKE ?";
        $stmt = $conn->prepare($query . " ORDER BY data_despesa DESC");
        $stmt->bind_param("ss", $search, $search);
    } else {
        $stmt = $conn->prepare($query . " ORDER BY data_despesa DESC");
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $despesas[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Despesas - Cell PDV</title>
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

                <?php if ($action === 'list'): ?>
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white">Despesas</h2>
                        <a href="despesas.php?action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Nova Despesa</span>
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
                                    <th class="px-6 py-4 text-left font-semibold">Nome</th>
                                    <th class="px-6 py-4 text-left font-semibold">Descrição</th>
                                    <th class="px-6 py-4 text-right font-semibold">Valor</th>
                                    <th class="px-6 py-4 text-left font-semibold">Data</th>
                                    <th class="px-6 py-4 text-center font-semibold">Status</th>
                                    <th class="px-6 py-4 text-center font-semibold">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($despesas as $d): ?>
                                    <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-6 py-4 font-bold"><?= htmlspecialchars($d['nome']) ?></td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400 text-xs"><?= htmlspecialchars(substr($d['descricao'] ?? '', 0, 50)) ?></td>
                                        <td class="px-6 py-4 text-right font-bold text-red-600">R$ <?= number_format($d['valor_despesa'], 2, ',', '.') ?></td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400"><?= date('d/m/Y', strtotime($d['data_despesa'])) ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold <?= $d['status'] === 'pago' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                                                <?= ucfirst($d['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center space-x-2">
                                            <a href="despesas.php?action=edit&id=<?= $d['id'] ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="despesas.php?action=delete&id=<?= $d['id'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Confirmar?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>
                    <div class="max-w-2xl mx-auto">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-8">
                            <?= $action === 'add' ? 'Nova Despesa' : 'Editar Despesa' ?>
                        </h2>

                        <form method="POST" class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 space-y-6">
                            <input type="hidden" name="type" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="id" value="<?= $despesa['id'] ?>">
                            <?php endif; ?>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Nome da Despesa *</label>
                                <input type="text" name="nome" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($despesa['nome'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Descrição</label>
                                <textarea name="descricao" rows="4" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600"><?= htmlspecialchars($despesa['descricao'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Valor da Despesa *</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-3 text-gray-500 dark:text-gray-400">R$</span>
                                    <input type="number" name="valor_despesa" required step="0.01" min="0" class="w-full pl-10 px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= $despesa['valor_despesa'] ?? 0 ?>">
                                </div>
                            </div>

                            <div class="flex space-x-4 pt-4">
                                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                                    <i class="fas fa-save mr-2"></i><?= $action === 'add' ? 'Cadastrar' : 'Atualizar' ?>
                                </button>
                                <a href="despesas.php" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 rounded-lg transition text-center">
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
</body>

</html>
