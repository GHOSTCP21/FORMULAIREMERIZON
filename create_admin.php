<?php
// Script à exécuter UNE SEULE FOIS puis à supprimer immédiatement
// Il crée la table admins si elle n'existe pas, ajoute la colonne status si nécessaire,
// et insère/met à jour le compte administrateur principal.

// --- Configuration de la base de données ---
$host = 'localhost';
$dbname = 'merizon_rdv';
$user = 'root';      // À adapter
$pass = '';          // À adapter

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// 1. Création de la table admins si elle n'existe pas
$pdo->exec("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    status ENUM('pending','active') NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

echo "Table 'admins' vérifiée/créée.<br>";

// 2. Vérifier et ajouter la colonne status si elle est absente (pour les bases qui auraient une ancienne structure)
try {
    $pdo->exec("ALTER TABLE admins ADD COLUMN status ENUM('pending','active') NOT NULL DEFAULT 'pending'");
    echo "Colonne 'status' ajoutée à la table admins.<br>";
} catch (PDOException $e) {
    // La colonne existe probablement déjà, on ignore l'erreur
}

// 3. Compte administrateur à créer / mettre à jour
$email = 'jeancrawforderill@gmail.com';
$password = password_hash('Merilljean14', PASSWORD_DEFAULT); // Hash sécurisé

// Vérifier si l'utilisateur existe déjà
$stmt = $pdo->prepare("SELECT id, status FROM admins WHERE email = ?");
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    // Mise à jour : mot de passe + statut actif
    $pdo->prepare("UPDATE admins SET password = ?, status = 'active' WHERE email = ?")
        ->execute([$password, $email]);
    echo "Compte administrateur existant mis à jour (mot de passe réinitialisé, statut actif).<br>";
} else {
    // Insertion
    $pdo->prepare("INSERT INTO admins (email, password, status) VALUES (?, ?, 'active')")
        ->execute([$email, $password]);
    echo "Nouveau compte administrateur créé avec succès.<br>";
}

echo "<br><strong>Identifiants de connexion :</strong><br>";
echo "Email : <b>$email</b><br>";
echo "Mot de passe : <b>Merilljean14</b><br>";
echo "<br><span style='color:red;'>Supprimez ce fichier immédiatement après utilisation !</span>";