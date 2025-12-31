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
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 p-6">
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-blue-500">
                <div class="text-2xl font-bold"><?= count($reservations) ?></div>
                <div class="text-sm text-gray-600">Total</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-green-500">
                <div class="text-2xl font-bold"><?= count(array_filter($reservations, fn($r) => $r['status_contrat'] === 'completed')) ?></div>
                <div class="text-sm text-gray-600">Terminées</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-yellow-500">
                <div class="text-2xl font-bold"><?= count(array_filter($reservations, fn($r) => $r['status_contrat'] === 'active')) ?></div>
                <div class="text-sm text-gray-600">Actives</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 border-t-4 border-orange-500">
                <div class="text-2xl font-bold"><?= count(array_filter($reservations, fn($r) => $r['status_contrat'] === 'pending')) ?></div>
                <div class="text-sm text-gray-600">En attente</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mx-6 mb-6 bg-white rounded-xl shadow">
            <div class="p-4 border-b">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="search" id="search" placeholder="Rechercher..." class="w-full px-3 py-2 border rounded text-sm">
                    <select id="status" class="w-full px-3 py-2 border rounded text-sm">
                        <option value="">Tous statuts</option>
                        <option value="pending">En attente</option>
                        <option value="active">Active</option>
                        <option value="completed">Terminée</option>
                        <option value="cancelled">Annulée</option>
                    </select>
                    <button onclick="location.reload()" class="bg-gray-100 text-gray-700 px-3 py-2 rounded text-sm">
                        <i class="fas fa-redo mr-2"></i>Réinitialiser
                    </button>
                </div>
            </div>

            <!-- Tableau -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr class="text-left">
                            <th class="p-3 font-medium">ID</th>
                            <th class="p-3 font-medium">Client</th>
                            <th class="p-3 font-medium hidden md:table-cell">Véhicule</th>
                            <th class="p-3 font-medium">Dates</th>
                            <th class="p-3 font-medium">Prix</th>
                            <th class="p-3 font-medium">Statut</th>
                            <th class="p-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($reservations): foreach ($reservations as $resa): ?>
                        <tr class="border-t hover:bg-gray-50" data-search="<?= strtolower($resa['first_name'].' '.$resa['last_name'].' '.$resa['marque'].' '.$resa['model']) ?>" data-status="<?= $resa['status_contrat'] ?>">
                            <td class="p-3 font-semibold">#<?= $resa['contrat_id'] ?></td>
                            <td class="p-3">
                                <div class="font-semibold"><?= $resa['first_name'] ?> <?= $resa['last_name'] ?></div>
                                <div class="text-xs text-gray-500 md:hidden"><?= $resa['marque'] ?> <?= $resa['model'] ?></div>
                            </td>
                            <td class="p-3 hidden md:table-cell">
                                <div><?= $resa['marque'] ?> <?= $resa['model'] ?></div>
                                <div class="text-xs text-gray-500"><?= $resa['matriculation'] ?></div>
                            </td>
                            <td class="p-3">
                                <div class="text-xs"><?= format_date($resa['date_debut']) ?></div>
                                <div class="text-xs text-gray-500">→ <?= format_date($resa['date_fin']) ?></div>
                            </td>
                            <td class="p-3 font-bold"><?= number_format($resa['prix_total'], 0, ',', ' ') ?> DH</td>
                            <td class="p-3">
                                <?php
                                $status_colors = [
                                    'pending' => 'bg-orange-100 text-orange-800',
                                    'active' => 'bg-green-100 text-green-800',
                                    'completed' => 'bg-blue-100 text-blue-800',
                                    'cancelled' => 'bg-red-100 text-red-800'
                                ];
                                $status_labels = [
                                    'pending' => 'En attente',
                                    'active' => 'Active',
                                    'completed' => 'Terminée',
                                    'cancelled' => 'Annulée'
                                ];
                                ?>
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium <?= $status_colors[$resa['status_contrat']] ?>">
                                    <?= $status_labels[$resa['status_contrat']] ?>
                                </span>
                            </td>
                            <td class="p-3">
                                <div class="flex gap-2">
                                    <a href="?page=reservations&action=edit&id=<?= $resa['contrat_id'] ?>" class="text-green-600 hover:text-green-800">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?page=reservations&action=delete&id=<?= $resa['contrat_id'] ?>" onclick="return confirm('Supprimer cette réservation ?')" class="text-red-600 hover:text-red-800">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-calendar-check text-3xl mb-2"></i>
                                    <p>Aucune réservation</p>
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
