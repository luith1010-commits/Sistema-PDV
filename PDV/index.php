<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/auth/middleware.php';

requireAuth();

// Redirecionar usuários normais para vendas se não tiverem acesso ao dashboard
if (!isAdmin()) {
    header('Location: ' . BASE_URL . '/modules/vendas.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Cell PDV</title>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>

<body class="bg-gray-50 dark:bg-gray-900">
    <!-- Header -->
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <div class="flex">
        <!-- Sidebar -->
        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 pt-20 md:pt-0 min-h-screen">
            <!-- Toggle Sidebar Mobile -->
            <div class="md:hidden fixed top-20 left-4 z-20">
                <button id="sidebar-toggle" class="p-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <!-- Conteúdo do Dashboard -->
            <div class="p-4 md:p-8">
                <!-- Título -->
                <div class="mb-8">
                    <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-2">
                        <?php if ($current_user['role'] === ROLE_ADMIN): ?>
                            Bem vindo de volta, CEO <?= htmlspecialchars($current_user['nome']) ?>!
                        <?php else: ?>
                            Bem vindo de volta, <?= htmlspecialchars($current_user['nome']) ?>!
                        <?php endif; ?>
                    </h2>
                </div>

                <!-- Cards de Métricas -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Vendas do dia -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-green-500 hover:shadow-xl transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 dark:text-gray-400 text-sm font-medium">Vendas do dia</p>
                                <p id="total-vendas" class="text-4xl font-bold text-gray-800 dark:text-white mt-2">R$ 0,00</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Hoje</p>
                            </div>
                            <div class="bg-green-100 dark:bg-green-900 p-4 rounded-xl">
                                <i class="fas fa-shopping-cart text-green-600 dark:text-green-400 text-2xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Serviços do dia -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-blue-500 hover:shadow-xl transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 dark:text-gray-400 text-sm font-medium">Serviços do dia</p>
                                <p id="total-servicos" class="text-4xl font-bold text-gray-800 dark:text-white mt-2">R$ 0,00</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Hoje</p>
                            </div>
                            <div class="bg-blue-100 dark:bg-blue-900 p-4 rounded-xl">
                                <i class="fas fa-wrench text-blue-600 dark:text-blue-400 text-2xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Despesas do dia -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 border-l-4 border-red-500 hover:shadow-xl transition">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 dark:text-gray-400 text-sm font-medium">Despesas do dia</p>
                                <p id="total-despesas" class="text-4xl font-bold text-gray-800 dark:text-white mt-2">R$ 0,00</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Hoje</p>
                            </div>
                            <div class="bg-red-100 dark:bg-red-900 p-4 rounded-xl">
                                <i class="fas fa-money-bill-wave text-red-600 dark:text-red-400 text-2xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cards Balanço e Status -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <!-- Balanço Geral -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 hover:shadow-xl transition">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-4">Balanço Geral</h3>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-2">Resultado do mês:</p>
                                <p id="balanço-valor" class="text-5xl font-bold text-green-600 dark:text-green-400">R$ 0,00</p>
                            </div>
                            <div id="balanço-icon" class="text-6xl text-green-200 dark:text-green-900">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Status da Empresa -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 hover:shadow-xl transition">
                        <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-4">Status da Empresa</h3>
                        <div class="flex items-center space-x-4">
                            <div id="status-badge" class="px-6 py-3 bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 rounded-xl font-bold">
                                ✓ Positiva
                            </div>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                <p>Empresa em</p>
                                <p class="font-bold text-lg text-green-600 dark:text-green-400">Situação Saudável</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico Simples -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6 mb-8">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-6">Fluxo Mensal (Últimos 12 Meses)</h3>
                    <div class="flex items-end justify-around h-64 bg-gray-50 dark:bg-gray-700 rounded-lg p-4" id="grafico">
                        <!-- Barras serão geradas por JavaScript -->
                    </div>
                </div>

                <!-- Ranking de Categorias -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-6">
                    <h3 class="text-lg font-bold text-gray-800 dark:text-white mb-6">Categorias que Mais Gastam</h3>
                    <div id="ranking" class="space-y-4">
                        <!-- Itens serão preenchidos por JavaScript -->
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <?php require_once __DIR__ . '/includes/footer.php'; ?>
        </main>
    </div>

    <!-- Script de Gráficos e Dados -->
    <script>
        // Busca dados do dashboard
        async function carregarDados() {
            try {
                const response = await fetch('<?= BASE_URL ?>/api/dashboard_api.php');
                const dados = await response.json();

                if (dados.success) {
                    // Atualiza cards
                    document.getElementById('total-vendas').textContent = `R$ ${parseFloat(dados.total_vendas).toFixed(2).replace('.', ',')}`;
                    document.getElementById('total-servicos').textContent = `R$ ${parseFloat(dados.total_servicos).toFixed(2).replace('.', ',')}`;
                    document.getElementById('total-despesas').textContent = `R$ ${parseFloat(dados.total_despesas).toFixed(2).replace('.', ',')}`;

                    const balanço = parseFloat(dados.total_vendas) + parseFloat(dados.total_servicos) - parseFloat(dados.total_despesas);
                    const balancoElement = document.getElementById('balanço-valor');
                    const balancoIcon = document.getElementById('balanço-icon');
                    const statusBadge = document.getElementById('status-badge');

                    if (balanço >= 0) {
                        balancoElement.textContent = `R$ ${balanço.toFixed(2).replace('.', ',')}`;
                        balancoElement.className = 'text-5xl font-bold text-green-600 dark:text-green-400';
                        balancoIcon.className = 'text-6xl text-green-200 dark:text-green-900';
                        balancoIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
                        statusBadge.innerHTML = '<span class="bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 px-6 py-3 rounded-xl font-bold">✓ Positiva</span>';
                    } else {
                        balancoElement.textContent = `R$ ${Math.abs(balanço).toFixed(2).replace('.', ',')}`;
                        balancoElement.className = 'text-5xl font-bold text-red-600 dark:text-red-400';
                        balancoIcon.className = 'text-6xl text-red-200 dark:text-red-900';
                        balancoIcon.innerHTML = '<i class="fas fa-times-circle"></i>';
                        statusBadge.innerHTML = '<span class="bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 px-6 py-3 rounded-xl font-bold">✗ Negativa</span>';
                    }

                    // Gera gráfico
                    gerarGrafico(dados.meses, dados.vendas_por_mes, dados.servicos_por_mes, dados.despesas_por_mes);

                    // Gera ranking
                    gerarRanking(dados.ranking);
                }
            } catch (error) {
                console.error('Erro ao carregar dados:', error);
            }
        }

        // Gera gráfico de barras simples
        function gerarGrafico(meses, vendas, servicos, despesas) {
            const grafico = document.getElementById('grafico');
            grafico.innerHTML = '';

            const maxValor = Math.max(...vendas, ...servicos, ...despesas);
            const escala = maxValor > 0 ? 240 / maxValor : 1;

            meses.forEach((mes, index) => {
                const vendVal = vendas[index] || 0;
                const servVal = servicos[index] || 0;
                const despVal = despesas[index] || 0;

                const barraContainer = document.createElement('div');
                barraContainer.className = 'flex flex-col items-center space-y-1';

                const vendidaBarra = document.createElement('div');
                vendidaBarra.style.height = (vendVal * escala) + 'px';
                vendidaBarra.className = 'w-3 bg-green-500 rounded-t hover:bg-green-600 transition';
                vendidaBarra.title = `Vendas: R$ ${vendVal.toFixed(2)}`;

                const servicoBarra = document.createElement('div');
                servicoBarra.style.height = (servVal * escala) + 'px';
                servicoBarra.className = 'w-3 bg-blue-500 rounded-t hover:bg-blue-600 transition';
                servicoBarra.title = `Serviços: R$ ${servVal.toFixed(2)}`;

                const despesaBarra = document.createElement('div');
                despesaBarra.style.height = (despVal * escala) + 'px';
                despesaBarra.className = 'w-3 bg-red-500 rounded-t hover:bg-red-600 transition';
                despesaBarra.title = `Despesas: R$ ${despVal.toFixed(2)}`;

                const label = document.createElement('span');
                label.className = 'text-xs text-gray-600 dark:text-gray-400 font-semibold';
                label.textContent = mes;

                barraContainer.appendChild(vendidaBarra);
                barraContainer.appendChild(servicoBarra);
                barraContainer.appendChild(despesaBarra);
                barraContainer.appendChild(label);
                grafico.appendChild(barraContainer);
            });
        }

        // Gera ranking de categorias
        function gerarRanking(ranking) {
            const rankingDiv = document.getElementById('ranking');
            rankingDiv.innerHTML = '';

            ranking.forEach((item, index) => {
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600 transition';
                div.innerHTML = `
                    <div class="flex items-center space-x-4">
                        <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-400 rounded-lg flex items-center justify-center font-bold">
                            ${index + 1}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800 dark:text-white">${item.nome}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">${item.categoria}</p>
                        </div>
                    </div>
                    <span class="text-lg font-bold text-red-600 dark:text-red-400">R$ ${parseFloat(item.valor).toFixed(2).replace('.', ',')}</span>
                `;
                rankingDiv.appendChild(div);
            });
        }

        // Carrega dados ao abrir a página
        carregarDados();
        // Recarrega a cada 5 minutos
        setInterval(carregarDados, 300000);
    </script>
</body>

</html>
