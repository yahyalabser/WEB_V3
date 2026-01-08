<?php
require_once 'config.php';

// Database simple
function db() {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if (!$conn) {
                throw new Exception("Impossible de se connecter à la base de données");
            }
        } catch (Exception $e) {
            die("<h2>❌ Erreur de base de données</h2>
                 <p>Veuillez installer la base de données : 
                 <a href='database/install.php'>Cliquez ici pour l'installation</a></p>
                 <p><small>Erreur: " . $e->getMessage() . "</small>");
        }
    }
    return $conn;
}

// Query simple
function query($sql, $params = []) {
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = str_repeat('s', count($params));
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// Fetch one
function fetch($sql, $params = []) {
    $result = query($sql, $params)->get_result();
    return $result->fetch_assoc();
}

// Fetch all
function fetch_all($sql, $params = []) {
    $result = query($sql, $params)->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

// Insert
function insert($table, $data) {
    $cols = implode(', ', array_keys($data));
    $vals = implode(', ', array_fill(0, count($data), '?'));
    $sql = "INSERT INTO $table ($cols) VALUES ($vals)";
    query($sql, array_values($data));
    return db()->insert_id;
}

// Update
function update($table, $data, $where, $where_params = []) {
    $set = [];
    foreach ($data as $col => $val) {
        $set[] = "$col = ?";
    }
    $sql = "UPDATE $table SET " . implode(', ', $set) . " WHERE $where";
    query($sql, array_merge(array_values($data), $where_params));
    return db()->affected_rows;
}

// Delete
function delete($table, $where, $params = []) {
    $sql = "DELETE FROM $table WHERE $where";
    query($sql, $params);
    return db()->affected_rows;
}

// Helpers
function redirect($url) {
    header("Location: $url");
    exit;
}

function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function is_logged() {
    return isset($_SESSION['admin_id']);
}

function format_date($date) {
    if (empty($date)) return '';
    return date('d/m/Y', strtotime($date));
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf($token) {
    return hash_equals($_SESSION['csrf'] ?? '', $token);
}

function hash_pass($pass) {
    return password_hash($pass, PASSWORD_DEFAULT);
}

function verify_pass($pass, $hash) {
    return password_verify($pass, $hash);
}



function days_between($date1, $date2) {
    return (new DateTime($date2))->diff(new DateTime($date1))->days;
}

// Véhicule disponible
function car_available($car_id, $start, $end, $exclude_id = null) {
    $sql = "SELECT etat_car FROM car WHERE car_id = ?";
    $car = fetch($sql, [$car_id]);
    
    if (!$car || $car['etat_car'] !== 'available') {
        return false;
    }
    
    $params = [$car_id, $end, $start];
    $exclude = $exclude_id ? "AND contrat_id != ?" : "";
    if ($exclude_id) $params[] = $exclude_id;
    
    $conflict = fetch("
        SELECT contrat_id FROM contrat 
        WHERE car_id = ? AND date_debut <= ? AND date_fin >= ? AND status_contrat IN ('active', 'pending') $exclude
        LIMIT 1
    ", $params);
    
    return !$conflict;
}

// Prix réservation
function calc_price($car_id, $start, $end) {
    $car = fetch("SELECT prix_jour FROM car WHERE car_id = ?", [$car_id]);
    if (!$car) return 0;
    
    $days = max(1, (new DateTime($end))->diff(new DateTime($start))->days + 1);
    return $car['prix_jour'] * $days;
}

// Nettoyer les données
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim($data));
}

// Valider email
function valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Vérifier et mettre à jour les contrats expirés
function check_expired_contracts() {
    $today = date('Y-m-d');
    
    // Récupérer les contrats actifs qui sont expirés
    $expired_contracts = fetch_all("
        SELECT contrat_id, car_id, client_id, date_fin 
        FROM contrat 
        WHERE status_contrat = 'active' AND date_fin < ?
    ", [$today]);
    
    $updated_count = 0;
    foreach ($expired_contracts as $contract) {
        // Mettre à jour le statut du contrat
        update('contrat', 
            ['status_contrat' => 'completed'], 
            'contrat_id = ?', 
            [$contract['contrat_id']]
        );
        
        // Remettre le véhicule disponible
        update('car', 
            ['etat_car' => 'available'], 
            'car_id = ?', 
            [$contract['car_id']]
        );
        
        $updated_count++;
    }
    
    return $updated_count;
}

// Vérifier et mettre à jour les maintenances terminées
function check_completed_maintenance() {
    $today = date('Y-m-d');
    
    // Récupérer les maintenances en cours dont la date fin réelle est passée ou date fin prévue est passée
    $completed_maintenance = fetch_all("
        SELECT maintenance_id, voiture_id, date_fin_prevue, statut
        FROM maintenance 
        WHERE statut IN ('en_cours', 'planifiee') 
        AND (date_fin_reelle <= ? OR (date_fin_reelle IS NULL AND date_fin_prevue <= ?))
    ", [$today, $today]);
    
    $updated_count = 0;
    foreach ($completed_maintenance as $maintenance) {
        // Mettre à jour le statut de la maintenance
        update('maintenance', 
            ['statut' => 'terminee', 'date_fin_reelle' => $today], 
            'maintenance_id = ?', 
            [$maintenance['maintenance_id']]
        );
        
        // Vérifier s'il y a d'autres maintenances actives pour ce véhicule
        $other_active = fetch("
            SELECT COUNT(*) as count 
            FROM maintenance 
            WHERE voiture_id = ? AND statut IN ('planifiee', 'en_cours')
        ", [$maintenance['voiture_id']]);
        
        // Remettre le véhicule disponible si plus de maintenance active
        if ($other_active['count'] == 0) {
            update('car', 
                ['etat_car' => 'available'], 
                'car_id = ?', 
                [$maintenance['voiture_id']]
            );
        }
        
        $updated_count++;
    }
    
    return $updated_count;
}

// Obtenir les alertes système
function get_system_alerts() {
    $alerts = [];
    $today = date('Y-m-d');
    
    // Contrats expirés non traités
    $expired_contracts = fetch_all("
        SELECT c.contrat_id, cl.first_name, cl.last_name, car.marque, car.model, c.date_fin
        FROM contrat c
        JOIN client cl ON c.client_id = cl.client_id
        JOIN car ON c.car_id = car.car_id
        WHERE c.status_contrat = 'active' AND c.date_fin < ?
        ORDER BY c.date_fin DESC
        LIMIT 5
    ", [$today]);
    
    if (!empty($expired_contracts)) {
        $alerts[] = [
            'type' => 'warning',
            'title' => 'Contrats expirés',
            'message' => count($expired_contracts) . ' contrat(s) expiré(s) nécessitent une mise à jour',
            'count' => count($expired_contracts),
            'data' => $expired_contracts
        ];
    }
    
    // Maintenances en retard
    $overdue_maintenance = fetch_all("
        SELECT m.maintenance_id, car.marque, car.model, m.date_fin_prevue, m.statut
        FROM maintenance m
        JOIN car ON m.voiture_id = car.car_id
        WHERE m.statut IN ('en_cours', 'planifiee') 
        AND (m.date_fin_reelle <= ? OR (m.date_fin_reelle IS NULL AND m.date_fin_prevue < ?))
        ORDER BY m.date_fin_prevue DESC
        LIMIT 5
    ", [$today, $today]);
    
    if (!empty($overdue_maintenance)) {
        $alerts[] = [
            'type' => 'danger',
            'title' => 'Maintenances en retard',
            'message' => count($overdue_maintenance) . ' maintenance(s) en retard',
            'count' => count($overdue_maintenance),
            'data' => $overdue_maintenance
        ];
    }
    
    // Maintenances prévues pour les 7 prochains jours
    $upcoming_maintenance = fetch_all("
        SELECT m.maintenance_id, car.marque, car.model, m.date_debut, m.type_maintenance
        FROM maintenance m
        JOIN car ON m.voiture_id = car.car_id
        WHERE m.statut = 'planifiee' 
        AND m.date_debut BETWEEN ? AND DATE_ADD(?, INTERVAL 7 DAY)
        ORDER BY m.date_debut ASC
        LIMIT 5
    ", [$today, $today]);
    
    if (!empty($upcoming_maintenance)) {
        $alerts[] = [
            'type' => 'info',
            'title' => 'Maintenances à venir',
            'message' => count($upcoming_maintenance) . ' maintenance(s) prévue(s) dans les 7 prochains jours',
            'count' => count($upcoming_maintenance),
            'data' => $upcoming_maintenance
        ];
    }
    
    return $alerts;
}

?>
