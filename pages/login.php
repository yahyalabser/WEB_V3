<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Si déjà connecté, rediriger vers le dashboard
if (is_logged()) {
    redirect('?page=admin');
}

// Traitement du formulaire de connexion
if ($_POST && isset($_POST['login'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token de sécurité invalide');
        redirect('?page=login');
    }
    
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    
    // Validation basique
    if (empty($username) || empty($password)) {
        flash('error', 'Veuillez remplir tous les champs');
    } else {
        // Rechercher l'admin
        $admin = fetch("SELECT * FROM admin WHERE username = ? AND actif = TRUE", [$username]);
        
        if ($admin && password_verify($password, $admin['password_hash'])) {
            // Connexion réussie
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['nom_complet'] = $admin['nom_complet'];
            $_SESSION['role'] = $admin['role'];
            
            // Mettre à jour la dernière connexion
            update('admin', ['derniere_connexion' => date('Y-m-d H:i:s')], 'admin_id = ?', [$admin['admin_id']]);
            
            flash('success', 'Bienvenue ' . $admin['nom_complet']);
            redirect('?page=admin');
        } else {
            flash('error', 'Identifiants incorrects');
        }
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
    <title>Connexion - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }
        .shape {
            position: absolute;
            opacity: 0.1;
        }
        .shape-1 {
            width: 200px;
            height: 200px;
            background: white;
            border-radius: 50%;
            top: -100px;
            right: -100px;
            animation: float 6s ease-in-out infinite;
        }
        .shape-2 {
            width: 150px;
            height: 150px;
            background: white;
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            bottom: -75px;
            left: -75px;
            animation: float 8s ease-in-out infinite reverse;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center relative">
    <!-- Formes flottantes décoratives -->
    <div class="floating-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
    </div>

    <!-- Conteneur principal -->
    <div class="w-full max-w-md mx-4 z-10">
        <!-- Logo et titre -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-white rounded-full shadow-xl mb-4">
                <i class="fas fa-car text-3xl text-blue-600"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">DriveEasy</h1>
            <p class="text-blue-100">Système de Gestion de Location</p>
        </div>

        <!-- Formulaire de connexion -->
        <div class="glass-effect rounded-2xl shadow-2xl p-8">
            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg border <?= $message['type'] === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' ?>">
                <div class="flex items-center">
                    <i class="fas <?= $message['type'] === 'success' ? 'fa-check-circle text-green-600' : 'fa-exclamation-circle text-red-600' ?> mr-2"></i>
                    <?= $message['message'] ?>
                </div>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                
                <!-- Nom d'utilisateur -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-user mr-2 text-blue-500"></i>
                        Nom d'utilisateur
                    </label>
                    <input type="text" name="username" required
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                           placeholder="admin"
                           autocomplete="username">
                </div>
                
                <!-- Mot de passe -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-lock mr-2 text-green-500"></i>
                        Mot de passe
                    </label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all duration-200"
                           placeholder="•••••••••"
                           autocomplete="current-password">
                </div>
                
                <!-- Bouton de connexion -->
                <button type="submit" name="login"
                        class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-semibold py-3 px-4 rounded-lg transition-all duration-300 transform hover:scale-105 hover:shadow-lg flex items-center justify-center">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Se connecter
                </button>
            </form>

        </div>
    </div>

    <script>
        // Animation du formulaire
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('input[type="text"], input[type="password"]');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('transform', 'scale-105');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('transform', 'scale-105');
                });
            });
        });
    </script>
</body>
</html>
