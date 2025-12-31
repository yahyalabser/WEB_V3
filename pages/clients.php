<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Supprimer client
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $client_id = (int)$_GET['id'];
    $has_reservations = fetch("SELECT COUNT(*) as cnt FROM contrat WHERE client_id = ?", [$client_id]);
    
    if ($has_reservations['cnt'] == 0) {
        delete('client', 'client_id = ?', [$client_id]);
        flash('success', 'Client supprimé');
    } else {
        flash('error', 'Impossible: réservations existantes');
    }
    redirect('?page=clients');
}

$clients = fetch_all("SELECT * FROM client ORDER BY date_inscription DESC");
$message = get_flash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Clients</h1>
                    <p class="text-sm text-gray-600">Gestion des clients</p>
                </div>
                <a href="?page=clients&action=new" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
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
                        <div class="text-3xl font-bold text-blue-700 mb-1"><?= count($clients) ?></div>
                        <div class="text-sm text-blue-600 font-medium">Total clients</div>
                        <div class="text-xs text-blue-500 mt-1">Inscrits</div>
                    </div>
                    <div class="w-12 h-12 bg-blue-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-users text-blue-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-green-700 mb-1"><?= count(array_filter($clients, fn($c) => $c['date_inscription'] > date('Y-m-d', strtotime('-30 days')))) ?></div>
                        <div class="text-sm text-green-600 font-medium">Nouveaux</div>
                        <div class="text-xs text-green-500 mt-1">30 derniers jours</div>
                    </div>
                    <div class="w-12 h-12 bg-green-200 rounded-full flex items-center justify-center">
                        <i class="fas fa-user-plus text-green-700"></i>
                    </div>
                </div>
            </div>
            <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-purple-700 mb-1"><?= count(array_unique(array_column($clients, 'ville'))) ?></div>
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
                        <input type="search" id="search" placeholder="Rechercher un client..." class="w-full pl-10 pr-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                    </div>
                    <select id="city" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                        <option value="">Toutes les villes</option>
                        <?php 
                        $cities = array_unique(array_column($clients, 'ville'));
                        sort($cities);
                        foreach ($cities as $city): ?>
                        <option value="<?= strtolower($city) ?>"><?= $city ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Tableau -->
            <div class="p-6">
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-lg">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-200">
                                <tr class="text-left">
                                    <th class="p-4 font-semibold text-gray-700">Client</th>
                                    <th class="p-4 font-semibold text-gray-700 hidden md:table-cell">Email</th>
                                    <th class="p-4 font-semibold text-gray-700 hidden md:table-cell">Téléphone</th>
                                    <th class="p-4 font-semibold text-gray-700">Ville</th>
                                    <th class="p-4 font-semibold text-gray-700 hidden md:table-cell">Date</th>
                                    <th class="p-4 font-semibold text-gray-700 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($clients): foreach ($clients as $client): ?>
                                <tr class="border-b border-gray-100 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 transition-all duration-200" data-search="<?= strtolower($client['first_name'].' '.$client['last_name'].' '.$client['email']) ?>" data-city="<?= strtolower($client['ville']) ?>">
                                    <td class="p-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-user text-blue-600 text-sm"></i>
                                            </div>
                                            <div>
                                                <div class="font-semibold text-gray-900"><?= $client['first_name'] ?> <?= $client['last_name'] ?></div>
                                                <div class="text-xs text-gray-500 md:hidden"><?= $client['email'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-4 hidden md:table-cell">
                                        <div class="flex items-center">
                                            <i class="fas fa-envelope mr-2 text-gray-400"></i>
                                            <span class="text-gray-600"><?= $client['email'] ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4 hidden md:table-cell">
                                        <div class="flex items-center">
                                            <i class="fas fa-phone mr-2 text-gray-400"></i>
                                            <span class="text-gray-600"><?= $client['telephone_client'] ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center">
                                            <i class="fas fa-map-marker-alt mr-2 text-red-500"></i>
                                            <span class="font-medium text-gray-700"><?= $client['ville'] ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4 hidden md:table-cell">
                                        <div class="flex items-center">
                                            <i class="fas fa-calendar mr-2 text-gray-400"></i>
                                            <span class="text-gray-600"><?= format_date($client['date_inscription']) ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex gap-2 justify-center">
                                            <a href="?page=clients&action=edit&id=<?= $client['client_id'] ?>" class="w-8 h-8 bg-green-100 text-green-600 rounded-full flex items-center justify-center hover:bg-green-200 transition-colors duration-200">
                                                <i class="fas fa-edit text-sm"></i>
                                            </a>
                                            <a href="?page=clients&action=delete&id=<?= $client['client_id'] ?>" onclick="return confirm('Supprimer ce client ?')" class="w-8 h-8 bg-red-100 text-red-600 rounded-full flex items-center justify-center hover:bg-red-200 transition-colors duration-200">
                                                <i class="fas fa-trash text-sm"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="6" class="p-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                                <i class="fas fa-users text-gray-400 text-3xl"></i>
                                            </div>
                                            <p class="text-gray-500 font-medium text-lg">Aucun client trouvé</p>
                                            <p class="text-gray-400 text-sm mt-2">Commencez par ajouter un client</p>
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
    document.getElementById('city')?.addEventListener('change', filter);

    function filter() {
        const search = document.getElementById('search').value.toLowerCase();
        const city = document.getElementById('city').value;
        
        document.querySelectorAll('tbody tr').forEach(row => {
            const matchesSearch = !search || row.dataset.search.includes(search);
            const matchesCity = !city || row.dataset.city === city;
            row.style.display = matchesSearch && matchesCity ? '' : 'none';
        });
    }
    </script>
</body>
</html>
