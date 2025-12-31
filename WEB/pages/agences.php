<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Supprimer agence
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $location_id = (int)$_GET['id'];
    $has_vehicles = fetch("SELECT COUNT(*) as cnt FROM car WHERE location_id = ?", [$location_id]);
    
    if ($has_vehicles['cnt'] == 0) {
        delete('location', 'location_id = ?', [$location_id]);
        flash('success', 'Agence supprimée');
    } else {
        flash('error', 'Impossible: véhicules existants');
    }
    redirect('?page=agences');
}

$agences = fetch_all("SELECT l.*, COUNT(c.car_id) as vehicle_count FROM location l LEFT JOIN car c ON l.location_id = c.location_id GROUP BY l.location_id ORDER BY l.nom");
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
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-6">
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-blue-500">
                <div class="text-2xl font-bold"><?= count($agences) ?></div>
                <div class="text-sm text-gray-600">Total agences</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-green-500">
                <div class="text-2xl font-bold"><?= array_sum(array_column($agences, 'vehicle_count')) ?></div>
                <div class="text-sm text-gray-600">Véhicules totaux</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-purple-500">
                <div class="text-2xl font-bold"><?= count(array_unique(array_column($agences, 'ville'))) ?></div>
                <div class="text-sm text-gray-600">Villes</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mx-6 mb-6 bg-white rounded-xl shadow">
            <div class="p-4 border-b">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="search" id="search" placeholder="Rechercher une agence..." class="w-full px-3 py-2 border rounded text-sm">
                    <select id="city" class="w-full px-3 py-2 border rounded text-sm">
                        <option value="">Toutes les villes</option>
                        <?php 
                        $cities = array_unique(array_column($agences, 'ville'));
                        sort($cities);
                        foreach ($cities as $city): ?>
                        <option value="<?= strtolower($city) ?>"><?= $city ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Grille des agences -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php if ($agences): foreach ($agences as $agence): ?>
                    <div class="bg-white border rounded-lg p-4 hover:shadow-lg transition-shadow" data-search="<?= strtolower($agence['nom'].' '.$agence['ville']) ?>" data-city="<?= strtolower($agence['ville']) ?>">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="font-bold text-lg text-gray-900"><?= $agence['nom'] ?></h3>
                                <p class="text-sm text-gray-600 flex items-center">
                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                    <?= $agence['ville'] ?>
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <a href="?page=agences&action=edit&id=<?= $agence['location_id'] ?>" class="text-green-600 hover:text-green-800">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?page=agences&action=delete&id=<?= $agence['location_id'] ?>" onclick="return confirm('Supprimer cette agence ?')" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="space-y-2 text-sm">
                            <div class="text-gray-600">
                                <i class="fas fa-home mr-2 text-gray-400"></i>
                                <?= $agence['adresse'] ?>
                            </div>
                            <?php if ($agence['telephone']): ?>
                            <div class="text-gray-600">
                                <i class="fas fa-phone mr-2 text-gray-400"></i>
                                <?= $agence['telephone'] ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($agence['email']): ?>
                            <div class="text-gray-600">
                                <i class="fas fa-envelope mr-2 text-gray-400"></i>
                                <?= $agence['email'] ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-4 pt-4 border-t">
                            <div class="flex justify-between items-center">
                                <span class="text-xs text-gray-500">
                                    <?= $agence['vehicle_count'] ?> véhicule(s)
                                </span>
                                <span class="text-xs text-gray-500">
                                    Créée le <?= format_date($agence['date_creation']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="col-span-full text-center py-12">
                        <i class="fas fa-building text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Aucune agence</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
    });

    // Filtrage
    document.getElementById('search')?.addEventListener('input', filter);
    document.getElementById('city')?.addEventListener('change', filter);

    function filter() {
        const search = document.getElementById('search').value.toLowerCase();
        const city = document.getElementById('city').value;
        
        document.querySelectorAll('[data-search]').forEach(card => {
            const matchesSearch = !search || card.dataset.search.includes(search);
            const matchesCity = !city || card.dataset.city === city;
            card.style.display = matchesSearch && matchesCity ? '' : 'none';
        });
    }
    </script>
</body>
</html>
