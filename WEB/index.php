<?php
session_start();
define('ROOT', __DIR__);

require_once 'includes/config.php';
require_once 'includes/functions_simple.php';

$page = $_GET['page'] ?? 'admin';
$subpage = $_GET['action'] ?? '';

$allowed = ['admin', 'vehicles', 'clients', 'agences', 'reservations'];

if (!in_array($page, $allowed)) $page = 'admin';

// Gérer les sous-pages CRUD
if ($subpage === 'new' || $subpage === 'edit') {
    // Vérifier d'abord dans les sous-dossiers
    $crud_paths = [
        "pages/$page/$subpage-$page.php",
        "pages/$page/$subpage.php", 
        "pages/$page" . "_" . $subpage . ".php"
    ];
    
    foreach ($crud_paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            exit;
        }
    }
}

// Utiliser les pages standards d'abord
$simple_page = $page . '_simple';
if (file_exists("pages/$page.php")) {
    require_once "pages/$page.php";
} elseif (file_exists("pages/$simple_page.php")) {
    require_once "pages/$simple_page.php";
} else {
    echo '<h1>Page non trouvée</h1>';
}
?>