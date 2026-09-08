-- ============================================
-- GMAO HOSPITAL - Base de données complète
-- Version : 1.0.0
-- Date : 2024
-- ============================================

-- Créer la base de données
DROP DATABASE IF EXISTS gmao_hopital;
CREATE DATABASE gmao_hopital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gmao_hopital;

-- ============================================
-- TABLE : utilisateurs
-- ============================================
CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    role VARCHAR(50) DEFAULT 'utilisateur',
    service VARCHAR(100),
    theme_preference VARCHAR(10) DEFAULT 'light',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_email (email)
);

-- ============================================
-- TABLE : services
-- ============================================
CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_nom (nom)
);

-- ============================================
-- TABLE : equipements
-- ============================================
CREATE TABLE equipements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) UNIQUE NOT NULL,
    nom VARCHAR(150) NOT NULL,
    marque VARCHAR(100),
    modele VARCHAR(100),
    numero_serie VARCHAR(100),
    categorie VARCHAR(100),
    service_id INT,
    localisation VARCHAR(200),
    date_acquisition DATE,
    statut VARCHAR(50) DEFAULT 'actif',
    observations TEXT,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_code (code),
    INDEX idx_statut (statut),
    INDEX idx_service (service_id),
    INDEX idx_categorie (categorie),
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
);

-- ============================================
-- TABLE : interventions
-- ============================================
CREATE TABLE interventions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) UNIQUE NOT NULL,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    equipement_id INT,
    technicien_id INT,
    type VARCHAR(50),
    priorite VARCHAR(50) DEFAULT 'moyenne',
    statut VARCHAR(50) DEFAULT 'en_attente',
    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_debut DATETIME,
    date_fin DATETIME,
    actions_realisees TEXT,
    
    INDEX idx_code (code),
    INDEX idx_statut (statut),
    INDEX idx_priorite (priorite),
    INDEX idx_equipement (equipement_id),
    INDEX idx_technicien (technicien_id),
    INDEX idx_date_demande (date_demande),
    FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE CASCADE,
    FOREIGN KEY (technicien_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- ============================================
-- TABLE : alertes
-- ============================================
CREATE TABLE alertes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    titre VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50),
    statut VARCHAR(50) DEFAULT 'non_lu',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_statut (statut),
    INDEX idx_type (type)
);

-- ============================================
-- TABLE : historique_maintenance
-- ============================================
CREATE TABLE historique_maintenance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    equipement_id INT,
    intervention_id INT,
    type_action VARCHAR(50),
    description TEXT,
    utilisateur_id INT,
    date_action TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_equipement (equipement_id),
    INDEX idx_intervention (intervention_id),
    INDEX idx_date (date_action),
    FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE CASCADE,
    FOREIGN KEY (intervention_id) REFERENCES interventions(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- ============================================
-- INSERTION DES DONNÉES DE TEST
-- ============================================

-- Hash pour "password123"
SET @password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

-- Services
INSERT INTO services (nom, description) VALUES
('Radiologie', 'Service de radiologie et imagerie médicale'),
('Chirurgie', 'Blocs opératoires'),
('Urgences', 'Service des urgences'),
('Cardiologie', 'Unité de soins cardiologiques'),
('Laboratoire', 'Laboratoire d''analyses médicales'),
('Maintenance', 'Service de maintenance technique');

-- Utilisateurs
INSERT INTO utilisateurs (username, mot_de_passe, nom, prenom, email, role, service) VALUES
('admin', @password_hash, 'Admin', 'System', 'admin@hospital.fr', 'admin', 'Direction'),
('technicien1', @password_hash, 'Martin', 'Jean', 'technicien1@hospital.fr', 'technicien', 'Maintenance'),
('technicien2', @password_hash, 'Dubois', 'Marie', 'technicien2@hospital.fr', 'technicien', 'Maintenance'),
('medecin1', @password_hash, 'Leroy', 'Sophie', 'medecin1@hospital.fr', 'medecin', 'Chirurgie'),
('infirmier1', @password_hash, 'Petit', 'Luc', 'infirmier1@hospital.fr', 'infirmier', 'Urgences'),
('responsable1', @password_hash, 'Rousseau', 'Thomas', 'responsable1@hospital.fr', 'responsable', 'Logistique');

-- Équipements
INSERT INTO equipements (code, nom, marque, modele, categorie, service_id, localisation, statut) VALUES
('SCAN-001', 'Scanner IRM', 'Siemens', 'Magnetom Aera', 'Imagerie', 1, 'Salle IRM 1', 'actif'),
('MONIT-001', 'Moniteur patient', 'Philips', 'IntelliVue MX800', 'Monitoring', 3, 'Urgences Box 1', 'actif'),
('VENT-001', 'Ventilateur', 'Dräger', 'Evita V800', 'Réanimation', 2, 'Bloc opératoire', 'maintenance'),
('CHIR-001', 'Table opératoire', 'Maquet', 'Alphamaxx', 'Chirurgie', 2, 'Bloc 2', 'actif'),
('LAB-001', 'Analyseur biochimique', 'Roche', 'Cobas 8000', 'Laboratoire', 5, 'Laboratoire A', 'actif'),
('DEFIB-001', 'Défibrillateur', 'Zoll', 'M Series', 'Réanimation', 3, 'Urgences Box 2', 'actif'),
('ECHO-001', 'Échographe', 'GE Healthcare', 'Voluson E10', 'Imagerie', 1, 'Radiologie Salle 2', 'maintenance');

-- Interventions
INSERT INTO interventions (code, titre, equipement_id, technicien_id, priorite, statut, date_demande) VALUES
('INT-001', 'Maintenance préventive IRM', 1, 2, 'moyenne', 'termine', '2024-01-15 09:00:00'),
('INT-002', 'Réparation ventilateur', 3, 3, 'urgente', 'en_cours', '2024-01-18 11:30:00'),
('INT-003', 'Calibration analyseur', 5, 2, 'haute', 'planifiee', '2024-01-20 10:00:00'),
('INT-004', 'Vérification défibrillateur', 6, 2, 'moyenne', 'en_attente', '2024-01-22 14:00:00'),
('INT-005', 'Dépannage échographe', 7, 3, 'haute', 'en_cours', '2024-01-23 08:30:00');

-- Alertes
INSERT INTO alertes (titre, message, type, statut) VALUES
('Maintenance en retard', 'La maintenance IRM est en retard', 'maintenance', 'non_lu'),
('Stock bas', 'Pièces de rechange en stock bas', 'stock', 'non_lu'),
('Équipement critique', 'Le ventilateur est en panne', 'critique', 'non_lu');

-- Historique
INSERT INTO historique_maintenance (equipement_id, intervention_id, type_action, description, utilisateur_id) VALUES
(1, 1, 'maintenance', 'Maintenance préventive réalisée', 2),
(3, 2, 'réparation', 'Début des travaux de réparation', 3),
(5, 3, 'planification', 'Intervention planifiée pour la calibration', 2);

-- ============================================
-- VÉRIFICATION
-- ============================================
SELECT '✅ Base de données créée avec succès !' as message;

SELECT 
    (SELECT COUNT(*) FROM utilisateurs) as total_utilisateurs,
    (SELECT COUNT(*) FROM equipements) as total_equipements,
    (SELECT COUNT(*) FROM interventions) as total_interventions,
    (SELECT COUNT(*) FROM services) as total_services;

-- Afficher les utilisateurs avec leurs rôles
SELECT username, role, email FROM utilisateurs ORDER BY role;

-- Afficher les équipements par statut
SELECT statut, COUNT(*) as nombre FROM equipements GROUP BY statut;

-- Afficher les interventions par priorité
SELECT priorite, COUNT(*) as nombre FROM interventions GROUP BY priorite;