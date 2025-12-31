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
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-6">
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-blue-700 mb-1"><?= count($agences) ?></div>
                        <div class="text-sm text-blue-600 font-medium">Total agences</div>
                        <div class="text-xs text-blue-500 mt-1">Sur le réseau</div>
                    </div>
                    <div class="w-12 h-12 bg-blue-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-store text-blue-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-green-700 mb-1"><?= array_sum(array_column($agences, 'vehicle_count')) ?></div>
                        <div class="text-sm text-green-600 font-medium">Véhicules totaux</div>
                        <div class="text-xs text-green-500 mt-1">Dans le parc</div>
                    </div>
                    <div class="w-12 h-12 bg-green-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-car text-green-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-purple-700 mb-1"><?= count(array_unique(array_column($agences, 'ville'))) ?></div>
                        <div class="text-sm text-purple-600 font-medium">Villes</div>
                        <div class="text-xs text-purple-500 mt-1">Couvertes</div>
                    </div>
                    <div class="w-12 h-12 bg-purple-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-map-marked-alt text-purple-700"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mx-6 mb-6 bg-gradient-to-r from-white to-gray-50 rounded-xl shadow-lg border border-gray-100">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold mb-4 text-gray-800 flex items-center">
                    <i class="fas fa-filter text-blue-500 mr-2"></i>
                    Filtres de recherche
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="search" id="search" placeholder="Rechercher une agence..." class="w-full pl-10 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                    </div>
                    <select id="city" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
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
                    <div class="bg-gradient-to-br from-white to-gray-50 border border-gray-200 rounded-xl p-6 hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1" data-search="<?= strtolower($agence['nom'].' '.$agence['ville']) ?>" data-city="<?= strtolower($agence['ville']) ?>">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex-1">
                                <h3 class="font-bold text-xl text-gray-900 mb-2 flex items-center">
                                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-2">
                                        <i class="fas fa-store text-blue-600 text-sm"></i>
                                    </div>
                                    <?= $agence['nom'] ?>
                                </h3>
                                <p class="text-sm text-gray-600 flex items-center font-medium">
                                    <i class="fas fa-map-marker-alt mr-2 text-red-500"></i>
                                    <?= $agence['ville'] ?>
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <a href="?page=agences&action=edit&id=<?= $agence['location_id'] ?>" class="w-8 h-8 bg-green-100 text-green-600 rounded-full flex items-center justify-center hover:bg-green-200 transition-colors duration-200">
                                    <i class="fas fa-edit text-sm"></i>
                                </a>
                                <a href="?page=agences&action=delete&id=<?= $agence['location_id'] ?>" onclick="return confirm('Supprimer cette agence ?')" class="w-8 h-8 bg-red-100 text-red-600 rounded-full flex items-center justify-center hover:bg-red-200 transition-colors duration-200">
                                    <i class="fas fa-trash text-sm"></i>
                                </a>
                            </div>
                        </div>
                        
                        <div class="space-y-3 text-sm">
                            <?php if ($agence['adresse']): ?>
                            <div class="flex items-start text-gray-600">
                                <i class="fas fa-home mr-3 text-gray-400 mt-0.5"></i>
                                <span class="flex-1"><?= $agence['adresse'] ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($agence['telephone']): ?>
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-phone mr-3 text-gray-400"></i>
                                <span><?= $agence['telephone'] ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($agence['email']): ?>
                            <div class="flex items-center text-gray-600">
                                <i class="fas fa-envelope mr-3 text-gray-400"></i>
                                <span class="truncate"><?= $agence['email'] ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <div class="flex justify-between items-center">
                                <div class="flex items-center">
                                    <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center mr-2">
                                        <i class="fas fa-car text-blue-600 text-xs"></i>
                                    </div>
                                    <span class="text-sm font-medium text-gray-700">
                                        <?= $agence['vehicle_count'] ?> véhicule(s)
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500">
                                    <?= format_date($agence['date_creation']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="col-span-full text-center py-12">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-building text-gray-400 text-3xl"></i>
                        </div>
                        <p class="text-gray-500 font-medium text-lg">Aucune agence trouvée</p>
                        <p class="text-gray-400 text-sm mt-2">Commencez par ajouter une agence</p>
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
