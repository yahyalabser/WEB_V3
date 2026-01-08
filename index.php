<?php
session_start();
define('ROOT', __DIR__);

require_once 'includes/config.php';
require_once 'includes/functions_simple.php';

$page = $_GET['page'] ?? 'login';
$subpage = $_GET['action'] ?? '';

$allowed = ['admin', 'vehicles', 'maintenance', 'paiements', 'clients', 'agences', 'reservations', 'login', 'logout'];

if (!in_array($page, $allowed)) $page = 'login';

// Pages spéciales (login et logout) ne suivent pas la logique CRUD
if (in_array($page, ['login', 'logout'])) {
    if (file_exists("pages/$page.php")) {
        require_once "pages/$page.php";
        exit;
    }
}

// Gérer les sous-pages CRUD
if ($subpage === 'new' || $subpage === 'edit') {
    $crud_paths = [
        "pages/$page/$subpage.php",
    ];
    
    foreach ($crud_paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            exit;
        }
    }
}

// Pages principales
if (file_exists("pages/$page.php"))
    require_once "pages/$page.php";
else
    echo '<h1>Page non trouvée</h1>';
?>
