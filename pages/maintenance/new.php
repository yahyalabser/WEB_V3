<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

if (!is_logged()) {
    flash('error', 'Veuillez vous connecter');
    redirect('?page=login');
}

if ($_POST && isset($_POST['add_maintenance'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=maintenance&action=new');
    }
    
    $data = [
        'voiture_id' => (int)$_POST['voiture_id'],
        'type_maintenance' => clean($_POST['type_maintenance']),
        'description' => clean($_POST['description']),
        'cout' => (float)$_POST['cout'],
        'date_debut' => clean($_POST['date_debut']),
        'date_fin_prevue' => clean($_POST['date_fin_prevue']),
        'statut' => clean($_POST['statut']),
        'technicien' => clean($_POST['technicien']),
        'notes' => clean($_POST['notes'])
    ];
    
    if (empty($data['voiture_id']) || empty($data['type_maintenance']) || empty($data['date_debut'])) {
        flash('error', 'Champs requis manquants');
    } else {
        if ($data['statut'] === 'en_cours') {
            update('car', ['etat_car' => 'maintenance'], 'car_id = ?', [$data['voiture_id']]);
        }
        
        insert('maintenance', $data);
        flash('success', 'Maintenance ajoutée');
        redirect('?page=maintenance');
    }
}

$vehicles = fetch_all("SELECT car_id, matriculation, marque, model, etat_car FROM car WHERE etat_car != 'deleted' ORDER BY marque, model");

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Maintenance - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Nouvelle Maintenance</h1>
                    <p class="text-sm text-gray-600">Planifier une nouvelle maintenance</p>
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

        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Informations de la Maintenance</h2>
                </div>
                <form method="POST" class="p-6 space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-car mr-2 text-blue-500"></i>
                                Véhicule *
                            </label>
                            <select name="voiture_id" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="">Sélectionner un véhicule</option>
                                <?php foreach ($vehicles as $v): ?>
                                <option value="<?= $v['car_id'] ?>"><?= $v['marque'] ?> <?= $v['model'] ?> (<?= $v['matriculation'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-wrench mr-2 text-orange-500"></i>
                                Type Maintenance *
                            </label>
                            <select name="type_maintenance" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="preventive">🔧 Préventive</option>
                                <option value="curative">⚡ Curative</option>
                                <option value="controle_technique">🔍 Contrôle Technique</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-clipboard-list mr-2 text-purple-500"></i>
                            Description
                        </label>
                        <textarea name="description" rows="4" 
                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500"
                                  placeholder="Description détaillée de la maintenance..."></textarea>
                    </div>
                    
                    <div class="grid grid-cols-3 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-coins mr-2 text-green-500"></i>
                                Coût (DH)
                            </label>
                            <input type="number" name="cout" step="0.01" min="0" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar-alt mr-2 text-indigo-500"></i>
                                Date Début *
                            </label>
                            <input type="date" name="date_debut" required 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar-check mr-2 text-cyan-500"></i>
                                Date Fin Prévue
                            </label>
                            <input type="date" name="date_fin_prevue" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-cog mr-2 text-yellow-500"></i>
                                Statut
                            </label>
                            <select name="statut" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="planifiee">📅 Planifiée</option>
                                <option value="en_cours">⚡ En cours</option>
                                <option value="terminee">✅ Terminée</option>
                                <option value="annulee">❌ Annulée</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-user-tie mr-2 text-pink-500"></i>
                                Technicien
                            </label>
                            <input type="text" name="technicien" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500"
                                   placeholder="Nom du technicien">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note mr-2 text-yellow-600"></i>
                            Notes supplémentaires
                        </label>
                        <textarea name="notes" rows="3" 
                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500"
                                  placeholder="Notes supplémentaires..."></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-4 pt-6">
                        <a href="?page=maintenance" class="px-6 py-3 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Annuler
                        </a>
                        <button type="submit" name="add_maintenance" 
                                class="px-6 py-3 bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white font-medium rounded-lg transform hover:scale-105 flex items-center">
                            <i class="fas fa-plus mr-2"></i>
                            Créer la Maintenance
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
