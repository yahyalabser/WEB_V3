<?php
    $current_page = $_GET['page'] ?? 'admin';
    $menu = [
        'admin' => ['Dashboard', 'fas fa-tachometer-alt'],
        'vehicles' => ['Véhicules', 'fas fa-car'],
        'maintenance' => ['Maintenance', 'fas fa-wrench'],
        'paiements' => ['Paiements', 'fas fa-credit-card'],
        'reservations' => ['Réservations', 'fas fa-calendar-check'],
        'clients' => ['Clients', 'fas fa-users'],
        'agences' => ['Agences', 'fas fa-map-marker-alt']
    ];
?>

<!-- SIDEBAR DYNAMIQUE -->
<div id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-gradient-to-b from-blue-900 to-blue-800 text-white -translate-x-full lg:translate-x-0 transition-transform z-50">
    <!-- Logo -->
    <div class="p-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-car text-white"></i>
            </div>
            <div>
                <div class="font-bold">DriveEasy</div>
                <div class="text-xs text-blue-300">Admin Panel</div>
            </div>
        </div>
    </div>
    
    <!-- Infos utilisateur connecté -->
    <!-- <?php if (is_logged()): ?>
    <div class="px-4 pb-4 border-b border-blue-700">
        <div class="flex items-center gap-3 p-3 bg-blue-800/50 rounded-lg">
            <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-white text-sm"></i>
            </div>
            <div class="flex-1">
                <div class="text-sm font-medium text-white"><?= $_SESSION['nom_complet'] ?></div>
                <div class="text-xs text-blue-300 capitalize"><?= $_SESSION['role'] ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?> -->
    
    <!-- Menu -->
    <nav class="px-4">
        <?php foreach($menu as $url => $item): 
            $is_active = $current_page == $url;
        ?>
        <a href="/?page=<?= $url ?>" 
           class="flex items-center gap-3 px-3 py-2.5 mb-1 rounded-lg text-sm <?= $is_active ? 'bg-blue-700 text-white' : 'text-blue-200 hover:bg-blue-800' ?>">
            <i class="<?= $item[1] ?> w-5 text-center"></i>
            <span><?= $item[0] ?></span>
            <?php if($is_active): ?>
            <span class="ml-auto w-2 h-2 bg-blue-400 rounded-full"></span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </nav>
    
    <!-- Bouton déconnexion -->
    <?php if (is_logged()): ?>
    <div class="px-4 mt-6 pt-4 border-t border-blue-700">
        <form method="POST" action="?page=logout" class="w-full">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-red-300 hover:bg-red-900 hover:text-white transition-all duration-200">
                <i class="fas fa-sign-out-alt w-5 text-center"></i>
                <span>Déconnexion</span>
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<!-- Overlay pour mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 lg:hidden hidden" onclick="toggleSidebar()"></div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    // Menu toggle pour mobile
    document.getElementById('menuToggle')?.addEventListener('click', toggleSidebar);
</script>