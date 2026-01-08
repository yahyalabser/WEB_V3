<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Traitement formulaire
if ($_POST && isset($_POST['add_agence'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=agences&action=new');
    }
    
    $data = [
        'nom' => clean($_POST['nom']),
        'adresse' => clean($_POST['adresse']),
        'ville' => clean($_POST['ville']),
        'telephone' => clean($_POST['telephone']),
        'email' => clean($_POST['email'])
    ];
    
    // Validation
    if (empty($data['nom']) || empty($data['ville'])) {
        flash('error', 'Champs requis manquants');
    } elseif (!empty($data['email']) && !valid_email($data['email'])) {
        flash('error', 'Email invalide');
    } else {
        insert('location', $data);
        flash('success', 'Agence ajoutée');
        redirect('?page=agences');
    }
}

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Agence - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Nouvelle Agence</h1>
                    <p class="text-sm text-gray-600">Ajouter une agence</p>
                </div>
                <a href="?page=agences" class="bg-gray-600 text-white px-4 py-2 rounded-lg text-sm">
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
                            <i class="fas fa-store text-blue-600"></i>
                        </div>
                        Informations de l'agence
                    </h2>
                    <p class="text-gray-600">Remplissez les informations pour créer une nouvelle agence</p>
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
                                        <i class="fas fa-building mr-2 text-blue-500"></i>
                                        Nom de l'agence *
                                    </label>
                                    <input type="text" name="nom" required 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="DriveEasy Paris">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-map-marker-alt mr-2 text-red-500"></i>
                                        Ville *
                                    </label>
                                    <input type="text" name="ville" required 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="Paris">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-envelope mr-2 text-green-500"></i>
                                        Email
                                    </label>
                                    <input type="email" name="email" 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="paris@driveeasy.com">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-semibold mb-6 text-gray-800 flex items-center">
                                <i class="fas fa-phone-alt text-green-500 mr-2"></i>
                                Coordonnées
                            </h3>
                            
                            <div class="space-y-6">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-home mr-2 text-purple-500"></i>
                                        Adresse
                                    </label>
                                    <textarea name="adresse" rows="3"
                                              class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                              placeholder="123 Avenue des Champs-Élysées"></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                                        <i class="fas fa-phone mr-2 text-green-500"></i>
                                        Téléphone
                                    </label>
                                    <input type="tel" name="telephone" 
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                                           placeholder="01 23 45 67 89">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-4 mt-8 pt-8 border-t border-gray-200">
                        <a href="?page=agences" class="px-6 py-3 text-sm font-medium text-gray-700 bg-gradient-to-r from-gray-100 to-gray-200 rounded-lg hover:from-gray-200 hover:to-gray-300 transition-all duration-300 transform hover:scale-105 flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Annuler
                        </a>
                        <button type="submit" name="add_agence" 
                                class="px-6 py-3 text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-blue-700 rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all duration-300 transform hover:scale-105 flex items-center">
                            <i class="fas fa-save mr-2"></i>
                            Créer l'agence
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
