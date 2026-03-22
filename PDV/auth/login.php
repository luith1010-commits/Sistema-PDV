<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

// Se já está autenticado, redireciona para dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    // Validações
    if (empty($email) || empty($senha)) {
        $error = 'Email e senha são obrigatórios.';
    } else {
        // Busca usuário no banco
        $status = 'ativo';
        $stmt = $conn->prepare("SELECT id, nome, email, senha_hash, role FROM users WHERE email = ? AND status = ?");
        $stmt->bind_param("ss", $email, $status);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verifica senha
            if (password_verify($senha, $user['senha_hash'])) {
                // Cria sessão
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nome'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['login_time'] = time();

                // Redireciona para dashboard
                header('Location: ' . BASE_URL . '/index.php');
                exit;
            } else {
                $error = 'Email ou senha incorretos.';
            }
        } else {
            $error = 'Email ou senha incorretos.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Cell PDV</title>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body class="min-h-screen flex items-center justify-center" style="background: linear-gradient(135deg, rgba(0,0,0,0.8) 0%, rgba(20,20,20,0.9) 100%), url('../assets/images/imglogin.JPG'); background-size: cover; background-position: center;">
    <div class="max-w-md w-full bg-gray-900 bg-opacity-90 rounded-2xl shadow-2xl overflow-hidden border border-yellow-500 border-opacity-50">
        <!-- Header -->
        <div class="bg-gradient-to-r from-gray-800 to-gray-900 px-8 py-12 text-center border-b border-yellow-500 border-opacity-30">
            <div class="text-4xl mb-2">
                <i class="fas fa-mobile-alt text-yellow-400"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">SISTEMA PDV</h1>
            <p class="text-yellow-200">Sistema de Ponto de Venda</p>
        </div>

        <!-- Form -->
        <div class="px-8 py-10">
            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-900 bg-opacity-50 border border-red-500 text-red-200 rounded-lg flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-400"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-yellow-200 mb-2">
                        <i class="fas fa-envelope mr-2 text-yellow-400"></i>Email
                    </label>
                    <input type="email" name="email" required class="w-full px-4 py-3 bg-gray-800 border border-yellow-500 border-opacity-50 text-white rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-transparent outline-none transition placeholder-gray-400" placeholder="admin@cellpdv.com" value="<?= htmlspecialchars($email ?? '') ?>">
                </div>

                <!-- Senha -->
                <div>
                    <label class="block text-sm font-medium text-yellow-200 mb-2">
                        <i class="fas fa-lock mr-2 text-yellow-400"></i>Senha
                    </label>
                    <input type="password" name="senha" required class="w-full px-4 py-3 bg-gray-800 border border-yellow-500 border-opacity-50 text-white rounded-lg focus:ring-2 focus:ring-yellow-500 focus:border-transparent outline-none transition placeholder-gray-400" placeholder="Sua senha">
                </div>

                <!-- Botão -->
                <button type="submit" class="w-full bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-gray-900 font-bold py-3 rounded-lg transition duration-300 transform hover:scale-105">
                    <i class="fas fa-sign-in-alt mr-2"></i>Entrar
                </button>
            </form>

            <!-- Info -->
            <div class="mt-8 p-4 bg-gray-800 bg-opacity-50 border border-yellow-500 border-opacity-30 rounded-lg">
                <p class="text-sm text-yellow-200 mb-2">
                    <span class="font-semibold text-yellow-400">Email padrão:</span><br>
                    admin@cellpdv.com
                </p>
                <p class="text-sm text-yellow-200">
                    <span class="font-semibold text-yellow-400">Senha padrão:</span><br>
                    Admin@123
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="bg-gray-800 bg-opacity-50 px-8 py-4 text-center text-sm text-yellow-200 border-t border-yellow-500 border-opacity-30">
            <p>Cell PDV © 2026 - Todos os direitos reservados</p>
        </div>
    </div>
</body>

</html>
