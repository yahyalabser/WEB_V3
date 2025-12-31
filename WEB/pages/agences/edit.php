<?php
require_once __DIR__ . '/../../includes/functions_simple.php';

// Traitement formulaire
if ($_POST && isset($_POST['edit_agence'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token invalide');
        redirect('?page=agences&action=edit&id=' . $_GET['id']);
    }
    
    $location_id = (int)$_GET['id'];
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
        update('location', $data, 'location_id = ?', [$location_id]);
        flash('success', 'Agence mise à jour');
        redirect('?page=agences');
    }
}

// Récupérer l'agence
$location_id = (int)$_GET['id'];
$agence = fetch("SELECT * FROM location WHERE location_id = ?", [$location_id]);

if (!$agence) {
    flash('error', 'Agence non trouvée');
    redirect('?page=agences');
}

$message = get_flash();
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier Agence - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    
    <div class="lg:ml-64">
        <div class="bg-white shadow px-6 py-4 sticky top-0 z-40">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Modifier Agence</h1>
                    <p class="text-sm text-gray-600"><?= $agence['nom'] ?></p>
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
            <div class="bg-white rounded-xl shadow p-6">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-bold mb-4">Informations principales</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nom de l'agence *</label>
                                    <input type="text" name="nom" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($agence['nom']) ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Ville *</label>
                                    <input type="text" name="ville" required 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($agence['ville']) ?>">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                    <input type="email" name="email" 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($agence['email']) ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-bold mb-4">Coordonnées</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                                    <textarea name="adresse" rows="3"
                                              class="w-full px-3 py-2 border rounded-lg text-sm"><?= htmlspecialchars($agence['adresse']) ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                                    <input type="tel" name="telephone" 
                                           class="w-full px-3 py-2 border rounded-lg text-sm"
                                           value="<?= htmlspecialchars($agence['telephone']) ?>">
                                </div>
                                
                                <div class="text-sm text-gray-600">
                                    <p>Date de création: <?= format_date($agence['date_creation']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-4 mt-6 pt-6 border-t">
                        <a href="?page=agences" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                            Annuler
                        </a>
                        <button type="submit" name="edit_agence" 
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
