<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['final_submit'])) { header('Location: index.php'); exit; }

$service_id = intval($_POST['service_id']);
$nom_prenom = trim($_POST['nom_prenom']);
$email = trim($_POST['email']);
$telephone = trim($_POST['telephone']);
$zone_implementation = trim($_POST['zone_implementation'] ?? '');
$universite = trim($_POST['universite'] ?? '');
$faculte = trim($_POST['faculte'] ?? '');
$niveau_etude = trim($_POST['niveau_etude'] ?? '');
$date_rdv = $_POST['date_rdv'];
$heure_rdv = $_POST['heure_rdv'];
$methode_paiement = $_POST['methode_paiement'];
$nom_payeur = trim($_POST['nom_payeur'] ?? '');
$telephone_payeur = trim($_POST['telephone_payeur'] ?? '');
$transcode = trim($_POST['transcode'] ?? '');

$capture_path = null;
if (isset($_FILES['capture_transaction']) && $_FILES['capture_transaction']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    $ext = pathinfo($_FILES['capture_transaction']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('capture_') . '.' . $ext;
    move_uploaded_file($_FILES['capture_transaction']['tmp_name'], $upload_dir . $filename);
    $capture_path = $upload_dir . $filename;
}

if (!estCreneauLibre($date_rdv, $heure_rdv)) { die("Créneau déjà réservé."); }

$stmt = $pdo->prepare("INSERT INTO rendezvous (service_id, nom_prenom, email, telephone, zone_implementation, universite, faculte, niveau_etude, date_rdv, heure_rdv, methode_paiement, nom_payeur, telephone_payeur, capture_transaction, transcode, statut) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'en_attente')");
$stmt->execute([$service_id, $nom_prenom, $email, $telephone, $zone_implementation, $universite, $faculte, $niveau_etude, $date_rdv, $heure_rdv, $methode_paiement, $nom_payeur, $telephone_payeur, $capture_path, $transcode]);

header('Location: index.php?success=1');
exit;