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
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-6">
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-blue-500">
                <div class="text-2xl font-bold"><?= $stats['total'] ?></div>
                <div class="text-sm text-gray-600">Total</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-green-500">
                <div class="text-2xl font-bold"><?= $stats['available'] ?></div>
                <div class="text-sm text-gray-600">Disponibles</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-red-500">
                <div class="text-2xl font-bold"><?= $stats['unavailable'] ?></div>
                <div class="text-sm text-gray-600">Indisponibles</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-orange-500">
                <div class="text-2xl font-bold"><?= $stats['maintenance'] ?></div>
                <div class="text-sm text-gray-600">Maintenance</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mx-6 mb-6 bg-white rounded-xl shadow">
            <div class="p-4 border-b">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="search" id="search" placeholder="Rechercher..." class="w-full px-3 py-2 border rounded text-sm">
                    <select id="status" class="w-full px-3 py-2 border rounded text-sm">
                        <option value="">Tous statuts</option>
                        <option value="available">Disponible</option>
                        <option value="unavailable">Indisponible</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                    <button onclick="location.reload()" class="bg-gray-100 text-gray-700 px-3 py-2 rounded text-sm">
                        <i class="fas fa-redo mr-2"></i>Réinitialiser
                    </button>
                </div>
            </div>

            <!-- Grille des véhicules -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php if ($vehicles): foreach ($vehicles as $v): ?>
                    <div class="bg-white border rounded-lg overflow-hidden hover:shadow-lg transition-shadow" data-search="<?= strtolower($v['matriculation'].' '.$v['marque'].' '.$v['model']) ?>" data-status="<?= $v['etat_car'] ?>">
                        <div class="relative">
                            <div class="h-32 bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                                <i class="fas fa-car text-white text-4xl"></i>
                            </div>
                            <div class="absolute top-2 right-2">
                                <?php
                                $status_colors = [
                                    'available' => 'bg-green-100 text-green-800',
                                    'unavailable' => 'bg-red-100 text-red-800',
                                    'maintenance' => 'bg-orange-100 text-orange-800'
                                ];
                                $status_labels = [
                                    'available' => 'Disponible',
                                    'unavailable' => 'Indisponible',
                                    'maintenance' => 'Maintenance'
                                ];
                                ?>
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium <?= $status_colors[$v['etat_car']] ?>">
                                    <?= $status_labels[$v['etat_car']] ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="p-4">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <h3 class="font-bold text-lg"><?= $v['marque'] ?> <?= $v['model'] ?></h3>
                                    <p class="text-sm text-gray-600"><?= $v['matriculation'] ?></p>
                                </div>
                                <div class="flex gap-1">
                                    <a href="?page=vehicles&action=edit&id=<?= $v['car_id'] ?>" class="text-green-600 hover:text-green-800 p-1">
                                        <i class="fas fa-edit text-sm"></i>
                                    </a>
                                    <a href="?page=vehicles&action=delete&id=<?= $v['car_id'] ?>" onclick="return confirm('Supprimer ce véhicule ?')" class="text-red-600 hover:text-red-800 p-1">
                                        <i class="fas fa-trash text-sm"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <div class="space-y-1 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Année:</span>
                                    <span><?= $v['annee'] ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Carburant:</span>
                                    <span><?= $v['carburant'] ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Prix/jour:</span>
                                    <span class="font-bold text-blue-600"><?= number_format($v['prix_jour'], 0, ',', ' ') ?> DH</span>
                                </div>
                                <?php if ($v['location_nom']): ?>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Agence:</span>
                                    <span><?= $v['location_nom'] ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="col-span-full text-center py-12">
                        <i class="fas fa-car text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Aucun véhicule</p>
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
