<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Supprimer réservation
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $reservation_id = (int)$_GET['id'];
    $reservation = fetch("SELECT car_id, status_contrat FROM contrat WHERE contrat_id = ?", [$reservation_id]);
    
    if ($reservation) {
        delete('contrat', 'contrat_id = ?', [$reservation_id]);
        
        // Remettre le véhicule disponible si la réservation était active
        if ($reservation['status_contrat'] === 'active') {
            update('car', ['etat_car' => 'available'], 'car_id = ?', [$reservation['car_id']]);
        }
        
        flash('success', 'Réservation supprimée');
    } else {
        flash('error', 'Réservation non trouvée');
    }
    redirect('?page=reservations');
}

$reservations = fetch_all("
    SELECT r.*, c.first_name, c.last_name, car.marque, car.model, car.matriculation 
    FROM contrat r 
    JOIN client c ON r.client_id = c.client_id 
    JOIN car ON r.car_id = car.car_id 
    ORDER BY r.date_creation DESC
");
$message = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservations - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Réservations</h1>
                    <p class="text-sm text-gray-600">Gestion des réservations</p>
                </div>
                <a href="?page=reservations&action=new" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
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
                        <div class="text-3xl font-bold text-blue-700 mb-1"><?= count($reservations) ?></div>
                        <div class="text-sm text-blue-600 font-medium">Total</div>
                        <div class="text-xs text-blue-500 mt-1">Réservations</div>
                    </div>
                    <div class="w-12 h-12 bg-blue-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-calendar-check text-blue-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-green-700 mb-1"><?= count(array_filter($reservations, fn($r) => $r['status_contrat'] === 'completed')) ?></div>
                        <div class="text-sm text-green-600 font-medium">Terminées</div>
                        <div class="text-xs text-green-500 mt-1">Archivées</div>
                    </div>
                    <div class="w-12 h-12 bg-green-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-yellow-700 mb-1"><?= count(array_filter($reservations, fn($r) => $r['status_contrat'] === 'active')) ?></div>
                        <div class="text-sm text-yellow-600 font-medium">Actives</div>
                        <div class="text-xs text-yellow-500 mt-1">En cours</div>
                    </div>
                    <div class="w-12 h-12 bg-yellow-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-play-circle text-yellow-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-orange-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-orange-700 mb-1"><?= count(array_filter($reservations, fn($r) => $r['status_contrat'] === 'pending')) ?></div>
                        <div class="text-sm text-orange-600 font-medium">En attente</div>
                        <div class="text-xs text-orange-500 mt-1">À confirmer</div>
                    </div>
                    <div class="w-12 h-12 bg-orange-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-clock text-orange-700"></i>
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
                        <option value="pending">En attente</option>
                        <option value="active">Active</option>
                        <option value="completed">Terminée</option>
                        <option value="cancelled">Annulée</option>
                    </select>
                    <button onclick="location.reload()" class="bg-gradient-to-r from-gray-100 to-gray-200 hover:from-gray-200 hover:to-gray-300 text-gray-700 px-4 py-3 rounded-lg text-sm font-medium transition-all duration-300 transform hover:scale-105 flex items-center justify-center">
                        <i class="fas fa-redo mr-2"></i>Réinitialiser
                    </button>
                </div>
            </div>

            <!-- Tableau -->
            <div class="p-6">
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-lg">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                                <tr class="text-left">
                                    <th class="p-4 font-semibold text-gray-700">ID</th>
                                    <th class="p-4 font-semibold text-gray-700">Client</th>
                                    <th class="p-4 font-semibold text-gray-700 hidden md:table-cell">Véhicule</th>
                                    <th class="p-4 font-semibold text-gray-700">Dates</th>
                                    <th class="p-4 font-semibold text-gray-700">Prix</th>
                                    <th class="p-4 font-semibold text-gray-700">Statut</th>
                                    <th class="p-4 font-semibold text-gray-700 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($reservations): foreach ($reservations as $resa): ?>
                                <tr class="border-b border-gray-100 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 transition-all duration-200" data-search="<?= strtolower($resa['first_name'].' '.$resa['last_name'].' '.$resa['marque'].' '.$resa['model']) ?>" data-status="<?= $resa['status_contrat'] ?>">
                                    <td class="p-4">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-blue-600 font-bold text-xs">#<?= $resa['contrat_id'] ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-user text-green-600 text-sm"></i>
                                            </div>
                                            <div>
                                                <div class="font-semibold text-gray-900"><?= $resa['first_name'] ?> <?= $resa['last_name'] ?></div>
                                                <div class="text-xs text-gray-500 md:hidden"><?= $resa['marque'] ?> <?= $resa['model'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4 hidden md:table-cell">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-car text-purple-600 text-sm"></i>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-800"><?= $resa['marque'] ?> <?= $resa['model'] ?></div>
                                                <div class="text-xs text-gray-500"><?= $resa['matriculation'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center space-x-2">
                                            <i class="fas fa-calendar text-gray-400"></i>
                                            <div>
                                                <div class="text-xs font-medium"><?= format_date($resa['date_debut']) ?></div>
                                                <div class="text-xs text-gray-500">→ <?= format_date($resa['date_fin']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center">
                                            <i class="fas fa-tag mr-2 text-blue-500"></i>
                                            <span class="font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded"><?= number_format($resa['prix_total'], 0, ',', ' ') ?> DH</span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <?php
                                        $status_colors = [
                                            'pending' => 'bg-orange-100 text-orange-800 border-orange-200',
                                            'active' => 'bg-green-100 text-green-800 border-green-200',
                                            'completed' => 'bg-blue-100 text-blue-800 border-blue-200',
                                            'cancelled' => 'bg-red-100 text-red-800 border-red-200'
                                        ];
                                        $status_labels = [
                                            'pending' => 'En attente',
                                            'active' => 'Active',
                                            'completed' => 'Terminée',
                                            'cancelled' => 'Annulée'
                                        ];
                                        ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border <?= $status_colors[$resa['status_contrat']] ?>">
                                    <?= $status_labels[$resa['status_contrat']] ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex gap-2 justify-center">
                                    <a href="?page=reservations&action=edit&id=<?= $resa['contrat_id'] ?>" class="w-8 h-8 bg-green-100 text-green-600 rounded-full flex items-center justify-center hover:bg-green-200 transition-colors duration-200">
                                        <i class="fas fa-edit text-sm"></i>
                                    </a>
                                    <a href="?page=reservations&action=delete&id=<?= $resa['contrat_id'] ?>" onclick="return confirm('Supprimer cette réservation ?')" class="w-8 h-8 bg-red-100 text-red-600 rounded-full flex items-center justify-center hover:bg-red-200 transition-colors duration-200">
                                        <i class="fas fa-trash text-sm"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="7" class="p-12 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                        <i class="fas fa-calendar-check text-gray-400 text-3xl"></i>
                                    </div>
                                    <p class="text-gray-500 font-medium text-lg">Aucune réservation trouvée</p>
                                    <p class="text-gray-400 text-sm mt-2">Commencez par créer une réservation</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                    </div>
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
        
        document.querySelectorAll('tbody tr').forEach(row => {
            const matchesSearch = !search || row.dataset.search.includes(search);
            const matchesStatus = !status || row.dataset.status === status;
            row.style.display = matchesSearch && matchesStatus ? '' : 'none';
        });
    }
    </script>
</body>
</html>
