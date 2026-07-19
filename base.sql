CREATE DATABASE IF NOT EXISTS merizon_rdv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE merizon_rdv;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','superadmin') NOT NULL DEFAULT 'admin',
    status ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO admins (email, password, role, status) VALUES 
('admin@merizonhaiti.com', '$2y$10$8kW0BcXy9D2OJ1Y5x4Ksdu5tMvH6E2VEZqxX0Lpqb3Gc8Jk1OLZxK', 'superadmin', 'active');

CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
INSERT INTO services (nom) VALUES 
('Conceptualisation de Projet de Développement Communautaire'),
('Support de Mémoire Universitaire');

CREATE TABLE rendezvous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    nom_prenom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    zone_implementation VARCHAR(255) DEFAULT NULL,
    universite VARCHAR(255) DEFAULT NULL,
    faculte VARCHAR(255) DEFAULT NULL,
    niveau_etude VARCHAR(100) DEFAULT NULL,
    date_rdv DATE NOT NULL,
    heure_rdv TIME NOT NULL,
    methode_paiement VARCHAR(50) NOT NULL,
    nom_payeur VARCHAR(255) NOT NULL,
    telephone_payeur VARCHAR(20) NOT NULL,
    capture_transaction VARCHAR(255) DEFAULT NULL,
    transcode VARCHAR(100) DEFAULT NULL,
    statut ENUM('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
    notification_envoyee TINYINT(1) DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;