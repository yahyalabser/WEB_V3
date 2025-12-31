<?php
require_once __DIR__ . '/../includes/functions_simple.php';

// Supprimer client
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $client_id = (int)$_GET['id'];
    $has_reservations = fetch("SELECT COUNT(*) as cnt FROM contrat WHERE client_id = ?", [$client_id]);
    
    if ($has_reservations['cnt'] == 0) {
        delete('client', 'client_id = ?', [$client_id]);
        flash('success', 'Client supprimé');
    } else {
        flash('error', 'Impossible: réservations existantes');
    }
    redirect('?page=clients');
}

$clients = fetch_all("SELECT * FROM client ORDER BY last_name, first_name");
$message = get_flash();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Clients - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Clients</h1>
            <a href="?page=clients&action=new" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter
            </a>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?= $message['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
            <?= $message['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Ville</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= $client['client_id'] ?></td>
                    <td><?= $client['first_name'] . ' ' . $client['last_name'] ?></td>
                    <td><?= $client['email'] ?></td>
                    <td><?= $client['telephone_client'] ?></td>
                    <td><?= $client['ville'] ?></td>
                    <td><?= format_date($client['date_inscription']) ?></td>
                    <td>
                        <a href="?page=clients&action=edit&id=<?= $client['client_id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?page=clients&action=delete&id=<?= $client['client_id'] ?>" onclick="return confirm('Supprimer ce client ?')" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
