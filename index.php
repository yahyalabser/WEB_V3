<?php
    session_start();
    define('ROOT', __DIR__);

    require_once 'includes/config.php';
    require_once 'includes/functions_simple.php';

    $page = $_GET['page'] ?? 'admin';
    $subpage = $_GET['action'] ?? '';

    $allowed = ['admin', 'vehicles', 'clients', 'agences', 'reservations'];

    if (!in_array($page, $allowed)) $page = 'admin';

    if ($subpage === 'new' || $subpage === 'edit')
    {
        $crud_path = "pages/$page/$subpage.php";
        
        if (file_exists($crud_path))
        {
            require_once $crud_path;
            exit;
        }
    }

    if (file_exists("pages/$page.php"))
        require_once "pages/$page.php";
    else
        echo '<h1>Page non trouvée</h1>';
?>
