<?php
session_start();

// Connexion à la base de données
$host = 'sql104.infinityfree.com';
$dbname = 'if0_42449150_merizon_rdv';
$user = 'if0_42449150';
$pass = 'Merizon2026';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Dossier de sauvegarde
define('BACKUP_DIR', __DIR__ . '/backups/');

// Fonctions de créneaux
function getCreneauxReserves($date) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT heure_rdv FROM rendezvous WHERE date_rdv = ? AND statut != 'refuse'");
    $stmt->execute([$date]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function genererCreneaux($date) {
    $creneaux = [];
    $debut = strtotime('08:00');
    $fin = strtotime('17:00');
    $reserves = getCreneauxReserves($date);
    while ($debut <= $fin) {
        $heure = date('H:i', $debut);
        if (!in_array($heure, $reserves)) {
            $creneaux[] = $heure;
        }
        $debut += 1800;
    }
    return $creneaux;
}

function estCreneauLibre($date, $heure) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rendezvous WHERE date_rdv = ? AND heure_rdv = ? AND statut != 'refuse'");
    $stmt->execute([$date, $heure]);
    return $stmt->fetchColumn() == 0;
}

function isAdminActive($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT status FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    return $row && $row['status'] === 'active';
}

// --- Fonctions de sauvegarde ---
function sauvegarderRendezVous($rdv) {
    $dateDir = date('d-m-Y');
    $dir = BACKUP_DIR . $dateDir . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $nom = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rdv['nom_prenom']);
    $filename = $dir . $nom . '.txt';
    // Contenu complet
    $contenu  = "=== Rendez-vous MERIZON-HAITI ===\n";
    $contenu .= "ID : " . $rdv['id'] . "\n";
    $contenu .= "Service : " . $rdv['service_nom'] . "\n";
    $contenu .= "Nom & Prénom : " . $rdv['nom_prenom'] . "\n";
    $contenu .= "Email : " . $rdv['email'] . "\n";
    $contenu .= "Téléphone : " . $rdv['telephone'] . "\n";
    if (!empty($rdv['zone_implementation'])) $contenu .= "Zone : " . $rdv['zone_implementation'] . "\n";
    if (!empty($rdv['universite'])) {
        $contenu .= "Université : " . $rdv['universite'] . "\n";
        $contenu .= "Faculté : " . $rdv['faculte'] . "\n";
        $contenu .= "Niveau : " . $rdv['niveau_etude'] . "\n";
    }
    $contenu .= "Date RDV : " . $rdv['date_rdv'] . "\n";
    $contenu .= "Heure RDV : " . $rdv['heure_rdv'] . "\n";
    $contenu .= "Méthode paiement : " . $rdv['methode_paiement'] . "\n";
    $contenu .= "Payeur : " . $rdv['nom_payeur'] . " (" . $rdv['telephone_payeur'] . ")\n";
    if (!empty($rdv['capture_transaction'])) $contenu .= "Capture : " . $rdv['capture_transaction'] . "\n";
    if (!empty($rdv['transcode'])) $contenu .= "Transcode : " . $rdv['transcode'] . "\n";
    $contenu .= "Statut : " . $rdv['statut'] . "\n";
    $contenu .= "Date création : " . $rdv['date_creation'] . "\n";
    file_put_contents($filename, $contenu);
    return $filename;
}

function sauvegarderTousLesRendezVous() {
    global $pdo;
    $stmt = $pdo->query("SELECT r.*, s.nom as service_nom FROM rendezvous r JOIN services s ON r.service_id = s.id");
    $count = 0;
    while ($rdv = $stmt->fetch()) {
        sauvegarderRendezVous($rdv);
        $count++;
    }
    return $count;
}

// --- Configuration SMTP (Gmail) ---
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'merizonhaiti@gmail.com');
define('SMTP_PASS', 'txiuivwxfzntqsrh');
define('SMTP_SECURE', 'tls');
?>