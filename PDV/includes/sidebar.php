<?php
/**
 * Sidebar - Menu Lateral
 */

$menu_items = [
    'vendas' => ['icon' => 'shopping-cart', 'label' => 'Vendas', 'url' => 'modules/vendas.php'],
    'servicos' => ['icon' => 'wrench', 'label' => 'Serviços', 'url' => 'modules/servicos.php'],
    'estoque' => ['icon' => 'boxes', 'label' => 'Estoque', 'url' => 'modules/estoque.php'],
    'despesas' => ['icon' => 'money-bill-wave', 'label' => 'Despesas', 'url' => 'modules/despesas.php'],
    'clientes' => ['icon' => 'users', 'label' => 'Clientes', 'url' => 'modules/clientes.php'],
    'relatorios' => ['icon' => 'chart-bar', 'label' => 'Relatórios', 'url' => 'modules/relatorios.php'],
    'usuarios' => ['icon' => 'user-cog', 'label' => 'Usuários', 'url' => 'modules/usuarios.php'],
];

if (isAdmin()) {
    // Admin tem acesso total, incluindo Inicio
    $pages = [
        'index' => ['icon' => 'home', 'label' => 'Inicio', 'url' => 'index.php'],
    ] + $menu_items;
} else {
    // Usuário normal - verificar permissões
    require_once __DIR__ . '/../config/database.php';
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT module FROM user_permissions WHERE user_id = ? AND can_access = 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $allowed_modules = [];
    while ($row = $result->fetch_assoc()) {
        $allowed_modules[] = $row['module'];
    }
    $stmt->close();

    $pages = array_intersect_key($menu_items, array_flip($allowed_modules));
}

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
if ($current_dir === 'public_html') {
    $current_page = 'index';
}
?>

<!-- Sidebar -->
<aside id="sidebar" class="fixed left-0 top-0 h-screen w-64 bg-gradient-to-b from-gray-900 to-gray-800 text-white overflow-y-auto transition-all duration-300 z-50 md:relative md:top-0 hidden md:flex md:flex-col md:w-64">
    <!-- Logo -->
    <div class="flex items-center space-x-3" style="margin-left: 255px;">
        <img src="<?= BASE_URL ?>/assets/images/cell1.jpg" alt="Logo Cell" class="w-[428px] h-[236px] object-contain">
    </div>

    <!-- Menu Items -->
    <nav class="flex-1 px-4 py-0 space-y-2">
        <?php foreach ($pages as $key => $page): ?>
            <?php
            $isActive = ($key === 'index' && $current_page === 'index') ||
                ($key !== 'index' && $current_page === $key) ||
                ($key !== 'index' && $current_dir === 'modules' && basename($_SERVER['PHP_SELF'], '.php') === $key);
            $activeClass = $isActive ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-700';
            ?>
            <a href="<?= BASE_URL ?>/<?= $page['url'] ?>" class="flex items-center space-x-3 px-4 py-3 rounded-lg transition <?= $activeClass ?>">
                <i class="fas fa-<?= $page['icon'] ?> text-lg"></i>
                <span class="font-medium"><?= $page['label'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>


</aside>

<!-- Toggle Sidebar Mobile -->
<script>
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
        });
    }

    // Fecha sidebar ao clicar em um link (mobile)
    document.querySelectorAll('#sidebar a').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 768) {
                sidebar.classList.add('hidden');
            }
        });
    });
</script>
