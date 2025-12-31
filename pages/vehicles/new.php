<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Traitement formulaire
if ($_POST && isset($_POST['add_vehicle'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=vehicles&action=new');
    }
    
    $data = [
        'matriculation' => clean($_POST['matriculation']),
        'marque' => clean($_POST['marque']),
        'model' => clean($_POST['model']),
        'annee' => (int)$_POST['annee'],
        'couleur' => clean($_POST['couleur']),
        'carburant' => clean($_POST['carburant']),
        'prix_jour' => (float)$_POST['prix_jour'],
        'location_id' => (int)$_POST['location_id'] ?: null,
        'etat_car' => clean($_POST['etat_car']) ?: 'available'
    ];
    
    // Validation
    if (empty($data['matriculation']) || empty($data['marque']) || empty($data['model'])) {
        flash('error', 'Champs requis manquants');
    } elseif ($data['prix_jour'] <= 0) {
        flash('error', 'Prix invalide');
    } else {
        insert('car', $data);
        flash('success', 'Véhicule ajouté');
        redirect('?page=vehicles');
    }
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
    <title>Nouveau Véhicule - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Nouveau Véhicule</h1>
                    <p class="text-sm text-gray-600">Ajouter un véhicule au parc</p>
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
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-xl shadow-lg border border-gray-100 p-8">
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2 flex items-center">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                            <i class="fas fa-car text-blue-600"></i>
                        </div>
                        Informations du véhicule
                    </h2>
                    <p class="text-gray-600">Remplissez les informations pour ajouter un nouveau véhicule au parc</p>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <h3 class="text-lg font-semibold mb-6 text-gray-800 flex items-center">
                                <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                                Informations principales
                            </h3>
                            
                            <div class="space-y-6">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-id-card mr-2 text-blue-500"></i>
                                        Matriculation *
                                    </label>
                                    <input type="text" name="matriculation" required 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="AA-123-BB">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-car mr-2 text-green-500"></i>
                                        Marque *
                                    </label>
                                    <input type="text" name="marque" required 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="Renault">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-cog mr-2 text-purple-500"></i>
                                        Modèle *
                                    </label>
                                    <input type="text" name="model" required 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="Clio">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-calendar mr-2 text-orange-500"></i>
                                        Année
                                    </label>
                                    <input type="number" name="annee" min="1990" max="<?= date('Y') ?>" 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           value="<?= date('Y') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-semibold mb-6 text-gray-800 flex items-center">
                                <i class="fas fa-cogs text-blue-500 mr-2"></i>
                                Détails techniques
                            </h3>
                            
                            <div class="space-y-6">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-palette mr-2 text-pink-500"></i>
                                        Couleur
                                    </label>
                                    <input type="text" name="couleur" 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="Blanc">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-gas-pump mr-2 text-green-500"></i>
                                        Carburant
                                    </label>
                                    <select name="carburant" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                                        <option value="Essence">Essence</option>
                                        <option value="Diesel">Diesel</option>
                                        <option value="Hybride">Hybride</option>
                                        <option value="Électrique">Électrique</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-tag mr-2 text-blue-500"></i>
                                        Prix par jour *
                                    </label>
                                    <input type="number" name="prix_jour" required min="0" step="0.01"
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="35.00">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-map-marker-alt mr-2 text-red-500"></i>
                                        Agence
                                    </label>
                                    <select name="location_id" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                                        <option value="">Sélectionner une agence</option>
                                        <?php foreach ($locations as $loc): ?>
                                        <option value="<?= $loc['location_id'] ?>">
                                            <?= $loc['nom'] ?> - <?= $loc['ville'] ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-toggle-on mr-2 text-purple-500"></i>
                                        Statut
                                    </label>
                                    <select name="etat_car" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200">
                                        <option value="available" selected>Disponible</option>
                                        <option value="unavailable">Indisponible</option>
                                        <option value="maintenance">Maintenance</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-4 mt-8 pt-8 border-t border-gray-200">
                        <a href="?page=vehicles" class="px-6 py-3 text-sm font-medium text-gray-700 bg-gradient-to-r from-gray-100 to-gray-200 rounded-lg hover:from-gray-200 hover:to-gray-300 transition-all duration-300 transform hover:scale-105 flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Annuler
                        </a>
                        <button type="submit" name="add_vehicle" 
                                class="px-6 py-3 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-blue-700 rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all duration-300 transform hover:scale-105 flex items-center">
                            <i class="fas fa-save mr-2"></i>
                            Créer le véhicule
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