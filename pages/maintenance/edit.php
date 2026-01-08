<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged()) {
    flash('error', 'Veuillez vous connecter pour accéder à cette page');
    redirect('?page=login');
}

// Récupérer l'ID de la maintenance à modifier
$maintenance_id = (int)($_GET['id'] ?? 0);

if (!$maintenance_id) {
    flash('error', 'ID de maintenance non spécifié');
    redirect('?page=maintenance');
}

// Récupérer les données de la maintenance
$maintenance = fetch("SELECT m.*, c.matriculation, c.marque, c.model
                    FROM maintenance m
                    JOIN car c ON m.voiture_id = c.car_id
                    WHERE m.maintenance_id = ?", [$maintenance_id]);

if (!$maintenance) {
    flash('error', 'Maintenance non trouvée');
    redirect('?page=maintenance');
}

// Récupérer tous les véhicules
$vehicles = fetch_all("SELECT car_id, matriculation, marque, model, etat_car FROM car WHERE etat_car != 'deleted' ORDER BY marque, model");

// Traitement du formulaire
if ($_POST && isset($_POST['update_maintenance'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token de sécurité invalide');
        redirect("?page=maintenance&action=edit&id=$maintenance_id");
    }
    
    $data = [
        'type_maintenance' => clean($_POST['type_maintenance']),
        'description' => clean($_POST['description']),
        'cout' => (float)$_POST['cout'],
        'date_debut' => clean($_POST['date_debut']),
        'date_fin_prevue' => clean($_POST['date_fin_prevue']),
        'date_fin_reelle' => !empty($_POST['date_fin_reelle']) ? clean($_POST['date_fin_reelle']) : null,
        'statut' => clean($_POST['statut']),
        'technicien' => clean($_POST['technicien']),
        'notes' => clean($_POST['notes'])
    ];
    
    if (empty($data['type_maintenance']) || empty($data['date_debut'])) {
        flash('error', 'Champs requis manquants');
    } else {
        update('maintenance', $data, 'maintenance_id = ?', [$maintenance_id]);
        
        // Gérer le statut du véhicule
        if ($maintenance['statut'] !== $data['statut']) {
            if ($data['statut'] === 'terminee') {
                update('car', ['etat_car' => 'available'], 'car_id = ?', [$maintenance['voiture_id']]);
            } elseif ($data['statut'] === 'en_cours') {
                update('car', ['etat_car' => 'maintenance'], 'car_id = ?', [$maintenance['voiture_id']]);
            }
        }
        
        flash('success', 'Maintenance mise à jour avec succès');
        redirect('?page=maintenance');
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
    <title>Modifier Maintenance #<?= $maintenance_id ?> - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <!-- En-tête -->
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Modifier Maintenance #<?= $maintenance_id ?></h1>
                    <p class="text-sm text-gray-600">Modifier les informations de maintenance</p>
                </div>
                <a href="?page=maintenance" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Retour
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

        <!-- Formulaire -->
        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Informations de la Maintenance</h2>
                </div>
                
                <!-- Informations actuelles -->
                <div class="p-6 bg-gray-50 border-b border-gray-200">
                    <h3 class="text-sm font-medium text-gray-700 mb-4">Informations Actuelles</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Véhicule :</span>
                            <span class="font-medium"><?= $maintenance['marque'] ?> <?= $maintenance['model'] ?> (<?= $maintenance['matriculation'] ?>)</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Type actuel :</span>
                            <span class="font-medium"><?= ucfirst($maintenance['type_maintenance']) ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Coût actuel :</span>
                            <span class="font-medium"><?= number_format($maintenance['cout'], 2) ?> DH</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Statut actuel :</span>
                            <span class="px-2 py-1 text-xs rounded-full bg-<?= $maintenance['statut'] === 'terminee' ? 'green' : ($maintenance['statut'] === 'en_cours' ? 'orange' : 'blue' ?>-100 text-<?= $maintenance['statut'] === 'terminee' ? 'green' : ($maintenance['statut'] === 'en_cours' ? 'orange' : 'blue') ?>-800">
                                <?= ucfirst($maintenance['statut']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <form method="POST" class="p-6 space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-wrench mr-2 text-orange-500"></i>
                                Nouveau Type
                            </label>
                            <select name="type_maintenance" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                                <option value="preventive" <?= $maintenance['type_maintenance'] === 'preventive' ? 'selected' : '' ?>>🔧 Préventive</option>
                                <option value="curative" <?= $maintenance['type_maintenance'] === 'curative' ? 'selected' : '' ?>>⚡ Curative</option>
                                <option value="controle_technique" <?= $maintenance['type_maintenance'] === 'controle_technique' ? 'selected' : '' ?>>🔍 Contrôle Technique</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-clipboard-list mr-2 text-purple-500"></i>
                                Nouvelle Description
                            </label>
                            <textarea name="description" rows="4" 
                                      class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"><?= $maintenance['description'] ?></textarea>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-coins mr-2 text-green-500"></i>
                                Nouveau Coût (DH)
                            </label>
                            <input type="number" name="cout" step="0.01" min="0" required 
                                   value="<?= $maintenance['cout'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-calendar-alt mr-2 text-indigo-500"></i>
                                Date Début
                            </label>
                            <input type="date" name="date_debut" required 
                                   value="<?= $maintenance['date_debut'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-calendar-check mr-2 text-cyan-500"></i>
                                Date Fin Prévue
                            </label>
                            <input type="date" name="date_fin_prevue" 
                                   value="<?= $maintenance['date_fin_prevue'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-cog mr-2 text-yellow-500"></i>
                                Nouveau Statut
                            </label>
                            <select name="statut" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                                <option value="planifiee" <?= $maintenance['statut'] === 'planifiee' ? 'selected' : '' ?>>📅 Planifiée</option>
                                <option value="en_cours" <?= $maintenance['statut'] === 'en_cours' ? 'selected' : '' ?>>⚡ En cours</option>
                                <option value="terminee" <?= $maintenance['statut'] === 'terminee' ? 'selected' : '' ?>>✅ Terminée</option>
                                <option value="annulee" <?= $maintenance['statut'] === 'annulee' ? 'selected' : '' ?>>❌ Annulée</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-user-tie mr-2 text-pink-500"></i>
                                Technicien
                            </label>
                            <input type="text" name="technicien" 
                                   value="<?= $maintenance['technicien'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-calendar-times mr-2 text-red-500"></i>
                                Date Fin Réelle
                            </label>
                            <input type="date" name="date_fin_reelle" 
                                   value="<?= $maintenance['date_fin_reelle'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-sticky-note mr-2 text-yellow-600"></i>
                                Notes supplémentaires
                            </label>
                            <textarea name="notes" rows="3" 
                                      class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"><?= $maintenance['notes'] ?></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-4 pt-6">
                        <a href="?page=maintenance" class="px-6 py-3 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition-all duration-200 flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Annuler
                        </a>
                        <button type="submit" name="update_maintenance" 
                                class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-medium rounded-lg transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center">
                            <i class="fas fa-save mr-2"></i>
                            Mettre à jour
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
