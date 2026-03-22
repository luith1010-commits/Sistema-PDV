<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../auth/middleware.php';

requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = '';
$error = '';

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? ROLE_USER;

    if (empty($nome) || empty($email)) {
        $error = 'Preenchimento obrigatório: Nome e Email.';
    } else {
        if ($_POST['type'] === 'add') {
            $senha = $_POST['senha'] ?? '';
            if (empty($senha) || strlen($senha) < 6) {
                $error = 'Senha deve ter no mínimo 6 caracteres.';
            } else {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (nome, email, senha_hash, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nome, $email, $senha_hash, $role);

                try {
                    if ($stmt->execute()) {
                        $user_id = $conn->insert_id;
                        // Inserir permissões se for admin adicionando
                        if (isAdmin()) {
                            $modules = ['vendas', 'servicos', 'estoque', 'clientes', 'despesas', 'relatorios'];
                            foreach ($modules as $module) {
                                $can_access = isset($_POST['permissions'][$module]) ? 1 : 0;
                                $stmt_perm = $conn->prepare("INSERT INTO user_permissions (user_id, module, can_access) VALUES (?, ?, ?)");
                                $stmt_perm->bind_param("isi", $user_id, $module, $can_access);
                                $stmt_perm->execute();
                                $stmt_perm->close();
                            }
                        }
                        $message = 'Usuário cadastrado com sucesso!';
                    } else {
                        $error = str_contains($stmt->error, 'Duplicate') ? 'Email já cadastrado!' : 'Erro: ' . $stmt->error;
                    }
                } catch (mysqli_sql_exception $e) {
                    $error = str_contains($e->getMessage(), 'Duplicate') ? 'Email já cadastrado!' : 'Erro: ' . $e->getMessage();
                }
                $stmt->close();
            }
        } else {
            $id = intval($_POST['id'] ?? 0);
            $senha = $_POST['senha'] ?? '';
            if (!empty($senha)) {
                if (strlen($senha) < 6) {
                    $error = 'Senha deve ter no mínimo 6 caracteres.';
                } else {
                    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET nome = ?, email = ?, role = ?, senha_hash = ? WHERE id = ?");
                    $stmt->bind_param("ssssi", $nome, $email, $role, $senha_hash, $id);
                }
            } else {
                $stmt = $conn->prepare("UPDATE users SET nome = ?, email = ?, role = ? WHERE id = ?");
                $stmt->bind_param("sssi", $nome, $email, $role, $id);
            }

            if (empty($error) && $stmt->execute()) {
                // Atualizar permissões se for admin editando
                if (isAdmin()) {
                    $modules = ['vendas', 'servicos', 'estoque', 'clientes', 'despesas', 'relatorios'];
                    foreach ($modules as $module) {
                        $can_access = isset($_POST['permissions'][$module]) ? 1 : 0;
                        $stmt_perm = $conn->prepare("INSERT INTO user_permissions (user_id, module, can_access) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE can_access = ?");
                        $stmt_perm->bind_param("isii", $id, $module, $can_access, $can_access);
                        $stmt_perm->execute();
                        $stmt_perm->close();
                    }
                }
                $message = 'Usuário atualizado com sucesso!';
            } elseif (empty($error)) {
                $error = 'Erro ao atualizar.';
            }
            if (isset($stmt)) $stmt->close();
        }
    }
}

// Deletar
if ($action === 'delete' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("UPDATE users SET status = 'inativo' WHERE id = ? AND id != ?");
    $user_id = $_SESSION['user_id'];
    $stmt->bind_param("ii", $id, $user_id);
    if ($stmt->execute()) {
        $message = 'Usuário deletado com sucesso!';
    } else {
        $error = 'Erro ao deletar.';
    }
    $stmt->close();
    $action = 'list';
}

// Editar
$usuario = null;
$permissions = [];
if ($action === 'edit' && $id) {
    $id = intval($id);
    $stmt = $conn->prepare("SELECT id, nome, email, role FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
    }
    $stmt->close();

    // Buscar permissões do usuário
    $stmt_perm = $conn->prepare("SELECT module, can_access FROM user_permissions WHERE user_id = ?");
    $stmt_perm->bind_param("i", $id);
    $stmt_perm->execute();
    $result_perm = $stmt_perm->get_result();
    while ($row = $result_perm->fetch_assoc()) {
        $permissions[$row['module']] = $row['can_access'];
    }
    $stmt_perm->close();
}

// Listar
$usuarios = [];
if ($action === 'list') {
    $stmt = $conn->prepare("SELECT id, nome, email, role, status, created_at FROM users WHERE status = 'ativo' ORDER BY created_at DESC");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuários - Cell PDV</title>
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
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white">Usuários</h2>
                        <a href="usuarios.php?action=add" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg transition flex items-center space-x-2">
                            <i class="fas fa-plus"></i>
                            <span>Novo Usuário</span>
                        </a>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100 dark:bg-gray-700 border-b">
                                <tr>
                                    <th class="px-6 py-4 text-left font-semibold">Nome</th>
                                    <th class="px-6 py-4 text-left font-semibold">Email</th>
                                    <th class="px-6 py-4 text-center font-semibold">Role</th>
                                    <th class="px-6 py-4 text-left font-semibold">Data Criação</th>
                                    <th class="px-6 py-4 text-center font-semibold">Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $u): ?>
                                    <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-6 py-4 font-bold"><?= htmlspecialchars($u['nome']) ?></td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400"><?= htmlspecialchars($u['email']) ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-3 py-1 rounded-full text-xs font-bold <?= $u['role'] === 'admin' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700' ?>">
                                                <?= ucfirst($u['role']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                                        <td class="px-6 py-4 text-center space-x-2">
                                            <a href="usuarios.php?action=edit&id=<?= $u['id'] ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                                <a href="usuarios.php?action=delete&id=<?= $u['id'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Confirmar?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>
                    <div class="max-w-2xl mx-auto">
                        <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-8">
                            <?= $action === 'add' ? 'Novo Usuário' : 'Editar Usuário' ?>
                        </h2>

                        <form method="POST" class="bg-white dark:bg-gray-800 rounded-lg shadow-lg p-8 space-y-6">
                            <input type="hidden" name="type" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
                            <?php if ($action === 'edit'): ?>
                                <input type="hidden" name="id" value="<?= $usuario['id'] ?>">
                            <?php endif; ?>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Nome *</label>
                                <input type="text" name="nome" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($usuario['nome'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Email *</label>
                                <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Senha<?= $action === 'add' ? ' *' : ' (deixe em branco para manter a atual)' ?></label>
                                <input type="password" name="senha"<?= $action === 'add' ? ' required' : '' ?> minlength="6" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600" placeholder="Mínimo 6 caracteres">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold mb-2">Role (Permissão)</label>
                                <select name="role" class="w-full px-4 py-3 border border-gray-300 dark:border-gray-600 rounded-lg dark:bg-gray-700 dark:text-white outline-none focus:ring-2 focus:ring-blue-600">
                                    <option value="normal" <?= ($usuario['role'] ?? '') === 'normal' ? 'selected' : '' ?>>Usuário Normal</option>
                                    <option value="admin" <?= ($usuario['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                                </select>
                            </div>

                            <?php if (isAdmin()): ?>
                            <div>
                                <label class="block text-sm font-semibold mb-4">Acesso aos Formulários (para Usuário Normal)</label>
                                <div class="grid grid-cols-2 gap-4">
                                    <?php
                                    $modules = [
                                        'vendas' => 'Vendas',
                                        'servicos' => 'Serviços',
                                        'estoque' => 'Estoque',
                                        'clientes' => 'Clientes',
                                        'despesas' => 'Despesas',
                                        'relatorios' => 'Relatórios'
                                    ];
                                    foreach ($modules as $key => $label):
                                        $checked = isset($permissions[$key]) && $permissions[$key] ? 'checked' : '';
                                    ?>
                                    <div class="flex items-center">
                                        <input type="checkbox" name="permissions[<?= $key ?>]" value="1" id="perm_<?= $key ?>" class="mr-2" <?= $checked ?>>
                                        <label for="perm_<?= $key ?>" class="text-sm font-medium text-gray-700 dark:text-gray-300"><?= $label ?></label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="flex space-x-4 pt-4">
                                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg transition">
                                    <i class="fas fa-save mr-2"></i><?= $action === 'add' ? 'Cadastrar' : 'Atualizar' ?>
                                </button>
                                <a href="usuarios.php" class="flex-1 bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 rounded-lg transition text-center">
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
