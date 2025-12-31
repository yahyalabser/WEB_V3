<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Traitement formulaire
if ($_POST && isset($_POST['update_vehicle'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=vehicles/edit&id=' . $_GET['id']);
    }
    
    $car_id = (int)$_GET['id'];
    $data = [
        'matriculation' => clean($_POST['matriculation']),
        'marque' => clean($_POST['marque']),
        'model' => clean($_POST['model']),
        'annee' => (int)$_POST['annee'],
        'couleur' => clean($_POST['couleur']),
        'carburant' => clean($_POST['carburant']),
        'prix_jour' => (float)$_POST['prix_jour'],
        'location_id' => (int)$_POST['location_id'] ?: null,
        'etat_car' => clean($_POST['etat_car'])
    ];
    
    // Validation
    if (empty($data['matriculation']) || empty($data['marque']) || empty($data['model'])) {
        flash('error', 'Champs requis manquants');
    } elseif ($data['prix_jour'] <= 0) {
        flash('error', 'Prix invalide');
    } else {
        update('car', $data, 'car_id = ?', [$car_id]);
        flash('success', 'Véhicule mis à jour');
        redirect('?page=vehicles');
    }
}

// Récupérer le véhicule
$car_id = (int)$_GET['id'];
$car = fetch("SELECT * FROM car WHERE car_id = ?", [$car_id]);

if (!$car) {
    flash('error', 'Véhicule non trouvé');
    redirect('?page=vehicles');
}

// Locations pour le formulaire
$locations = fetch_all("SELECT location_id, nom, ville FROM location ORDER BY ville, nom");
$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Véhicule - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Modifier Véhicule</h1>
                    <p class="text-sm text-gray-600"><?= $car['marque'] ?> <?= $car['model'] ?></p>
                </div>
                <a href="?page=vehicles" class="bg-gray-600 text-white px-4 py-2 rounded-lg text-sm">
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
                            <h3 class="text-lg font-bold mb-4">Informations principales</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Matriculation *</label>
                                    <input type="text" name="matriculation" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($car['matriculation']) ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Marque *</label>
                                    <input type="text" name="marque" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($car['marque']) ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Modèle *</label>
                                    <input type="text" name="model" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($car['model']) ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Année</label>
                                    <input type="number" name="annee" min="1990" max="<?= date('Y') ?>" 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= $car['annee'] ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-bold mb-4">Détails techniques</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Couleur</label>
                                    <input type="text" name="couleur" 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($car['couleur']) ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Carburant</label>
                                    <select name="carburant" class="w-full px-3 py-2 border rounded-lg text-sm">
                                        <option value="Essence" <?= $car['carburant'] === 'Essence' ? 'selected' : '' ?>>Essence</option>
                                        <option value="Diesel" <?= $car['carburant'] === 'Diesel' ? 'selected' : '' ?>>Diesel</option>
                                        <option value="Hybride" <?= $car['carburant'] === 'Hybride' ? 'selected' : '' ?>>Hybride</option>
                                        <option value="Électrique" <?= $car['carburant'] === 'Électrique' ? 'selected' : '' ?>>Électrique</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Prix par jour *</label>
                                    <input type="number" name="prix_jour" required min="0" step="0.01"
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= $car['prix_jour'] ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Agence</label>
                                    <select name="location_id" class="w-full px-3 py-2 border rounded-lg text-sm">
                                        <option value="">Sélectionner une agence</option>
                                        <?php foreach ($locations as $loc): ?>
                                        <option value="<?= $loc['location_id'] ?>" <?= $car['location_id'] == $loc['location_id'] ? 'selected' : '' ?>>
                                            <?= $loc['nom'] ?> - <?= $loc['ville'] ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                                    <select name="etat_car" class="w-full px-3 py-2 border rounded-lg text-sm">
                                        <option value="available" <?= $car['etat_car'] === 'available' ? 'selected' : '' ?>>Disponible</option>
                                        <option value="unavailable" <?= $car['etat_car'] === 'unavailable' ? 'selected' : '' ?>>Indisponible</option>
                                        <option value="maintenance" <?= $car['etat_car'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                        <a href="?page=vehicles" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                            Annuler
                        </a>
                        <button type="submit" name="update_vehicle" 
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
