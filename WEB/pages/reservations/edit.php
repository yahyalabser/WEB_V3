<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Traitement formulaire
if ($_POST && isset($_POST['edit_reservation'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=reservations&action=edit&id=' . $_GET['id']);
    }
    
    $reservation_id = (int)$_GET['id'];
    $client_id = (int)$_POST['client_id'];
    $car_id = (int)$_POST['car_id'];
    $start = clean($_POST['date_debut']);
    $end = clean($_POST['date_fin']);
    $status = clean($_POST['status_contrat']);
    
    if (!$client_id || !$car_id || !$start || !$end) {
        flash('error', 'Champs requis manquants');
    } elseif (!strtotime($start) || !strtotime($end) || $start >= $end) {
        flash('error', 'Dates invalides');
    } else {
        $price = calc_price($car_id, $start, $end);
        update('contrat', [
            'client_id' => $client_id,
            'car_id' => $car_id,
            'date_debut' => $start,
            'date_fin' => $end,
            'status_contrat' => $status,
            'prix_total' => $price
        ], 'contrat_id = ?', [$reservation_id]);
        
        // Mettre à jour le statut du véhicule si nécessaire
        if ($status == 'active' && $start <= date('Y-m-d')) {
            update('car', ['etat_car' => 'unavailable'], 'car_id = ?', [$car_id]);
        } elseif ($status == 'completed' || $status == 'cancelled') {
            update('car', ['etat_car' => 'available'], 'car_id = ?', [$car_id]);
        }
        
        flash('success', "Réservation mise à jour - Prix: {$price}DH");
        redirect('?page=reservations');
    }
}

// Récupérer la réservation
$reservation_id = (int)$_GET['id'];
$reservation = fetch("
    SELECT r.*, c.first_name, c.last_name, car.marque, car.model, car.matriculation 
    FROM contrat r 
    JOIN client c ON r.client_id = c.client_id 
    JOIN car ON r.car_id = car.car_id 
    WHERE r.contrat_id = ?
", [$reservation_id]);

if (!$reservation) {
    flash('error', 'Réservation non trouvée');
    redirect('?page=reservations');
}

$clients = fetch_all("SELECT client_id, first_name, last_name, email FROM client ORDER BY last_name, first_name");
$vehicles = fetch_all("SELECT car_id, matriculation, marque, model, etat_car FROM car ORDER BY marque, model");
$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Réservation - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Modifier Réservation</h1>
                    <p class="text-sm text-gray-600"><?= $reservation['marque'] ?> <?= $reservation['model'] ?></p>
                </div>
                <a href="?page=reservations" class="bg-gray-600 text-white px-4 py-2 rounded-lg text-sm">
                    <i class="fas fa-arrow-left mr-2"></i>Retour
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

        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow p-6">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-bold mb-4">Client</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Client *</label>
                                    <select name="client_id" required class="w-full px-3 py-2 border rounded-lg text-sm">
                                        <option value="">Sélectionner un client</option>
                                        <?php foreach ($clients as $client): ?>
                                        <option value="<?= $client['client_id'] ?>" <?= $reservation['client_id'] == $client['client_id'] ? 'selected' : '' ?>>
                                            <?= $client['first_name'] ?> <?= $client['last_name'] ?> (<?= $client['email'] ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-bold mb-4">Véhicule</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Véhicule *</label>
                                    <select name="car_id" required class="w-full px-3 py-2 border rounded-lg text-sm">
                                        <option value="">Sélectionner un véhicule</option>
                                        <?php foreach ($vehicles as $vehicle): ?>
                                        <option value="<?= $vehicle['car_id'] ?>" <?= $reservation['car_id'] == $vehicle['car_id'] ? 'selected' : '' ?>>
                                            <?= $vehicle['marque'] ?> <?= $vehicle['model'] ?> (<?= $vehicle['matriculation'] ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                        <div>
                            <h3 class="text-lg font-bold mb-4">Dates</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Date de début *</label>
                                    <input type="date" name="date_debut" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= $reservation['date_debut'] ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Date de fin *</label>
                                    <input type="date" name="date_fin" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= $reservation['date_fin'] ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-bold mb-4">Statut</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut *</label>
                                    <select name="status_contrat" required class="w-full px-3 py-2 border rounded-lg text-sm">
                                        <option value="pending" <?= $reservation['status_contrat'] == 'pending' ? 'selected' : '' ?>>En attente</option>
                                        <option value="active" <?= $reservation['status_contrat'] == 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="completed" <?= $reservation['status_contrat'] == 'completed' ? 'selected' : '' ?>>Terminée</option>
                                        <option value="cancelled" <?= $reservation['status_contrat'] == 'cancelled' ? 'selected' : '' ?>>Annulée</option>
                                    </select>
                                </div>
                                
                                <div class="text-sm text-gray-600">
                                    <p>Prix actuel: <?= $reservation['prix_total'] ?> DH</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                        <a href="?page=reservations" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                            Annuler
                        </a>
                        <button type="submit" name="edit_reservation" 
                                class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('menuToggle')?.addEventListener('click', () => {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
    });
    </script>
</body>
</html>
