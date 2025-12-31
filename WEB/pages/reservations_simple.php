<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Actions rapides
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'update_status' && isset($_GET['status'])) {
        $status = $_GET['status'];
        if (in_array($status, ['active', 'pending', 'completed', 'cancelled'])) {
            update('contrat', ['status_contrat' => $status], 'contrat_id = ?', [$id]);
            flash('success', 'Statut mis à jour');
        }
    }
    
    redirect('?page=reservations');
}

// Filtres
$filters = [];
$params = [];

if (!empty($_GET['status'])) {
    $filters[] = "c.status_contrat = ?";
    $params[] = $_GET['status'];
}
if (!empty($_GET['date_start'])) {
    $filters[] = "c.date_debut >= ?";
    $params[] = $_GET['date_start'];
}
if (!empty($_GET['date_end'])) {
    $filters[] = "c.date_fin <= ?";
    $params[] = $_GET['date_end'];
}
if (!empty($_GET['search'])) {
    $search = trim($_GET['search']);
    if (strlen($search) >= 2) {
        $filters[] = "(cl.first_name LIKE ? OR cl.last_name LIKE ? OR cl.email LIKE ? OR cr.marque LIKE ? OR cr.model LIKE ?)";
        $search_term = "%$search%";
        $params = array_merge($params, array_fill(0, 5, $search_term));
    }
}

$where = $filters ? "WHERE " . implode(' AND ', $filters) : "";

// Pagination
$page = max(1, (int)($_GET['p'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Compter total
$total = fetch("SELECT COUNT(*) as cnt FROM contrat c LEFT JOIN client cl ON c.client_id = cl.client_id LEFT JOIN car cr ON c.car_id = cr.car_id $where", $params)['cnt'];
$total_pages = ceil($total / $per_page);

// Réservations
$sql = "
    SELECT c.*, cl.first_name, cl.last_name, cl.email, 
           cr.marque, cr.model, cr.prix_jour,
           DATEDIFF(c.date_fin, c.date_debut) + 1 as jours,
           COALESCE(c.prix_total, cr.prix_jour * (DATEDIFF(c.date_fin, c.date_debut) + 1)) as total
    FROM contrat c
    LEFT JOIN client cl ON c.client_id = cl.client_id
    LEFT JOIN car cr ON c.car_id = cr.car_id
    $where
    ORDER BY c.date_creation DESC
    LIMIT $per_page OFFSET $offset
";
$reservations = fetch_all($sql, $params);

// Stats
$stats = fetch("
    SELECT 
        COUNT(*) as total,
        SUM(status_contrat = 'active') as active,
        SUM(status_contrat = 'pending') as pending,
        SUM(status_contrat = 'completed') as completed,
        SUM(status_contrat = 'cancelled') as cancelled
    FROM contrat
");

// CA
$ca = fetch("
    SELECT SUM(COALESCE(c.prix_total, cr.prix_jour * (DATEDIFF(c.date_fin, c.date_debut) + 1))) as ca
    FROM contrat c
    LEFT JOIN car cr ON c.car_id = cr.car_id
    WHERE c.status_contrat = 'completed'
")['ca'] ?? 0;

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
                    <p class="text-sm text-gray-600">Gestion des locations</p>
                </div>
                <a href="?page=reservations&action=new" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
                    <i class="fas fa-plus mr-2"></i>Nouvelle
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
        <div class="grid grid-cols-2 lg:grid-cols-6 gap-4 p-6">
            <div class="bg-white rounded shadow p-4">
                <div class="text-2xl font-bold"><?= $stats['total'] ?></div>
                <div class="text-sm text-gray-600">Total</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-2xl font-bold text-green-600"><?= $stats['active'] ?></div>
                <div class="text-sm text-gray-600">Actives</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-2xl font-bold text-yellow-600"><?= $stats['pending'] ?></div>
                <div class="text-sm text-gray-600">Attente</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-2xl font-bold text-blue-600"><?= $stats['completed'] ?></div>
                <div class="text-sm text-gray-600">Terminées</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-2xl font-bold text-red-600"><?= $stats['cancelled'] ?></div>
                <div class="text-sm text-gray-600">Annulées</div>
            </div>
            <div class="bg-white rounded shadow p-4">
                <div class="text-2xl font-bold text-purple-600"><?= number_format($ca, 0, ',', ' ') ?> DH</div>
                <div class="text-sm text-gray-600">CA</div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mx-6 mb-6 bg-white rounded-xl shadow">
            <form method="GET" class="p-4 border-b">
                <input type="hidden" name="page" value="reservations">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                    <select name="status" class="w-full px-3 py-2 border rounded text-sm">
                        <option value="">Tous statuts</option>
                        <option value="active" <?= ($_GET['status'] ?? '') == 'active' ? 'selected' : '' ?>>Actives</option>
                        <option value="pending" <?= ($_GET['status'] ?? '') == 'pending' ? 'selected' : '' ?>>Attente</option>
                        <option value="completed" <?= ($_GET['status'] ?? '') == 'completed' ? 'selected' : '' ?>>Terminées</option>
                        <option value="cancelled" <?= ($_GET['status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>Annulées</option>
                    </select>
                    <input type="date" name="date_start" value="<?= $_GET['date_start'] ?? '' ?>" class="w-full px-3 py-2 border rounded text-sm">
                    <input type="date" name="date_end" value="<?= $_GET['date_end'] ?? '' ?>" class="w-full px-3 py-2 border rounded text-sm">
                    <input type="text" name="search" value="<?= $_GET['search'] ?? '' ?>" placeholder="Recherche..." class="w-full px-3 py-2 border rounded text-sm">
                </div>
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600">
                        <?= $total ?> réservation(s) - Page <?= $page ?>/<?= $total_pages ?>
                    </div>
                    <div class="flex gap-2">
                        <a href="?page=reservations" class="text-gray-600 hover:text-gray-800 text-sm">
                            <i class="fas fa-redo"></i> Réinit
                        </a>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
                            <i class="fas fa-search mr-2"></i>Filtrer
                        </button>
                    </div>
                </div>
            </form>

            <!-- Tableau -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr class="text-left">
                            <th class="p-4 font-medium">ID</th>
                            <th class="p-4 font-medium">Client</th>
                            <th class="p-4 font-medium hidden md:table-cell">Dates</th>
                            <th class="p-4 font-medium">Montant</th>
                            <th class="p-4 font-medium">Statut</th>
                            <th class="p-4 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($reservations): foreach ($reservations as $r): ?>
                        <tr class="border-t hover:bg-gray-50">
                            <td class="p-4 font-bold">#<?= $r['contrat_id'] ?></td>
                            <td class="p-4">
                                <div class="font-medium"><?= $r['first_name'] ?> <?= $r['last_name'] ?></div>
                                <div class="text-gray-500 truncate max-w-[120px]"><?= $r['email'] ?></div>
                            </td>
                            <td class="p-4 hidden md:table-cell">
                                <div><?= format_date($r['date_debut']) ?></div>
                                <div class="text-xs text-gray-500"><?= $r['jours'] ?> jours</div>
                            </td>
                            <td class="p-4">
                                <div class="font-bold text-right"><?= number_format($r['total'], 0, ',', ' ') ?> DH</div>
                                <div class="text-xs text-gray-500 text-right"><?= number_format($r['prix_jour'], 0, ',', ' ') ?> DH/j</div>
                            </td>
                            <td class="p-4">
                                <?php
                                $status_colors = [
                                    'active' => 'bg-green-100 text-green-800',
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'completed' => 'bg-gray-100 text-gray-800',
                                    'cancelled' => 'bg-red-100 text-red-800'
                                ];
                                $status_labels = [
                                    'active' => 'Active',
                                    'pending' => 'Attente',
                                    'completed' => 'Terminée',
                                    'cancelled' => 'Annulée'
                                ];
                                ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?= $status_colors[$r['status_contrat']] ?>">
                                    <?= $status_labels[$r['status_contrat']] ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex gap-2">
                                    <a href="?page=reservations&action=view&id=<?= $r['contrat_id'] ?>" class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="?page=reservations&action=edit&id=<?= $r['contrat_id'] ?>" class="text-green-600 hover:text-green-800">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-calendar-times text-3xl mb-2"></i>
                                    <p>Aucune réservation</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="p-4 border-t flex justify-center gap-2">
                <?php if ($page > 1): ?>
                <a href="?page=reservations&p=<?= $page - 1 ?>" class="px-3 py-1 border rounded text-sm">«</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="?page=reservations&p=<?= $i ?>" class="px-3 py-1 border rounded text-sm <?= $i == $page ? 'bg-blue-600 text-white' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?page=reservations&p=<?= $page + 1 ?>" class="px-3 py-1 border rounded text-sm">»</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Menu mobile
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
    });

    // Validation dates
    document.querySelector('input[name="date_start"]')?.addEventListener('change', function() {
        document.querySelector('input[name="date_end"]').min = this.value;
    });
    </script>
</body>
</html>
