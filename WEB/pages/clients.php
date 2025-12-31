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
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-6">
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-blue-500">
                <div class="text-2xl font-bold"><?= count($clients) ?></div>
                <div class="text-sm text-gray-600">Total clients</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-green-500">
                <div class="text-2xl font-bold"><?= count(array_filter($clients, fn($c) => $c['date_inscription'] > date('Y-m-d', strtotime('-30 days')))) ?></div>
                <div class="text-sm text-gray-600">Nouveaux (30j)</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-purple-500">
                <div class="text-2xl font-bold"><?= count(array_unique(array_column($clients, 'ville'))) ?></div>
                <div class="text-sm text-gray-600">Villes</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mx-6 mb-6 bg-white rounded-xl shadow">
            <div class="p-4 border-b">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="search" id="search" placeholder="Rechercher un client..." class="w-full px-3 py-2 border rounded text-sm">
                    <select id="city" class="w-full px-3 py-2 border rounded text-sm">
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
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr class="text-left">
                            <th class="p-3 font-medium">Client</th>
                            <th class="p-3 font-medium hidden md:table-cell">Email</th>
                            <th class="p-3 font-medium hidden md:table-cell">Téléphone</th>
                            <th class="p-3 font-medium">Ville</th>
                            <th class="p-3 font-medium hidden md:table-cell">Date</th>
                            <th class="p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($clients): foreach ($clients as $client): ?>
                        <tr class="border-t hover:bg-gray-50" data-search="<?= strtolower($client['first_name'].' '.$client['last_name'].' '.$client['email']) ?>" data-city="<?= strtolower($client['ville']) ?>">
                            <td class="p-3">
                                <div class="font-semibold"><?= $client['first_name'] ?> <?= $client['last_name'] ?></div>
                                <div class="text-xs text-gray-500 md:hidden"><?= $client['email'] ?></div>
                            </td>
                            <td class="p-3 hidden md:table-cell"><?= $client['email'] ?></td>
                            <td class="p-3 hidden md:table-cell"><?= $client['telephone_client'] ?></td>
                            <td class="p-3"><?= $client['ville'] ?></td>
                            <td class="p-3 hidden md:table-cell"><?= format_date($client['date_inscription']) ?></td>
                            <td class="p-3">
                                <div class="flex gap-2">
                                    <a href="?page=clients&action=edit&id=<?= $client['client_id'] ?>" class="text-green-600 hover:text-green-800">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?page=clients&action=delete&id=<?= $client['client_id'] ?>" onclick="return confirm('Supprimer ce client ?')" class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-users text-3xl mb-2"></i>
                                    <p>Aucun client</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
