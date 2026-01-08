<?php
    $current_page = $_GET['page'] ?? 'admin';
    $menu = [
        'admin' => ['Dashboard', 'fas fa-tachometer-alt'],
        'vehicles' => ['Véhicules', 'fas fa-car'],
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