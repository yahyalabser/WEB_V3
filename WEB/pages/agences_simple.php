<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Supprimer agence
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $has_cars = fetch("SELECT COUNT(*) as cnt FROM car WHERE location_id = ? AND etat_car != 'deleted'", [$id]);
    
    if ($has_cars['cnt'] == 0) {
        delete('location', 'location_id = ?', [$id]);
        flash('success', 'Agence supprimée');
    } else {
        flash('error', 'Impossible: véhicules associés');
    }
    redirect('?page=agences');
}

// Recherche
$search = clean($_GET['search'] ?? '');
$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (nom LIKE ? OR ville LIKE ?)";
    $search_term = "%$search%";
    $params = [$search_term, $search_term];
}

// Agences avec stats
$sql = "
    SELECT l.*, 
           COUNT(c.car_id) as vehicles,
           SUM(c.etat_car = 'available') as available
    FROM location l
    LEFT JOIN car c ON l.location_id = c.location_id
    WHERE $where
    GROUP BY l.location_id
    ORDER BY l.ville, l.nom
";
$agences = fetch_all($sql, $params);

$stats = fetch("
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT ville) as cities
    FROM location
");

$message = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agences - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Agences</h1>
                    <p class="text-sm text-gray-600">Gestion des agences</p>
                </div>
                <a href="?page=agences&action=new" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
                    <i class="fas fa-plus mr-2"></i>Ajouter
                </a>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="mx-6 mt-4">
            <div class="p-4 rounded-lg border <?= $message['type'] === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
                <?= $message['message'] ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-6">
            <div class="bg-white rounded-lg shadow p-5 border-t-4 border-blue-500">
                <div class="text-2xl font-bold"><?= $stats['total'] ?></div>
                <div class="text-sm text-gray-600">Agences</div>
            </div>
            <div class="bg-white rounded-lg shadow p-5 border-t-4 border-green-500">
                <div class="text-2xl font-bold"><?= $stats['cities'] ?></div>
                <div class="text-sm text-gray-600">Villes</div>
            </div>
        </div>

        <!-- Recherche -->
        <form method="GET" class="mx-6 mb-6">
            <input type="hidden" name="page" value="agences">
            <div class="flex gap-4">
                <input type="text" name="search" value="<?= $search ?>" placeholder="Rechercher..." class="flex-1 px-4 py-2 border rounded text-sm">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded text-sm">
                    <i class="fas fa-search mr-2"></i>Rechercher
                </button>
                <a href="?page=agences" class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </form>

        <!-- Liste agences -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mx-6 mb-6">
            <?php if ($agences): foreach ($agences as $loc): ?>
            <div class="bg-white rounded-xl shadow border hover:shadow-lg transition-shadow" data-search="<?= strtolower($loc['nom'].' '.$loc['ville'].' '.$loc['adresse']) ?>">
                <div class="p-6">
                    <!-- Header -->
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900"><?= $loc['nom'] ?></h3>
                            <div class="flex items-center gap-2 text-gray-600 mt-1">
                                <i class="fas fa-map-marker-alt text-sm"></i>
                                <span><?= $loc['ville'] ?></span>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="?page=agences&action=edit&id=<?= $loc['location_id'] ?>" class="text-green-600 hover:text-green-800">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?page=agences&action=delete&id=<?= $loc['location_id'] ?>" onclick="return confirm('Supprimer ?')" class="text-red-600 hover:text-red-800">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Infos -->
                    <div class="space-y-3 mb-6">
                        <div class="flex items-center gap-2 text-sm">
                            <i class="fas fa-road text-gray-400"></i>
                            <span><?= $loc['adresse'] ?></span>
                        </div>
                        <?php if ($loc['telephone']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i class="fas fa-phone text-gray-400"></i>
                            <span><?= $loc['telephone'] ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($loc['email']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i class="fas fa-envelope text-gray-400"></i>
                            <span><?= $loc['email'] ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Stats véhicules -->
                    <div class="grid grid-cols-3 gap-4 p-4 bg-gray-50 rounded-lg">
                        <div class="text-center">
                            <div class="text-xl font-bold text-blue-600"><?= $loc['vehicles'] ?></div>
                            <div class="text-xs text-gray-600">Véhicules</div>
                        </div>
                        <div class="text-center">
                            <div class="text-xl font-bold text-green-600"><?= $loc['available'] ?></div>
                            <div class="text-xs text-gray-600">Disponibles</div>
                        </div>
                        <div class="text-center">
                            <a href="?page=vehicles&location=<?= $loc['location_id'] ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                <i class="fas fa-car mr-1"></i>Voir
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; else: ?>
            <div class="col-span-3 p-8 text-center text-gray-500">
                <div class="flex flex-col items-center">
                    <i class="fas fa-map-marker-alt text-3xl mb-2"></i>
                    <p>Aucune agence</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Menu mobile
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
    });

    // Recherche temps réel
    const searchInput = document.querySelector('input[name="search"]');
    searchInput?.addEventListener('input', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('[data-search]').forEach(card => {
            const text = card.dataset.search?.toLowerCase() || '';
            card.style.display = term ? text.includes(term) ? '' : 'none';
        });
    });
    </script>
</body>
</html>
