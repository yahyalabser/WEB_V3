<?php
require_once 'config.php';

// Constantes
define('UPLOAD_PATH', __DIR__ . '/../uploads/');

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
    return isset($_SESSION['user_id']);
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

function format_date($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

function days_between($date1, $date2) {
    return (new DateTime($date2))->diff(new DateTime($date1))->days;
}

function upload_file($file, $dir) {
    $target = UPLOAD_PATH . $dir . '/';
    if (!is_dir($target)) mkdir($target, 0755, true);
    
    $name = uniqid() . '_' . basename($file['name']);
    $path = $target . $name;
    
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowed)) {
        return ['error' => 'Type non autorisé'];
    }
    if ($file['size'] > $max_size) {
        return ['error' => 'Fichier trop volumineux'];
    }
    if (move_uploaded_file($file['tmp_name'], $path)) {
        return ['success' => true, 'file' => $name];
    }
    return ['error' => 'Upload échoué'];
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

// Générer slug
function slug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}
?>
