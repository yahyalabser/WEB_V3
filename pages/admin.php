<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged()) {
    flash('error', 'Veuillez vous connecter pour accéder à cette page');
    redirect('?page=login');
}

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
        
        $result = query("
            UPDATE contrat SET status_contrat = 'completed' 
            WHERE status_contrat IN ('active', 'pending') 
            AND date_fin < ?
        ", [$reference_date]);
        
        $updated_count = db()->affected_rows;
        
        // Libérer véhicules
        $cars = fetch_all("
            SELECT DISTINCT c.car_id FROM car c
            JOIN contrat ct ON c.car_id = ct.car_id
            WHERE ct.status_contrat = 'completed' 
            AND ct.date_fin < ?
            AND c.etat_car = 'unavailable'
            AND NOT EXISTS (
                SELECT 1 FROM contrat ct2 
                WHERE ct2.car_id = c.car_id 
                AND ct2.status_contrat IN ('active', 'pending')
                AND ct2.date_fin >= ?
            )
        ", [$reference_date, $reference_date]);
        
        foreach ($cars as $car) {
            update('car', ['etat_car' => 'available'], 'car_id = ?', [$car['car_id']]);
        }
        
        $count = count($cars);
        flash('success', "Contrats expirés traités - {$updated_count} contrat(s) mis à jour, {$count} véhicule(s) libéré(s)");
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
            <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-blue-500 hover:border-blue-600 transform hover:-translate-y-1">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-gray-800 mb-1"><?= $stats['vehicles'] ?></div>
                        <div class="text-sm text-gray-600 font-medium">Véhicules</div>
                        <div class="text-xs text-gray-500 mt-1">Total parc</div>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-car text-blue-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-green-500 hover:border-green-600 transform hover:-translate-y-1">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-gray-800 mb-1"><?= $stats['reservations'] ?></div>
                        <div class="text-sm text-gray-600 font-medium">Réservations</div>
                        <div class="text-xs text-gray-500 mt-1">En cours</div>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-calendar-check text-green-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-purple-500 hover:border-purple-600 transform hover:-translate-y-1">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-gray-800 mb-1"><?= $stats['locations'] ?></div>
                        <div class="text-sm text-gray-600 font-medium">Agences</div>
                        <div class="text-xs text-gray-500 mt-1">Sur le territoire</div>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-map-marker-alt text-purple-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-orange-500 hover:border-orange-600 transform hover:-translate-y-1">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-3xl font-bold text-gray-800 mb-1"><?= $stats['clients'] ?></div>
                        <div class="text-sm text-gray-600 font-medium">Clients</div>
                        <div class="text-xs text-gray-500 mt-1">Inscrits</div>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-users text-orange-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="mx-6 mb-6">
            <div class="bg-gradient-to-r from-white to-gray-50 rounded-xl shadow-lg p-6 border border-gray-100">
                <h2 class="text-xl font-bold mb-6 text-gray-800 flex items-center">
                    <i class="fas fa-bolt text-yellow-500 mr-2"></i>
                    Actions rapides
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <a href="?page=vehicles&action=new" class="group bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-6 py-3 rounded-xl text-sm font-medium transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center justify-center">
                        <i class="fas fa-plus mr-2 group-hover:rotate-90 transition-transform duration-300"></i>
                        Nouveau véhicule
                    </a>
                    <a href="?page=clients&action=new" class="group bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white px-6 py-3 rounded-xl text-sm font-medium transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center justify-center">
                        <i class="fas fa-user-plus mr-2 group-hover:rotate-12 transition-transform duration-300"></i>
                        Nouveau client
                    </a>
                    <a href="?page=reservations&action=new" class="group bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white px-6 py-3 rounded-xl text-sm font-medium transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center justify-center">
                        <i class="fas fa-calendar-plus mr-2 group-hover:rotate-12 transition-transform duration-300"></i>
                        Nouvelle réservation
                    </a>
                </div>
            </div>
        </div>

        <!-- Création réservation rapide -->
        <div class="mx-6 mb-6">
            <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl shadow-lg p-6 border border-blue-100">
                <h2 class="text-xl font-bold mb-6 text-gray-800 flex items-center">
                    <i class="fas fa-calendar-plus text-blue-600 mr-2"></i>
                    Réservation rapide
                </h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <select name="client_id" required class="px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                        <option value="">Client...</option>
                        <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['client_id'] ?>"><?= $c['first_name'] ?> <?= $c['last_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="car_id" required class="px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                        <option value="">Véhicule...</option>
                        <?php foreach ($cars as $c): ?>
                        <option value="<?= $c['car_id'] ?>"><?= $c['marque'] ?> <?= $c['model'] ?> (<?= $c['matriculation'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="date_debut" required class="px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                    <input type="date" name="date_fin" required class="px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                    <button type="submit" name="create_reservation" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-6 py-3 rounded-lg text-sm font-medium transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center justify-center">
                        <i class="fas fa-plus mr-2"></i>Créer
                    </button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mx-6 mb-6">
            <!-- Contrats expirant -->
            <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-orange-500">
                <h2 class="text-xl font-bold mb-6 text-gray-800 flex items-center">
                    <i class="fas fa-exclamation-triangle text-orange-500 mr-2"></i>
                    Contrats expirant bientôt
                </h2>
                <?php if ($expiring): ?>
                <div class="space-y-3">
                    <?php foreach ($expiring as $c): ?>
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-orange-50 to-yellow-50 rounded-lg border border-orange-200 hover:shadow-md transition-all duration-200">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-orange-600 text-sm"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800"><?= $c['first_name'] ?> <?= $c['last_name'] ?></div>
                                <div class="text-sm text-gray-600"><?= $c['marque'] ?> <?= $c['model'] ?></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-orange-600 bg-orange-100 px-2 py-1 rounded"><?= $c['days_left'] ?> jours</div>
                            <div class="text-xs text-gray-500 mt-1"><?= format_date($c['date_fin']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">Aucun contrat expirant bientôt</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Réservations récentes -->
            <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 p-6 border-l-4 border-blue-500">
                <h2 class="text-xl font-bold mb-6 text-gray-800 flex items-center">
                    <i class="fas fa-history text-blue-500 mr-2"></i>
                    Réservations récentes
                </h2>
                <?php if ($recent): ?>
                <div class="space-y-3">
                    <?php foreach ($recent as $c): ?>
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border border-blue-200 hover:shadow-md transition-all duration-200">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-calendar text-blue-600 text-sm"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800"><?= $c['first_name'] ?> <?= $c['last_name'] ?></div>
                                <div class="text-sm text-gray-600"><?= $c['marque'] ?> <?= $c['model'] ?></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-blue-600 bg-blue-100 px-2 py-1 rounded">#<?= $c['contrat_id'] ?></div>
                            <div class="text-xs text-gray-500 mt-1"><?= format_date($c['date_creation']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-calendar-times text-gray-400 text-2xl"></i>
                    </div>
                    <p class="text-gray-500 font-medium">Aucune réservation récente</p>
                </div>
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
