<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Supprimer véhicule
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $car_id = (int)$_GET['id'];
    $has_active = fetch("SELECT COUNT(*) as cnt FROM contrat WHERE car_id = ? AND status_contrat IN ('active', 'pending')", [$car_id]);
    
    if ($has_active['cnt'] == 0) {
        update('car', ['etat_car' => 'deleted'], 'car_id = ?', [$car_id]);
        flash('success', 'Véhicule supprimé');
    } else {
        flash('error', 'Impossible: réservations actives');
    }
    redirect('?page=vehicles');
}

$vehicles = fetch_all("
    SELECT c.*, l.nom as location_nom, l.ville
    FROM car c
    LEFT JOIN location l ON c.location_id = l.location_id
    WHERE c.etat_car != 'deleted'
    ORDER BY c.car_id DESC
");

$stats = fetch("
    SELECT 
        COUNT(*) as total,
        SUM(etat_car = 'available') as available,
        SUM(etat_car = 'unavailable') as unavailable,
        SUM(etat_car = 'maintenance') as maintenance
    FROM car WHERE etat_car != 'deleted'
");

$message = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Véhicules - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Véhicules</h1>
                    <p class="text-sm text-gray-600">Gestion du parc automobile</p>
                </div>
                <a href="?page=vehicles&action=new" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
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
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 p-6">
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-blue-700 mb-1"><?= $stats['total'] ?></div>
                        <div class="text-sm text-blue-600 font-medium">Total</div>
                        <div class="text-xs text-blue-500 mt-1">Parc automobile</div>
                    </div>
                    <div class="w-12 h-12 bg-blue-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-car text-blue-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-green-700 mb-1"><?= $stats['available'] ?></div>
                        <div class="text-sm text-green-600 font-medium">Disponibles</div>
                        <div class="text-xs text-green-500 mt-1">Prêts à louer</div>
                    </div>
                    <div class="w-12 h-12 bg-green-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-red-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-red-700 mb-1"><?= $stats['unavailable'] ?></div>
                        <div class="text-sm text-red-600 font-medium">Indisponibles</div>
                        <div class="text-xs text-red-500 mt-1">En location</div>
                    </div>
                    <div class="w-12 h-12 bg-red-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-times-circle text-red-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-orange-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-orange-700 mb-1"><?= $stats['maintenance'] ?></div>
                        <div class="text-sm text-orange-600 font-medium">Maintenance</div>
                        <div class="text-xs text-orange-500 mt-1">En réparation</div>
                    </div>
                    <div class="w-12 h-12 bg-orange-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-tools text-orange-700"></i>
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
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="search" id="search" placeholder="Rechercher..." class="w-full pl-10 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                    </div>
                    <select id="status" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                        <option value="">Tous statuts</option>
                        <option value="available">Disponible</option>
                        <option value="unavailable">Indisponible</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                    <button onclick="location.reload()" class="bg-gradient-to-r from-gray-100 to-gray-200 hover:from-gray-200 hover:to-gray-300 text-gray-700 px-4 py-3 rounded-lg text-sm font-medium transition-all duration-300 transform hover:scale-105 flex items-center justify-center">
                        <i class="fas fa-redo mr-2"></i>Réinitialiser
                    </button>
                </div>
            </div>

            <!-- Grille des véhicules -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php if ($vehicles): foreach ($vehicles as $v): ?>
                    <div class="bg-gradient-to-br from-white to-gray-50 border border-gray-200 rounded-xl overflow-hidden hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1" data-search="<?= strtolower($v['matriculation'].' '.$v['marque'].' '.$v['model']) ?>" data-status="<?= $v['etat_car'] ?>">
                        <div class="relative">
                            <div class="h-32 bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center relative overflow-hidden">
                                <div class="absolute inset-0 bg-black opacity-10"></div>
                                <i class="fas fa-car text-white text-4xl relative z-10"></i>
                            </div>
                            <div class="absolute top-3 right-3">
                                <?php
                                $status_colors = [
                                    'available' => 'bg-green-100 text-green-800 border-green-200',
                                    'unavailable' => 'bg-red-100 text-red-800 border-red-200',
                                    'maintenance' => 'bg-orange-100 text-orange-800 border-orange-200'
                                ];
                                $status_labels = [
                                    'available' => 'Disponible',
                                    'unavailable' => 'Indisponible',
                                    'maintenance' => 'Maintenance'
                                ];
                                ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border <?= $status_colors[$v['etat_car']] ?>">
                                    <?= $status_labels[$v['etat_car']] ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="p-5">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex-1">
                                    <h3 class="font-bold text-xl text-gray-900 mb-1"><?= $v['marque'] ?> <?= $v['model'] ?></h3>
                                    <p class="text-sm text-gray-600 font-medium flex items-center">
                                        <i class="fas fa-id-card mr-2 text-blue-500"></i>
                                        <?= $v['matriculation'] ?>
                                    </p>
                                </div>
                                <div class="flex gap-2">
                                    <a href="?page=vehicles&action=edit&id=<?= $v['car_id'] ?>" class="w-8 h-8 bg-green-100 text-green-600 rounded-full flex items-center justify-center hover:bg-green-200 transition-colors duration-200">
                                        <i class="fas fa-edit text-sm"></i>
                                    </a>
                                    <a href="?page=vehicles&action=delete&id=<?= $v['car_id'] ?>" onclick="return confirm('Supprimer ce véhicule ?')" class="w-8 h-8 bg-red-100 text-red-600 rounded-full flex items-center justify-center hover:bg-red-200 transition-colors duration-200">
                                        <i class="fas fa-trash text-sm"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600 flex items-center">
                                        <i class="fas fa-calendar mr-2 text-gray-400"></i>
                                        Année
                                    </span>
                                    <span class="font-medium text-gray-800"><?= $v['annee'] ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600 flex items-center">
                                        <i class="fas fa-gas-pump mr-2 text-gray-400"></i>
                                        Carburant
                                    </span>
                                    <span class="font-medium text-gray-800"><?= $v['carburant'] ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600 flex items-center">
                                        <i class="fas fa-tag mr-2 text-gray-400"></i>
                                        Prix/jour
                                    </span>
                                    <span class="font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded"><?= number_format($v['prix_jour'], 0, ',', ' ') ?> DH</span>
                                </div>
                                <?php if ($v['location_nom']): ?>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-600 flex items-center">
                                        <i class="fas fa-map-marker-alt mr-2 text-gray-400"></i>
                                        Agence
                                    </span>
                                    <span class="font-medium text-gray-800"><?= $v['location_nom'] ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="col-span-full text-center py-12">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-car text-gray-400 text-3xl"></i>
                        </div>
                        <p class="text-gray-500 font-medium text-lg">Aucun véhicule trouvé</p>
                        <p class="text-gray-400 text-sm mt-2">Commencez par ajouter un véhicule au parc</p>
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
    document.getElementById('status')?.addEventListener('change', filter);

    function filter() {
        const search = document.getElementById('search').value.toLowerCase();
        const status = document.getElementById('status').value;
        
        document.querySelectorAll('[data-search]').forEach(card => {
            const matchesSearch = !search || card.dataset.search.includes(search);
            const matchesStatus = !status || card.dataset.status === status;
            card.style.display = matchesSearch && matchesStatus ? '' : 'none';
        });
    }
    </script>
</body>
</html>
