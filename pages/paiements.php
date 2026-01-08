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
        redirect('?page=paiements');
    }
    
    // Ajouter un paiement
    if (isset($_POST['add_paiement'])) {
        $data = [
            'contrat_id' => (int)$_POST['contrat_id'],
            'montant' => (float)$_POST['montant'],
            'date_paiement' => clean($_POST['date_paiement']),
            'methode_paiement' => clean($_POST['methode_paiement']),
            'reference_paiement' => clean($_POST['reference_paiement']),
            'statut_paiement' => clean($_POST['statut_paiement']),
            'notes_paiement' => clean($_POST['notes_paiement'])
        ];
        
        if (empty($data['contrat_id']) || empty($data['montant']) || empty($data['methode_paiement'])) {
            flash('error', 'Champs requis manquants');
        } else {
            insert('paiements', $data);
            
            // Mettre à jour le statut du contrat si paiement confirmé
            if ($data['statut_paiement'] === 'confirme') {
                $contrat = fetch("SELECT * FROM contrat WHERE contrat_id = ?", [$data['contrat_id']]);
                if ($contrat && $contrat['status_contrat'] === 'pending') {
                    update('contrat', ['status_contrat' => 'active'], 'contrat_id = ?', [$data['contrat_id']]);
                }
            }
            
            flash('success', 'Paiement ajouté avec succès');
            redirect('?page=paiements');
        }
    }
    
    // Mettre à jour un paiement
    if (isset($_POST['update_paiement'])) {
        $paiement_id = (int)$_POST['paiement_id'];
        $data = [
            'montant' => (float)$_POST['montant'],
            'date_paiement' => clean($_POST['date_paiement']),
            'methode_paiement' => clean($_POST['methode_paiement']),
            'reference_paiement' => clean($_POST['reference_paiement']),
            'statut_paiement' => clean($_POST['statut_paiement']),
            'notes_paiement' => clean($_POST['notes_paiement'])
        ];
        
        if (empty($data['montant']) || empty($data['methode_paiement'])) {
            flash('error', 'Champs requis manquants');
        } else {
            $old_paiement = fetch("SELECT * FROM paiements WHERE paiement_id = ?", [$paiement_id]);
            
            update('paiements', $data, 'paiement_id = ?', [$paiement_id]);
            
            // Gérer le statut du contrat
            if ($old_paiement['statut_paiement'] !== $data['statut_paiement']) {
                $contrat = fetch("SELECT * FROM contrat WHERE contrat_id = ?", [$old_paiement['contrat_id']]);
                if ($data['statut_paiement'] === 'confirme' && $contrat['status_contrat'] === 'pending') {
                    update('contrat', ['status_contrat' => 'active'], 'contrat_id = ?', [$old_paiement['contrat_id']]);
                }
            }
            
            flash('success', 'Paiement mis à jour avec succès');
            redirect('?page=paiements');
        }
    }
    
    // Supprimer un paiement
    if (isset($_POST['delete_paiement'])) {
        $paiement_id = (int)$_POST['paiement_id'];
        
        delete('paiements', 'paiement_id = ?', [$paiement_id]);
        flash('success', 'Paiement supprimé avec succès');
        redirect('?page=paiements');
    }
}

// Récupérer les données
$paiements = fetch_all("
    SELECT p.*, cl.first_name, cl.last_name, car.marque, car.model, car.matriculation,
           ct.status_contrat as contrat_statut
    FROM paiements p
    JOIN contrat ct ON p.contrat_id = ct.contrat_id
    JOIN car ON ct.car_id = car.car_id
    JOIN client cl ON ct.client_id = cl.client_id
    ORDER BY p.date_paiement DESC
");

$contrats = fetch_all("
    SELECT ct.contrat_id, cl.first_name, cl.last_name, 
           car.marque, car.model, car.matriculation,
           ct.prix_total, ct.status_contrat
    FROM contrat ct
    JOIN client cl ON ct.client_id = cl.client_id
    JOIN car ON ct.car_id = car.car_id
    WHERE ct.status_contrat IN ('pending', 'active')
    ORDER BY ct.date_creation DESC
");

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Paiements - <?= SITE_NAME ?></title>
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
                    <h1 class="text-xl font-bold text-gray-900">Gestion Paiements</h1>
                    <p class="text-sm text-gray-600">Suivi des paiements et transactions</p>
                </div>
                <button onclick="showAddModal()" class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Nouveau Paiement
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
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= count(array_filter($paiements, fn($p) => $p['statut_paiement'] === 'confirme')) ?></div>
                        <div class="text-sm text-gray-600">Confirmés</div>
                    </div>
                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-orange-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= count(array_filter($paiements, fn($p) => $p['statut_paiement'] === 'en_attente')) ?></div>
                        <div class="text-sm text-gray-600">En attente</div>
                    </div>
                    <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-clock text-orange-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= array_sum(array_column($paiements, 'montant')) ?> DH</div>
                        <div class="text-sm text-gray-600">Total</div>
                    </div>
                    <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-coins text-blue-600"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-gray-800"><?= count(array_filter($paiements, fn($p) => $p['statut_paiement'] === 'annule')) ?></div>
                        <div class="text-sm text-gray-600">Annulés</div>
                    </div>
                    <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-times-circle text-purple-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des paiements -->
        <div class="mx-6 mb-6">
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-900">Liste des Paiements</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contrat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Montant</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Méthode</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($paiements as $p): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">#<?= $p['contrat_id'] ?></div>
                                    <div class="text-xs text-gray-500"><?= $p['marque'] ?> <?= $p['model'] ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= $p['first_name'] ?> <?= $p['last_name'] ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?= number_format($p['montant'], 2) ?> DH</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= ucfirst($p['methode_paiement']) ?></div>
                                    <?php if ($p['reference_paiement']): ?>
                                    <div class="text-xs text-gray-500">Ref: <?= $p['reference_paiement'] ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= date('d/m/Y H:i', strtotime($p['date_paiement'])) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $status_colors = [
                                        'en_attente' => 'bg-orange-100 text-orange-800',
                                        'confirme' => 'bg-green-100 text-green-800',
                                        'annule' => 'bg-red-100 text-red-800',
                                        'rembourse' => 'bg-purple-100 text-purple-800'
                                    ];
                                    $color = $status_colors[$p['statut_paiement']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs rounded-full <?= $color ?>">
                                        <?= ucfirst($p['statut_paiement']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <button onclick="showEditModal(<?= htmlspecialchars(json_encode($p)) ?>)" class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" class="inline" onsubmit="return confirm('Supprimer ce paiement ?')">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="delete_paiement" value="1">
                                        <input type="hidden" name="paiement_id" value="<?= $p['paiement_id'] ?>">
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
    <div id="paiementModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 id="modalTitle" class="text-lg font-semibold text-gray-900">Ajouter un Paiement</h3>
                </div>
                <form id="paiementForm" method="POST" class="p-6 space-y-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="paiement_id" id="paiementId">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contrat *</label>
                            <select name="contrat_id" id="contratId" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Sélectionner un contrat</option>
                                <?php foreach ($contrats as $c): ?>
                                <option value="<?= $c['contrat_id'] ?>">
                                    #<?= $c['contrat_id'] ?> - <?= $c['first_name'] ?> <?= $c['last_name'] ?> (<?= $c['marque'] ?> <?= $c['model'] ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Montant (DH) *</label>
                            <input type="number" name="montant" id="montant" step="0.01" min="0" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Méthode Paiement *</label>
                            <select name="methode_paiement" id="methodePaiement" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="espece">Espèces</option>
                                <option value="carte">Carte bancaire</option>
                                <option value="virement">Virement bancaire</option>
                                <option value="cheque">Chèque</option>
                                <option value="en_ligne">Paiement en ligne</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Référence</label>
                            <input type="text" name="reference_paiement" id="referencePaiement" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date Paiement</label>
                            <input type="datetime-local" name="date_paiement" id="datePaiement" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                            <select name="statut_paiement" id="statutPaiement" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="en_attente">En attente</option>
                                <option value="confirme">Confirmé</option>
                                <option value="annule">Annulé</option>
                                <option value="rembourse">Remboursé</option>
                            </select>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                        <textarea name="notes_paiement" id="notesPaiement" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    
                    <div class="flex justify-end space-x-3 pt-4">
                        <button type="button" onclick="closeModal()" class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" name="add_paiement" id="submitBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            Ajouter
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un Paiement';
            document.getElementById('paiementForm').reset();
            document.getElementById('paiementId').value = '';
            document.getElementById('submitBtn').name = 'add_paiement';
            document.getElementById('submitBtn').textContent = 'Ajouter';
            document.getElementById('paiementModal').classList.remove('hidden');
        }
        
        function showEditModal(paiement) {
            document.getElementById('modalTitle').textContent = 'Modifier le Paiement';
            document.getElementById('paiementId').value = paiement.paiement_id;
            document.getElementById('contratId').value = paiement.contrat_id;
            document.getElementById('montant').value = paiement.montant || '';
            document.getElementById('methodePaiement').value = paiement.methode_paiement;
            document.getElementById('referencePaiement').value = paiement.reference_paiement || '';
            document.getElementById('statutPaiement').value = paiement.statut_paiement;
            document.getElementById('notesPaiement').value = paiement.notes_paiement || '';
            
            // Formater la date pour le champ datetime-local
            const date = new Date(paiement.date_paiement);
            const dateStr = date.toISOString().slice(0, 16);
            document.getElementById('datePaiement').value = dateStr;
            
            document.getElementById('submitBtn').name = 'update_paiement';
            document.getElementById('submitBtn').textContent = 'Mettre à jour';
            document.getElementById('paiementModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('paiementModal').classList.add('hidden');
        }
        
        // Fermer la modal en cliquant à l'extérieur
        document.getElementById('paiementModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
