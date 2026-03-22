<?php
/**
 * Header - Barra Superior
 */

$current_user = getCurrentUser();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- Navbar Superior -->
<nav class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-6 py-4 flex items-center justify-between sticky top-0 z-40 shadow-sm">
    <!-- Logo e Nome da Empresa (lado esquerdo) -->
    <div class="flex items-center space-x-3" style="margin-left: 255px;">
<h1 class="text-xl font-bold text-yellow-500">Cell PDV</h1>
    </div>

    <!-- Direita - Usuário e Logout -->
    <div class="flex items-center space-x-6">
        <!-- Data e Hora -->
        <div class="text-sm text-gray-600 dark:text-gray-400 text-right hidden sm:block">
            <div id="data-hora"></div>
        </div>

        <!-- Dropdown Usuário -->
        <div class="relative group">
            <button class="flex items-center space-x-2 px-4 py-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                <div class="w-8 h-8 bg-gradient-to-br from-blue-600 to-blue-700 rounded-full flex items-center justify-center text-white text-sm font-bold">
                    <?= strtoupper(substr($current_user['nome'], 0, 1)) ?>
                </div>
                <span class="text-sm font-medium text-gray-800 dark:text-white hidden sm:inline"><?= htmlspecialchars($current_user['nome']) ?></span>
                <i class="fas fa-chevron-down text-gray-500 dark:text-gray-400 hidden sm:inline"></i>
            </button>

            <!-- Menu Dropdown -->
            <div class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition">
                <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                    <p class="font-semibold text-gray-800 dark:text-white"><?= htmlspecialchars($current_user['nome']) ?></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400"><?= $current_user['role'] === 'admin' ? 'Administrador' : 'Usuário' ?></p>
                </div>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="block px-4 py-3 text-red-600 hover:bg-red-50 dark:hover:bg-gray-700 transition">
                    <i class="fas fa-sign-out-alt mr-2"></i>Sair
                </a>
            </div>
        </div>

        <!-- Toggle Tema (Dark/Light) -->
        <button id="theme-toggle" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
            <i class="fas fa-moon text-gray-600 dark:hidden"></i>
            <i class="fas fa-sun text-yellow-500 hidden dark:inline"></i>
        </button>
    </div>
</nav>

<script>
    // Atualiza data e hora
    function updateDateTime() {
        const now = new Date();
        const formatado = now.toLocaleDateString('pt-BR', {
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        document.getElementById('data-hora').innerText = formatado;
    }
    updateDateTime();
    setInterval(updateDateTime, 60000);

    // Toggle Tema
    const themeToggle = document.getElementById('theme-toggle');
    const htmlElement = document.documentElement;

    // Carrega preferência salva
    if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        htmlElement.classList.add('dark');
    }

    themeToggle.addEventListener('click', () => {
        htmlElement.classList.toggle('dark');
        localStorage.setItem('theme', htmlElement.classList.contains('dark') ? 'dark' : 'light');
    });
</script>
