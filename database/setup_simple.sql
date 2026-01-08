-- Base de données DriveEasy
CREATE DATABASE IF NOT EXISTS location_car CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE location_car;

-- Table des agences
CREATE TABLE IF NOT EXISTS location (
    location_id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    adresse TEXT,
    ville VARCHAR(50),
    telephone VARCHAR(20),
    email VARCHAR(100),
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ville (ville)
);

-- Table des véhicules
CREATE TABLE IF NOT EXISTS car (
    car_id INT AUTO_INCREMENT PRIMARY KEY,
    matriculation VARCHAR(20) NOT NULL UNIQUE,
    marque VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    annee INT,
    couleur VARCHAR(30),
    carburant VARCHAR(20),
    prix_jour DECIMAL(10,2) NOT NULL,
    etat_car ENUM('available', 'unavailable', 'maintenance', 'deleted') DEFAULT 'available',
    location_id INT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (location_id) REFERENCES location(location_id) ON DELETE SET NULL,
    INDEX idx_etat (etat_car),
    INDEX idx_marque (marque),
    INDEX idx_location (location_id)
);

-- Table des clients
CREATE TABLE IF NOT EXISTS client (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE,
    telephone_client VARCHAR(20),
    ville VARCHAR(50),
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_nom (last_name, first_name)
);

-- Table des contrats/réservations
CREATE TABLE IF NOT EXISTS contrat (
    contrat_id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    car_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    prix_total DECIMAL(10,2),
    status_contrat ENUM('pending', 'active', 'completed', 'cancelled') DEFAULT 'pending',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES client(client_id),
    FOREIGN KEY (car_id) REFERENCES car(car_id),
    INDEX idx_dates (date_debut, date_fin),
    INDEX idx_status (status_contrat),
    INDEX idx_client (client_id),
    INDEX idx_car (car_id)
);

-- Table des administrateurs
CREATE TABLE IF NOT EXISTS admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nom_complet VARCHAR(100),
    role ENUM('super_admin', 'admin', 'manager') DEFAULT 'admin',
    actif BOOLEAN DEFAULT TRUE,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME,
    INDEX idx_username (username),
    INDEX idx_email (email)
);

-- Table des maintenances
CREATE TABLE IF NOT EXISTS maintenance (
    maintenance_id INT AUTO_INCREMENT PRIMARY KEY,
    voiture_id INT NOT NULL,
    type_maintenance ENUM('preventive', 'curative', 'controle_technique') NOT NULL,
    description TEXT,
    cout DECIMAL(10,2),
    date_debut DATE,
    date_fin_prevue DATE,
    date_fin_reelle DATE,
    statut ENUM('planifiee', 'en_cours', 'terminee', 'annulee') DEFAULT 'planifiee',
    technicien VARCHAR(100),
    notes TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voiture_id) REFERENCES car(car_id) ON DELETE CASCADE,
    INDEX idx_voiture (voiture_id),
    INDEX idx_dates (date_debut, date_fin_prevue),
    INDEX idx_statut (statut)
);

-- Table des paiements
CREATE TABLE IF NOT EXISTS paiements (
    paiement_id INT AUTO_INCREMENT PRIMARY KEY,
    contrat_id INT NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    methode_paiement ENUM('espece', 'carte', 'virement', 'cheque', 'en_ligne') NOT NULL,
    reference_paiement VARCHAR(100),
    statut_paiement ENUM('en_attente', 'confirme', 'annule', 'rembourse') DEFAULT 'en_attente',
    notes_paiement TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contrat_id) REFERENCES contrat(contrat_id) ON DELETE CASCADE,
    INDEX idx_contrat (contrat_id),
    INDEX idx_statut (statut_paiement),
    INDEX idx_dates (date_paiement)
);

-- Insérer des données de test

-- Agences
INSERT INTO location (nom, adresse, ville, telephone, email) VALUES
('DriveEasy Casablanca', '123 Boulevard Anfa, Anfa', 'Casablanca', '05 22 23 45 67', 'casablanca@driveeasy.ma'),
('DriveEasy Rabat', '45 Avenue Mohammed V, Agdal', 'Rabat', '05 37 67 89 01', 'rabat@driveeasy.ma'),
('DriveEasy Marrakech', '78 Avenue Guéliz, Guéliz', 'Marrakech', '05 24 33 44 55', 'marrakech@driveeasy.ma'),
('DriveEasy Tanger', '12 Boulevard du 9 Avril, Tanger Ville', 'Tanger', '05 39 94 22 33', 'tanger@driveeasy.ma'),
('DriveEasy Fès', '33 Avenue des FAR, Ville Nouvelle', 'Fès', '05 35 60 11 22', 'fes@driveeasy.ma');

-- Administrateur par défaut
INSERT INTO admin (username, email, password_hash, nom_complet, role) VALUES
('admin', 'admin@driveeasy.ma', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Administrateur Principal', 'super_admin');

-- Véhicules
INSERT INTO car (matriculation, marque, model, annee, couleur, carburant, prix_jour, etat_car, location_id) VALUES
('12345-A-1', 'Dacia', 'Sandero', 2024, 'Blanc', 'Essence', 350.00, 'available', 1),
('67890-B-2', 'Renault', 'Symbol', 2023, 'Gris', 'Essence', 320.00, 'available', 1),
('11111-C-3', 'Peugeot', '208', 2024, 'Noir', 'Essence', 400.00, 'available', 2),
('22222-D-4', 'Hyundai', 'Accent', 2023, 'Rouge', 'Essence', 380.00, 'maintenance', 2),
('33333-E-5', 'Volkswagen', 'Polo', 2024, 'Bleu', 'Essence', 420.00, 'available', 3),
('44444-F-6', 'Toyota', 'Yaris', 2024, 'Argent', 'Hybride', 450.00, 'available', 3),
('55555-G-7', 'Mercedes', 'Classe A', 2024, 'Noir', 'Essence', 650.00, 'available', 4),
('66666-H-8', 'BMW', 'Série 1', 2023, 'Blanc', 'Diesel', 550.00, 'unavailable', 5),
('77777-I-9', 'Seat', 'Ibiza', 2024, 'Gris', 'Essence', 360.00, 'available', 1),
('88888-J-10', 'Kia', 'Rio', 2023, 'Bleu', 'Essence', 340.00, 'available', 2);

-- Maintenances planifiées
INSERT INTO maintenance (voiture_id, type_maintenance, description, cout, date_debut, date_fin_prevue, statut, technicien) VALUES
(4, 'preventive', 'Vidange et filtres', 450.00, '2024-01-15', '2024-01-16', 'planifiee', 'Technicien A'),
(8, 'curative', 'Réparation freins avant', 1200.00, '2024-01-10', '2024-01-12', 'en_cours', 'Technicien B'),
(2, 'controle_technique', 'Contrôle technique annuel', 300.00, '2024-02-01', '2024-02-01', 'planifiee', 'Centre CT'),
(5, 'preventive', 'Révision pneumatiques', 250.00, '2024-01-20', '2024-01-20', 'planifiee', 'Technicien C');

-- Clients
INSERT INTO client (first_name, last_name, email, telephone_client, ville) VALUES
('Mohammed', 'Alami', 'mohammed.alami@email.com', '06 12 34 56 78', 'Casablanca'),
('Fatima', 'Zahra', 'fatima.zahra@email.com', '06 23 45 67 89', 'Rabat'),
('Youssef', 'Bennani', 'youssef.bennani@email.com', '06 34 56 78 90', 'Marrakech'),
('Amina', 'El Idrissi', 'amina.elidrissi@email.com', '06 45 67 89 01', 'Tanger'),
('Omar', 'Cherkaoui', 'omar.cherkaoui@email.com', '06 56 78 90 12', 'Fès'),
('Khadija', 'Mansouri', 'khadija.mansouri@email.com', '06 67 89 01 23', 'Casablanca'),
('Karim', 'Rafiq', 'karim.rafiq@email.com', '06 78 90 12 34', 'Rabat'),
('Sara', 'Jabri', 'sara.jabri@email.com', '06 89 01 23 45', 'Marrakech');

-- Réservations
INSERT INTO contrat (client_id, car_id, date_debut, date_fin, prix_total, status_contrat) VALUES
(1, 1, '2025-12-01', '2025-12-05', 1750.00, 'completed'),
(2, 2, '2025-12-08', '2025-12-12', 1600.00, 'completed'),
(3, 3, '2025-12-15', '2025-12-20', 2000.00, 'active'),
(4, 4, '2025-12-22', '2025-12-25', 1900.00, 'pending'),
(5, 5, '2025-12-26', '2025-12-30', 2100.00, 'pending'),
(6, 6, '2025-12-10', '2025-12-14', 2250.00, 'completed'),
(7, 7, '2025-12-18', '2025-12-23', 3250.00, 'active'),
(8, 8, '2025-12-05', '2025-12-09', 2750.00, 'completed');

-- Paiements
INSERT INTO paiements (contrat_id, montant, date_paiement, methode_paiement, reference_paiement, statut_paiement, notes_paiement) VALUES
(1, 1750.00, '2025-12-01 10:30:00', 'carte', 'CARD-001', 'confirme', 'Paiement par carte bancaire'),
(2, 1600.00, '2025-12-08 14:15:00', 'espece', 'CASH-002', 'confirme', 'Paiement en espèces'),
(3, 2000.00, '2025-12-15 09:00:00', 'virement', 'VIR-003', 'en_attente', 'Virement bancaire en attente'),
(6, 2250.00, '2025-12-10 16:45:00', 'carte', 'CARD-004', 'confirme', 'Paiement carte crédit'),
(8, 2750.00, '2025-12-04 11:20:00', 'cheque', 'CHQ-005', 'confirme', 'Chèque certifié');
