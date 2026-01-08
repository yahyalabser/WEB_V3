<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Vérifier si l'utilisateur est connecté
if (!is_logged()) {
    flash('error', 'Veuillez vous connecter pour accéder à cette page');
    redirect('?page=login');
}

// Traitement des actions
if ($_POST) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token de sécurité invalide');
        redirect('?page=maintenance');
    }
    
    // Ajouter une maintenance
    if (isset($_POST['add_maintenance'])) {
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
            // Mettre le véhicule en maintenance si nécessaire
            if ($data['statut'] === 'en_cours') {
                update('car', ['etat_car' => 'maintenance'], 'car_id = ?', [$data['voiture_id']]);
            }
            
            insert('maintenance', $data);
            flash('success', 'Maintenance ajoutée avec succès');
            redirect('?page=maintenance');
        }
    }
    
    // Mettre à jour une maintenance
    if (isset($_POST['update_maintenance'])) {
        $maintenance_id = (int)$_POST['maintenance_id'];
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
        
        $old_maintenance = fetch("SELECT * FROM maintenance WHERE maintenance_id = ?", [$maintenance_id]);
        
        if (empty($data['type_maintenance']) || empty($data['date_debut'])) {
            flash('error', 'Champs requis manquants');
        } else {
            update('maintenance', $data, 'maintenance_id = ?', [$maintenance_id]);
            
            // Gérer le statut du véhicule
            if ($data['statut'] === 'terminee') {
                update('car', ['etat_car' => 'available'], 'car_id = ?', [$old_maintenance['voiture_id']]);
            } elseif ($data['statut'] === 'en_cours') {
                update('car', ['etat_car' => 'maintenance'], 'car_id = ?', [$old_maintenance['voiture_id']]);
            }
            
            flash('success', 'Maintenance mise à jour avec succès');
            redirect('?page=maintenance');
        }
    }
    
    // Supprimer une maintenance
    if (isset($_POST['delete_maintenance'])) {
        $maintenance_id = (int)$_POST['maintenance_id'];
        $maintenance = fetch("SELECT * FROM maintenance WHERE maintenance_id = ?", [$maintenance_id]);
        
        if ($maintenance) {
            delete('maintenance', 'maintenance_id = ?', [$maintenance_id]);
            
            // Remettre le véhicule disponible si plus de maintenance en cours
            $active_maintenance = fetch("SELECT COUNT(*) as count FROM maintenance WHERE voiture_id = ? AND statut IN ('planifiee', 'en_cours')", [$maintenance['voiture_id']]);
            if ($active_maintenance['count'] == 0) {
                update('car', ['etat_car' => 'available'], 'car_id = ?', [$maintenance['voiture_id']]);
            }
            
            flash('success', 'Maintenance supprimée avec succès');
        }
        redirect('?page=maintenance');
    }
}

// Récupérer les données
$maintenances = fetch_all("
    SELECT m.*, c.matriculation, c.marque, c.model, c.etat_car as voiture_statut
    FROM maintenance m
    JOIN car c ON m.voiture_id = c.car_id
    ORDER BY 
        CASE 
            WHEN m.statut = 'en_cours' THEN 1
            WHEN m.statut = 'planifiee' THEN 2
            WHEN m.statut = 'terminee' THEN 3
            ELSE 4
        END,
        m.date_debut DESC
");

$vehicles = fetch_all("SELECT car_id, matriculation, marque, model, etat_car FROM car WHERE etat_car != 'deleted' ORDER BY marque, model");

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Maintenance - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <!-- En-tête -->
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Gestion Maintenance</h1>
                    <p class="text-sm text-gray-600">Suivi des maintenances et réparations</p>
                </div>
                <button onclick="showAddModal()" class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Nouvelle Maintenance
                </button>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="mx-6 mt-4">
            <div class="p-4 rounded-lg border <?= $message['type'] === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
                <?= $message['message'] ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 p-6">
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= count(array_filter($maintenances, fn($m) => $m['statut'] === 'planifiee')) ?></div>
                        <div class="text-sm text-gray-600">Planifiées</div>
                    </div>
                    <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-blue-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= count(array_filter($maintenances, fn($m) => $m['statut'] === 'en_cours')) ?></div>
                        <div class="text-sm text-gray-600">En cours</div>
                    </div>
                    <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-wrench text-orange-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= count(array_filter($maintenances, fn($m) => $m['statut'] === 'terminee')) ?></div>
                        <div class="text-sm text-gray-600">Terminées</div>
                    </div>
                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= array_sum(array_column($maintenances, 'cout')) ?> DH</div>
                        <div class="text-sm text-gray-600">Coût total</div>
                    </div>
                    <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-coins text-purple-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des maintenances -->
        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Liste des Maintenances</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Véhicule</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dates</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Coût</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($maintenances as $m): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?= $m['marque'] ?> <?= $m['model'] ?></div>
                                    <div class="text-sm text-gray-500"><?= $m['matriculation'] ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                        <?= ucfirst($m['type_maintenance']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900 truncate max-w-xs"><?= $m['description'] ?></div>
                                    <?php if ($m['technicien']): ?>
                                    <div class="text-xs text-gray-500">Tech: <?= $m['technicien'] ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= format_date($m['date_debut']) ?></div>
                                    <?php if ($m['date_fin_prevue']): ?>
                                    <div class="text-xs text-gray-500">→ <?= format_date($m['date_fin_prevue']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?= number_format($m['cout'], 2) ?> DH</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $status_colors = [
                                        'planifiee' => 'bg-blue-100 text-blue-800',
                                        'en_cours' => 'bg-orange-100 text-orange-800',
                                        'terminee' => 'bg-green-100 text-green-800',
                                        'annulee' => 'bg-red-100 text-red-800'
                                    ];
                                    $color = $status_colors[$m['statut']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs rounded-full <?= $color ?>">
                                        <?= ucfirst($m['statut']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <button onclick="showEditModal(<?= htmlspecialchars(json_encode($m)) ?>)" class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Supprimer cette maintenance ?')">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="delete_maintenance" value="1">
                                        <input type="hidden" name="maintenance_id" value="<?= $m['maintenance_id'] ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajout/Modification -->
    <div id="maintenanceModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 id="modalTitle" class="text-lg font-semibold text-gray-900">Ajouter une Maintenance</h3>
                </div>
                <form id="maintenanceForm" method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="maintenance_id" id="maintenanceId">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Véhicule *</label>
                            <select name="voiture_id" id="voitureId" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Sélectionner un véhicule</option>
                                <?php foreach ($vehicles as $v): ?>
                                <option value="<?= $v['car_id'] ?>"><?= $v['marque'] ?> <?= $v['model'] ?> (<?= $v['matriculation'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Type Maintenance *</label>
                            <select name="type_maintenance" id="typeMaintenance" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="preventive">Préventive</option>
                                <option value="curative">Curative</option>
                                <option value="controle_technique">Contrôle Technique</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" id="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Coût (DH)</label>
                            <input type="number" name="cout" id="cout" step="0.01" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date Début *</label>
                            <input type="date" name="date_debut" id="dateDebut" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date Fin Prévue</label>
                            <input type="date" name="date_fin_prevue" id="dateFinPrevue" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                            <select name="statut" id="statut" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="planifiee">Planifiée</option>
                                <option value="en_cours">En cours</option>
                                <option value="terminee">Terminée</option>
                                <option value="annulee">Annulée</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Technicien</label>
                            <input type="text" name="technicien" id="technicien" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-3 pt-4">
                        <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" name="add_maintenance" id="submitBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter une Maintenance';
            document.getElementById('maintenanceForm').reset();
            document.getElementById('maintenanceId').value = '';
            document.getElementById('submitBtn').name = 'add_maintenance';
            document.getElementById('submitBtn').textContent = 'Ajouter';
            document.getElementById('maintenanceModal').classList.remove('hidden');
        }
        
        function showEditModal(maintenance) {
            document.getElementById('modalTitle').textContent = 'Modifier la Maintenance';
            document.getElementById('maintenanceId').value = maintenance.maintenance_id;
            document.getElementById('voitureId').value = maintenance.voiture_id;
            document.getElementById('typeMaintenance').value = maintenance.type_maintenance;
            document.getElementById('description').value = maintenance.description || '';
            document.getElementById('cout').value = maintenance.cout || '';
            document.getElementById('dateDebut').value = maintenance.date_debut;
            document.getElementById('dateFinPrevue').value = maintenance.date_fin_prevue || '';
            document.getElementById('statut').value = maintenance.statut;
            document.getElementById('technicien').value = maintenance.technicien || '';
            document.getElementById('notes').value = maintenance.notes || '';
            
            document.getElementById('submitBtn').name = 'update_maintenance';
            document.getElementById('submitBtn').textContent = 'Mettre à jour';
            document.getElementById('maintenanceModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('maintenanceModal').classList.add('hidden');
        }
        
        // Fermer la modal en cliquant à l'extérieur
        document.getElementById('maintenanceModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
