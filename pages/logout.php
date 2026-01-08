<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Vérifier le token CSRF
if ($_POST && isset($_POST['csrf_token'])) {
    if (!verify_csrf($_POST['csrf_token'])) {
        flash('error', 'Token de sécurité invalide');
    } else {
        // Détruire la session
        session_destroy();
        
        // Effacer les cookies de session
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        flash('success', 'Vous avez été déconnecté avec succès');
    }
} else {
    // Si pas de POST, détruire directement la session
    session_destroy();
    flash('success', 'Vous avez été déconnecté avec succès');
}

// Rediriger vers la page de login
redirect('?page=login');
?>
