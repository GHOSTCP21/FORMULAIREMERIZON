<?php
require_once 'config.php';
require_once 'lib/PHPMailer/src/PHPMailer.php';
require_once 'lib/PHPMailer/src/SMTP.php';
require_once 'lib/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['admin_logged_in'])) { header('Location: admin.php'); exit; }

// ---------- Fonction d'envoi d'email ----------
function envoyerEmail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_USER, 'MERIZON-HAITI');
        $mail->addAddress($to);

        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Optionnel : loguer l'erreur
        return false;
    }
}

// --- Téléchargement de l'archive quotidienne (ZIP / tar.gz / txt) ---
if (isset($_GET['action']) && $_GET['action'] === 'download_backup') {
    $dateDir = date('d-m-Y');
    $dir = BACKUP_DIR . $dateDir . '/';
    if (!is_dir($dir) || count(glob($dir . '*.txt')) === 0) {
        sauvegarderTousLesRendezVous();
    }
    $files = glob($dir . '*.txt');
    if (empty($files)) die("Aucun fichier à sauvegarder.");
    if (class_exists('ZipArchive')) {
        $zipFileName = 'backup_merizon_' . date('d-m-Y_H-i-s') . '.zip';
        $zipPath = sys_get_temp_dir() . '/' . $zipFileName;
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($files as $file) $zip->addFile($file, basename($file));
            $zip->close();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipFileName . '"');
            header('Content-Length: ' . filesize($zipPath));
            readfile($zipPath);
            unlink($zipPath);
            exit;
        }
    } elseif (class_exists('PharData')) {
        $tarFileName = 'backup_merizon_' . date('d-m-Y_H-i-s') . '.tar';
        $tarPath = sys_get_temp_dir() . '/' . $tarFileName;
        try {
            $phar = new PharData($tarPath);
            foreach ($files as $file) $phar->addFile($file, basename($file));
            $phar->compress(Phar::GZ);
            $finalPath = $tarPath . '.gz';
            $downloadName = $tarFileName . '.gz';
            if (file_exists($finalPath)) {
                unlink($tarPath);
                header('Content-Type: application/gzip');
                header('Content-Disposition: attachment; filename="' . $downloadName . '"');
                header('Content-Length: ' . filesize($finalPath));
                readfile($finalPath);
                unlink($finalPath);
                exit;
            }
        } catch (Exception $e) {}
    }
    // Fallback texte
    $content = '';
    foreach ($files as $file) $content .= file_get_contents($file) . "\n\n";
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="backup_merizon_' . date('d-m-Y_H-i-s') . '.txt"');
    echo $content;
    exit;
}

// --- Téléchargement d'un seul formulaire (JSON) ---
if (isset($_GET['action']) && $_GET['action'] === 'download_single' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT r.*, s.nom as service_nom FROM rendezvous r JOIN services s ON r.service_id = s.id WHERE r.id = ?");
    $stmt->execute([$id]);
    $rdv = $stmt->fetch();
    if ($rdv) {
        $contenu  = "=== Rendez-vous MERIZON-HAITI ===\n";
        $contenu .= "ID : " . $rdv['id'] . "\n";
        $contenu .= "Service : " . $rdv['service_nom'] . "\n";
        $contenu .= "Nom : " . $rdv['nom_prenom'] . "\n";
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
        $contenu .= "Paiement : " . $rdv['methode_paiement'] . " - Payeur : " . $rdv['nom_payeur'] . " (" . $rdv['telephone_payeur'] . ")\n";
        if (!empty($rdv['capture_transaction'])) $contenu .= "Capture : " . $rdv['capture_transaction'] . "\n";
        if (!empty($rdv['transcode'])) $contenu .= "Transcode : " . $rdv['transcode'] . "\n";
        $contenu .= "Statut : " . $rdv['statut'] . "\n";
        $contenu .= "Date création : " . $rdv['date_creation'] . "\n";
        $filename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rdv['nom_prenom']) . '.txt';
        header('Content-Type: application/json');
        echo json_encode(['filename' => $filename, 'content' => $contenu]);
        exit;
    }
    http_response_code(404);
    exit;
}

// --- Suppression d'un RDV (avec ou sans sauvegarde) ---
if (isset($_GET['action']) && $_GET['action'] === 'delete_rdv' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if (!isset($_GET['skip_backup']) || $_GET['skip_backup'] != '1') {
        $stmt = $pdo->prepare("SELECT r.*, s.nom as service_nom FROM rendezvous r JOIN services s ON r.service_id = s.id WHERE r.id = ?");
        $stmt->execute([$id]);
        $rdv = $stmt->fetch();
        if ($rdv) sauvegarderRendezVous($rdv);
    }
    $pdo->prepare("DELETE FROM rendezvous WHERE id = ?")->execute([$id]);
    header('Location: admin.php?msg=deleted');
    exit;
}

// --- Acceptation / Refus d'un RDV (avec envoi email ou WhatsApp) ---
if (isset($_POST['rdv_id'], $_POST['action'])) {
    $rdv_id = intval($_POST['rdv_id']);
    $action = $_POST['action'];
    $notif = $_POST['notification_method'] ?? 'whatsapp';
    $message = trim($_POST['message'] ?? '');

    $stmt = $pdo->prepare("UPDATE rendezvous SET statut = ? WHERE id = ?");
    $stmt->execute([$action, $rdv_id]);
    $rdv = $pdo->query("SELECT * FROM rendezvous WHERE id = $rdv_id")->fetch();

    if ($rdv) {
        if ($notif === 'whatsapp') {
            $tel = preg_replace('/[^0-9]/', '', $rdv['telephone']);
            $_SESSION['notification_lien'] = "https://wa.me/{$tel}?text=" . urlencode($message);
        } else {
            // Envoi par email via PHPMailer
            $subject = "MERIZON-HAITI - Votre rendez-vous";
            envoyerEmail($rdv['email'], $subject, $message);
        }
        $pdo->prepare("UPDATE rendezvous SET notification_envoyee = 1 WHERE id = ?")->execute([$rdv_id]);
    }
    header('Location: admin.php?msg=rdv_ok');
    exit;
}

// --- Gestion des administrateurs ---
if (isset($_GET['action']) && isset($_GET['id']) && !in_array($_GET['action'], ['delete_rdv','download_backup','download_single'])) {
    $id = intval($_GET['id']);
    switch ($_GET['action']) {
        case 'approve_user': $pdo->prepare("UPDATE admins SET status = 'active' WHERE id = ?")->execute([$id]); break;
        case 'delete_user': $pdo->prepare("DELETE FROM admins WHERE id = ?")->execute([$id]); break;
        case 'suspend_user': $pdo->prepare("UPDATE admins SET status = 'suspended' WHERE id = ?")->execute([$id]); break;
        case 'activate_user': $pdo->prepare("UPDATE admins SET status = 'active' WHERE id = ?")->execute([$id]); break;
    }
    header('Location: admin.php?msg=user_ok');
    exit;
}

// Modification administrateur
if (isset($_POST['edit_admin'])) {
    $id = intval($_POST['edit_admin_id']);
    $email = trim($_POST['email']);
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
    $role = $_POST['role'];
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetchColumn() > 0) die("Cet email est déjà utilisé.");
    if ($password) {
        $pdo->prepare("UPDATE admins SET email = ?, password = ?, role = ? WHERE id = ?")->execute([$email, $password, $role, $id]);
    } else {
        $pdo->prepare("UPDATE admins SET email = ?, role = ? WHERE id = ?")->execute([$email, $role, $id]);
    }
    header('Location: admin.php?msg=admin_updated');
    exit;
}

// Détails RDV pour prévisualisation (AJAX)
if (isset($_GET['get_rdv_details'])) {
    $id = intval($_GET['get_rdv_details']);
    $rdv = $pdo->query("SELECT r.*, s.nom as service_nom FROM rendezvous r JOIN services s ON r.service_id = s.id WHERE r.id = $id")->fetch();
    if ($rdv) {
        header('Content-Type: application/json');
        echo json_encode($rdv);
    } else http_response_code(404);
    exit;
}