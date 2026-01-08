<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

if (!is_logged()) {
    flash('error', 'Veuillez vous connecter');
    redirect('?page=login');
}

$paiement_id = (int)($_GET['id'] ?? 0);
if (!$paiement_id) redirect('?page=paiements');

$paiement = fetch("SELECT p.*, ct.contrat_id, cl.first_name, cl.last_name, car.marque, car.model, car.matriculation
                    FROM paiements p
                    JOIN contrat ct ON p.contrat_id = ct.contrat_id
                    JOIN car ON ct.car_id = car.car_id
                    JOIN client cl ON ct.client_id = cl.client_id
                    WHERE p.paiement_id = ?", [$paiement_id]);

if (!$paiement) {
    flash('error', 'Paiement non trouvé');
    redirect('?page=paiements');
}

if ($_POST && isset($_POST['update_paiement'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect("?page=paiements&action=edit&id=$paiement_id");
    }
    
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
        update('paiements', $data, 'paiement_id = ?', [$paiement_id]);
        
        if ($paiement['statut_paiement'] !== $data['statut_paiement']) {
            $contrat = fetch("SELECT * FROM contrat WHERE contrat_id = ?", [$paiement['contrat_id']]);
            if ($data['statut_paiement'] === 'confirme' && $contrat['status_contrat'] === 'pending') {
                update('contrat', ['status_contrat' => 'active'], 'contrat_id = ?', [$paiement['contrat_id']]);
            }
        }
        
        flash('success', 'Paiement mis à jour');
        redirect('?page=paiements');
    }
}

$contrats = fetch_all("SELECT ct.contrat_id, cl.first_name, cl.last_name, car.marque, car.model, car.matriculation, ct.prix_total, ct.status_contrat
                    FROM contrat ct
                    JOIN client cl ON ct.client_id = cl.client_id
                    JOIN car ON ct.car_id = car.car_id
                    WHERE ct.status_contrat IN ('pending', 'active')
                    ORDER BY ct.date_creation DESC");

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Paiement #<?= $paiement_id ?> - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Modifier Paiement #<?= $paiement_id ?></h1>
                    <p class="text-sm text-gray-600">Modifier les informations du paiement</p>
                </div>
                <a href="?page=paiements" class="text-gray-500 hover:text-gray-700">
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
                    <h2 class="text-lg font-semibold text-gray-900">Informations du Paiement</h2>
                </div>
                
                <div class="p-6 bg-gray-50 border-b border-gray-200">
                    <h3 class="text-sm font-medium text-gray-700 mb-4">Informations Actuelles</h3>
                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Contrat :</span>
                            <span class="font-medium">#<?= $paiement['contrat_id'] ?> - <?= $paiement['first_name'] ?> <?= $paiement['last_name'] ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Véhicule :</span>
                            <span class="font-medium"><?= $paiement['marque'] ?> <?= $paiement['model'] ?> (<?= $paiement['matriculation'] ?>)</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Montant :</span>
                            <span class="font-medium"><?= number_format($paiement['montant'], 2) ?> DH</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Statut :</span>
                            <span class="px-2 py-1 text-xs rounded-full bg-<?= $paiement['statut_paiement'] === 'confirme' ? 'green' : ($paiement['statut_paiement'] === 'en_attente' ? 'orange' : 'red') ?>-100 text-<?= $paiement['statut_paiement'] === 'confirme' ? 'green' : ($paiement['statut_paiement'] === 'en_attente' ? 'orange' : 'red') ?>-800">
                                <?= ucfirst($paiement['statut_paiement']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <form method="POST" class="p-6 space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-money-bill-wave mr-2 text-green-500"></i>
                                Nouveau Montant *
                            </label>
                            <input type="number" name="montant" step="0.01" min="0" required 
                                   value="<?= $paiement['montant'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-credit-card mr-2 text-purple-500"></i>
                                Méthode Paiement *
                            </label>
                            <select name="methode_paiement" required class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="espece" <?= $paiement['methode_paiement'] === 'espece' ? 'selected' : '' ?>>💵 Espèces</option>
                                <option value="carte" <?= $paiement['methode_paiement'] === 'carte' ? 'selected' : '' ?>>💳 Carte bancaire</option>
                                <option value="virement" <?= $paiement['methode_paiement'] === 'virement' ? 'selected' : '' ?>>🏦 Virement</option>
                                <option value="cheque" <?= $paiement['methode_paiement'] === 'cheque' ? 'selected' : '' ?>>📄 Chèque</option>
                                <option value="en_ligne" <?= $paiement['methode_paiement'] === 'en_ligne' ? 'selected' : '' ?>>🌐 En ligne</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-hashtag mr-2 text-orange-500"></i>
                                Référence
                            </label>
                            <input type="text" name="reference_paiement" 
                                   value="<?= $paiement['reference_paiement'] ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar mr-2 text-indigo-500"></i>
                                Date Paiement
                            </label>
                            <input type="datetime-local" name="date_paiement" 
                                   value="<?= date('Y-m-d\TH:i:s', strtotime($paiement['date_paiement'])) ?>"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-info-circle mr-2 text-cyan-500"></i>
                                Statut
                            </label>
                            <select name="statut_paiement" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500">
                                <option value="en_attente" <?= $paiement['statut_paiement'] === 'en_attente' ? 'selected' : '' ?>>⏳ En attente</option>
                                <option value="confirme" <?= $paiement['statut_paiement'] === 'confirme' ? 'selected' : '' ?>>✅ Confirmé</option>
                                <option value="annule" <?= $paiement['statut_paiement'] === 'annule' ? 'selected' : '' ?>>❌ Annulé</option>
                                <option value="rembourse" <?= $paiement['statut_paiement'] === 'rembourse' ? 'selected' : '' ?>>💰 Remboursé</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-sticky-note mr-2 text-yellow-500"></i>
                                Notes
                            </label>
                            <textarea name="notes_paiement" rows="4" 
                                      class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500"><?= $paiement['notes_paiement'] ?></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-4 pt-6">
                        <a href="?page=paiements" class="px-6 py-3 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 flex items-center">
                            <i class="fas fa-times mr-2"></i>
                            Annuler
                        </a>
                        <button type="submit" name="update_paiement" 
                                class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-medium rounded-lg transform hover:scale-105 flex items-center">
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
