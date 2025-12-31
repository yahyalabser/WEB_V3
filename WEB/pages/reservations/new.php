<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Traitement formulaire
if ($_POST && isset($_POST['add_reservation'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=reservations&action=new');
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
            redirect('?page=reservations');
        }
    }
}

$clients = fetch_all("SELECT client_id, first_name, last_name, email FROM client ORDER BY last_name, first_name");
$vehicles = fetch_all("SELECT car_id, matriculation, marque, model, etat_car FROM car WHERE etat_car = 'available' ORDER BY marque, model");
$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Réservation - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Nouvelle Réservation</h1>
                    <p class="text-sm text-gray-600">Créer une réservation</p>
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
                                        <option value="<?= $client['client_id'] ?>">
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
                                        <option value="<?= $vehicle['car_id'] ?>">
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
                                           min="<?= date('Y-m-d') ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Date de fin *</label>
                                    <input type="date" name="date_fin" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           min="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-bold mb-4">Résumé</h3>
                            <div id="summary" class="p-4 bg-gray-50 rounded-lg">
                                <p class="text-sm text-gray-600">Sélectionnez un véhicule et des dates pour voir le résumé</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                        <a href="?page=reservations" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                            Annuler
                        </a>
                        <button type="submit" name="add_reservation" 
                                class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i>Créer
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

    // Calcul du prix en temps réel
    function updateSummary() {
        const carSelect = document.querySelector('select[name="car_id"]');
        const dateStart = document.querySelector('input[name="date_debut"]');
        const dateEnd = document.querySelector('input[name="date_fin"]');
        const summary = document.getElementById('summary');
        
        if (carSelect.value && dateStart.value && dateEnd.value) {
            const selectedOption = carSelect.options[carSelect.selectedIndex];
            const carText = selectedOption.text;
            const days = Math.ceil((new Date(dateEnd.value) - new Date(dateStart.value)) / (1000 * 60 * 60 * 24)) + 1;
            
            // Simuler le calcul (vous devrez adapter cela avec vos vrais prix)
            summary.innerHTML = `
                <div class="space-y-2">
                    <p class="font-medium">${carText}</p>
                    <p class="text-sm">Du ${dateStart.value} au ${dateEnd.value}</p>
                    <p class="text-sm">Durée: ${days} jour(s)</p>
                    <p class="font-bold">Prix estimé: ${days * 350} DH</p>
                </div>
            `;
        } else {
            summary.innerHTML = '<p class="text-sm text-gray-600">Sélectionnez un véhicule et des dates pour voir le résumé</p>';
        }
    }

    document.querySelector('select[name="car_id"]')?.addEventListener('change', updateSummary);
    document.querySelector('input[name="date_debut"]')?.addEventListener('change', updateSummary);
    document.querySelector('input[name="date_fin"]')?.addEventListener('change', updateSummary);
    </script>
</body>
</html>
