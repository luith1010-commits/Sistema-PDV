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
    $documento = trim($_POST['documento'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $contato1 = trim($_POST['contato1'] ?? '');
    $contato2 = trim($_POST['contato2'] ?? '');
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (empty($nome) || empty($documento)) {
        $error = 'Preenchimento obrigatório: Nome e Documento.';
    } else {
        if ($_POST['type'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO clientes (nome, documento, endereco, contato1, contato2, whatsapp, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $nome, $documento, $endereco, $contato1, $contato2, $whatsapp, $email);

            if ($stmt->execute()) {
                $message = 'Cliente cadastrado com sucesso!';
            } else {
                $error = str_contains($stmt->error, 'Duplicate') ? 'Documento já cadastrado!' : 'Erro: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $id = intval($_POST['id'] ?? 0);
            $stmt = $conn->prepare("UPDATE clientes SET nome = ?, documento = ?, endereco = ?, contato1 = ?, contato2 = ?, whatsapp = ?, email = ? WHERE id = ?");
            $stmt->bind_param("sssssssi", $nome, $documento, $endereco, $contato1, $contato2, $whatsapp, $email, $id);

            if ($stmt->execute()) {
                $message = 'Cliente atualizado com sucesso!';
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
    $stmt = $conn->prepare("UPDATE clientes SET status = 'inativo' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = 'Cliente deletado com sucesso!';
    } else {
        $error = 'Erro ao deletar.';
    }
    $stmt->close();
    $action = 'list';
}

// Editar
$cliente = null;
if ($action === 'edit' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $cliente = $result->fetch_assoc();
    }
    $stmt->close();
}

// Listar
$clientes = [];
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $query = "SELECT * FROM clientes WHERE status = 'ativo'";
    if (!empty($search)) {
        $search = "%$search%";
        $query .= " AND (nome LIKE ? OR documento LIKE ?)";
        $stmt = $conn->prepare($query . " ORDER BY nome");
        $stmt->bind_param("ss", $search, $search);
    } else {
        $stmt = $conn->prepare($query . " ORDER BY nome");
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $clientes[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - Cell PDV</title>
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
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white">Clientes</h2>
                        <a href="clientes.php?action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Novo Cliente</span>
                        </a>
                    </div>

                    <div class="mb-6 bg-white dark:bg-gray-800 rounded-lg p-4 shadow">
                        <form method="GET" class="flex space-x-2">
                            <input type="text" name="search" placeholder="Buscar por nome ou documento..." class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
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
                                    <th class="px-6 py-4 text-left font-semibold">Documento</th>
                                    <th class="px-6 py-4 text-left font-semibold">Contato</th>
                                    <th class="px-6 py-4 text-left font-semibold">WhatsApp</th>
                                    <th class="px-6 py-4 text-center font-semibold">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clientes as $c): ?>
                                    <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-6 py-4 font-bold"><?= htmlspecialchars($c['nome']) ?></td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400"><?= htmlspecialchars($c['documento']) ?></td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400"><?= htmlspecialchars($c['contato1'] ?? '') ?></td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                                            <?php if ($c['whatsapp']): ?>
                                                <a href="https://wa.me/55<?= preg_replace('/\D/', '', $c['whatsapp']) ?>" target="_blank" class="text-green-600 hover:text-green-800">
                                                    <i class="fab fa-whatsapp"></i> <?= htmlspecialchars($c['whatsapp']) ?>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-center space-x-2">
                                            <a href="clientes.php?action=edit&id=<?= $c['id'] ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="clientes.php?action=delete&id=<?= $c['id'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Confirmar?')">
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
                            <?= $action === 'add' ? 'Novo Cliente' : 'Editar Cliente' ?>
                        </h2>

                        <form method="POST" class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 space-y-6">
                            <input type="hidden" name="type" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="id" value="<?= $cliente['id'] ?>">
                            <?php endif; ?>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Nome *</label>
                                <input type="text" name="nome" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['nome'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Documento (CPF/CNPJ) *</label>
                                <input type="text" name="documento" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['documento'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Endereço</label>
                                <input type="text" name="endereco" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['endereco'] ?? '') ?>">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Contato 1</label>
                                    <input type="text" name="contato1" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['contato1'] ?? '') ?>" placeholder="(11) 9 8765-4321">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Contato 2</label>
                                    <input type="text" name="contato2" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['contato2'] ?? '') ?>" placeholder="(11) 9 8765-4321">
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-semibold mb-2">WhatsApp</label>
                                    <input type="text" name="whatsapp" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['whatsapp'] ?? '') ?>" placeholder="(11) 9 8765-4321">
                                </div>
                                <div>
                                    <label class="block text-sm font-semibold mb-2">Email</label>
                                    <input type="email" name="email" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($cliente['email'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="flex space-x-4 pt-4">
                                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                                    <i class="fas fa-save mr-2"></i><?= $action === 'add' ? 'Cadastrar' : 'Atualizar' ?>
                                </button>
                                <a href="clientes.php" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 rounded-lg transition text-center">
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
