<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Traiter formulaire
if ($_POST && isset($_POST['create_reservation'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=admin');
    }
    
    $client_id = (int)$_POST['client_id'];
    $car_id = (int)$_POST['car_id'];
    $start = clean($_POST['date_debut']);
    $end = clean($_POST['date_fin']);
    
    if (!$client_id || !$car_id || !$start || !$end) {
        flash('error', 'Champs requis manquants');
    } elseif (!strtotime($start) || !strtotime($end) || $start >= $end) {
        flash('error', 'Dates invalides');
    } else {
        if (!car_available($car_id, $start, $end)) {
            flash('error', 'Véhicule non disponible');
        } else {
            $price = calc_price($car_id, $start, $end);
            insert('contrat', [
                'client_id' => $client_id,
                'car_id' => $car_id,
                'date_debut' => $start,
                'date_fin' => $end,
                'status_contrat' => 'pending',
                'date_creation' => date('Y-m-d H:i:s'),
                'prix_total' => $price
            ]);
            
            if ($start <= date('Y-m-d')) {
                update('car', ['etat_car' => 'unavailable'], 'car_id = ?', [$car_id]);
            }
            
            flash('success', "Réservation créée - Prix: {$price}DH");
        }
    }
    redirect('?page=admin');
}

// Traiter contrats expirés
if (isset($_GET['action']) && $_GET['action'] === 'process_expired') {
    // Date de référence pour les tests (décembre 2025)
    $reference_date = $_GET['test_date'] ?? '2025-12-31';
    
    $expired = fetch_all("
        UPDATE contrat SET status_contrat = 'completed' 
        WHERE status_contrat IN ('active', 'pending') 
        AND date_fin < '{$reference_date}'
    ");
    
    // Libérer véhicules
    $cars = fetch_all("
        SELECT DISTINCT c.car_id FROM car c
        JOIN contrat ct ON c.car_id = ct.car_id
        WHERE ct.status_contrat = 'completed' 
        AND ct.date_fin < '{$reference_date}'
        AND c.etat_car = 'unavailable'
        AND NOT EXISTS (
            SELECT 1 FROM contrat ct2 
            WHERE ct2.car_id = c.car_id 
            AND ct2.status_contrat IN ('active', 'pending')
            AND ct2.date_fin >= '{$reference_date}'
        )
    ");
    
    foreach ($cars as $car) {
        update('car', ['etat_car' => 'available'], 'car_id = ?', [$car['car_id']]);
    }
    
    $count = count($cars);
    flash('success', "Contrats expirés traités - {$count} véhicule(s) libéré(s)");
    redirect('?page=admin');
}

// Données
$stats = fetch("
    SELECT 
        (SELECT COUNT(*) FROM car WHERE etat_car = 'available') as vehicles,
        (SELECT COUNT(*) FROM contrat WHERE status_contrat = 'active') as reservations,
        (SELECT COUNT(*) FROM location) as locations,
        (SELECT COUNT(*) FROM client) as clients
");

$expiring = fetch_all("
    SELECT c.*, cl.first_name, cl.last_name, cr.marque, cr.model,
           DATEDIFF(c.date_fin, CURDATE()) as days_left
    FROM contrat c
    LEFT JOIN client cl ON c.client_id = cl.client_id
    LEFT JOIN car cr ON c.car_id = cr.car_id
    WHERE c.status_contrat IN ('active', 'pending')
    AND c.date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY c.date_fin ASC
    LIMIT 5
");

$recent = fetch_all("
    SELECT c.*, cl.first_name, cl.last_name, cr.marque, cr.model
    FROM contrat c
    LEFT JOIN client cl ON c.client_id = cl.client_id
    LEFT JOIN car cr ON c.car_id = cr.car_id
    ORDER BY c.date_creation DESC
    LIMIT 5
");

$clients = fetch_all("SELECT client_id, first_name, last_name FROM client ORDER BY last_name, first_name");
$cars = fetch_all("SELECT car_id, matriculation, marque, model, prix_jour FROM car WHERE etat_car = 'available' ORDER BY marque, model");

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Dashboard</h1>
                    <p class="text-sm text-gray-600"><?= SITE_NAME ?></p>
                </div>
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <input type="search" placeholder="Rechercher..." class="pl-10 pr-4 py-2 border rounded-lg text-sm w-64">
                </div>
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
            <div class="bg-white rounded-lg shadow p-5 border-t-4 border-blue-500">
                <div class="text-2xl font-bold"><?= $stats['vehicles'] ?></div>
                <div class="text-sm text-gray-600">Véhicules</div>
            </div>
            <div class="bg-white rounded-lg shadow p-5 border-t-4 border-green-500">
                <div class="text-2xl font-bold"><?= $stats['reservations'] ?></div>
                <div class="text-sm text-gray-600">Réservations</div>
            </div>
            <div class="bg-white rounded-lg shadow p-5 border-t-4 border-purple-500">
                <div class="text-2xl font-bold"><?= $stats['locations'] ?></div>
                <div class="text-sm text-gray-600">Agences</div>
            </div>
            <div class="bg-white rounded-lg shadow p-5 border-t-4 border-orange-500">
                <div class="text-2xl font-bold"><?= $stats['clients'] ?></div>
                <div class="text-sm text-gray-600">Clients</div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow p-6">
                <h2 class="text-lg font-bold mb-4">Actions rapides</h2>
                <div class="flex gap-4">
                    <a href="?page=vehicles&action=new" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus mr-2"></i>Nouveau véhicule
                    </a>
                    <a href="?page=clients&action=new" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-user-plus mr-2"></i>Nouveau client
                    </a>
                    <a href="?page=reservations&action=new" class="bg-purple-600 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-calendar-plus mr-2"></i>Nouvelle réservation
                    </a>
                    <div class="flex gap-2">
                        <input type="date" id="testDate" value="2025-12-31" class="px-3 py-2 border rounded text-sm">
                        <a href="#" onclick="processExpired()" class="bg-orange-600 text-white px-4 py-2 rounded-lg text-sm">
                            <i class="fas fa-clock mr-2"></i>Traiter expirés
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Création réservation rapide -->
        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow p-6">
                <h2 class="text-lg font-bold mb-4">Nouvelle réservation</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <select name="client_id" required class="px-3 py-2 border rounded text-sm">
                        <option value="">Client...</option>
                        <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['client_id'] ?>"><?= $c['first_name'] ?> <?= $c['last_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="car_id" required class="px-3 py-2 border rounded text-sm">
                        <option value="">Véhicule...</option>
                        <?php foreach ($cars as $c): ?>
                        <option value="<?= $c['car_id'] ?>"><?= $c['marque'] ?> <?= $c['model'] ?> (<?= $c['matriculation'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="date_debut" required class="px-3 py-2 border rounded text-sm">
                    <input type="date" name="date_fin" required class="px-3 py-2 border rounded text-sm">
                    <button type="submit" name="create_reservation" class="bg-blue-600 text-white px-4 py-2 rounded text-sm">
                        <i class="fas fa-plus mr-2"></i>Créer
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mx-6 mb-6">
            <!-- Contrats expirant -->
            <div class="bg-white rounded-xl shadow p-6">
                <h2 class="text-lg font-bold mb-4">Contrats expirant bientôt</h2>
                <?php if ($expiring): ?>
                <div class="space-y-3">
                    <?php foreach ($expiring as $c): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                        <div>
                            <div class="font-medium"><?= $c['first_name'] ?> <?= $c['last_name'] ?></div>
                            <div class="text-sm text-gray-600"><?= $c['marque'] ?> <?= $c['model'] ?></div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-orange-600"><?= $c['days_left'] ?> jours</div>
                            <div class="text-xs text-gray-500"><?= format_date($c['date_fin']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500">Aucun contrat expirant bientôt</p>
                <?php endif; ?>
            </div>

            <!-- Réservations récentes -->
            <div class="bg-white rounded-xl shadow p-6">
                <h2 class="text-lg font-bold mb-4">Réservations récentes</h2>
                <?php if ($recent): ?>
                <div class="space-y-3">
                    <?php foreach ($recent as $c): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                        <div>
                            <div class="font-medium"><?= $c['first_name'] ?> <?= $c['last_name'] ?></div>
                            <div class="text-sm text-gray-600"><?= $c['marque'] ?> <?= $c['model'] ?></div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold">#<?= $c['contrat_id'] ?></div>
                            <div class="text-xs text-gray-500"><?= format_date($c['date_creation']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500">Aucune réservation récente</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
    });

    function processExpired() {
        const date = document.getElementById('testDate').value;
        window.location.href = `?page=admin&action=process_expired&test_date=${date}`;
    }
    </script>
</body>
</html>
