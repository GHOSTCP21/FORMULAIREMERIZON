<?php
require_once 'config.php';

// Déconnexion
if (isset($_GET['logout'])) { session_destroy(); header('Location: admin.php'); exit; }

// Connexion
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    $login_error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        if (empty($email) || empty($password)) {
            $login_error = 'Veuillez remplir tous les champs.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();
            if (!$admin) $login_error = 'Aucun compte trouvé.';
            elseif ($admin['status'] !== 'active') $login_error = 'Compte suspendu ou en attente.';
            elseif (!password_verify($password, $admin['password'])) $login_error = 'Mot de passe incorrect.';
            else {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_id'] = $admin['id'];
                header('Location: admin.php');
                exit;
            }
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Connexion Admin - MERIZON-HAITI</title>
        <link rel="stylesheet" href="style.css?v=5">
    </head>
    <body>
        <div class="bg-image"></div>
        <div class="glass-container admin-login" style="max-width:400px;">
            <h2>Connexion Administrateur</h2>
            <?php if ($login_error): ?><div class="error-msg"><?= $login_error ?></div><?php endif; ?>
            <form method="post">
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Mot de passe</label><input type="password" name="password" required></div>
                <button type="submit" name="login" class="btn-submit">Se connecter</button>
            </form>
            <p style="margin-top:1rem;"><a href="register.php">Créer un compte</a> | <a href="index.php">← Site</a></p>
        </div>
    </body>
    </html>
    <?php exit;
}

// ---- DASHBOARD ----
$where = "1=1"; $params = [];
if (!empty($_GET['search'])) {
    $s = '%'.$_GET['search'].'%';
    $where .= " AND (r.nom_prenom LIKE ? OR r.telephone LIKE ? OR r.email LIKE ?)";
    $params = array_merge($params, [$s,$s,$s]);
}
if (!empty($_GET['service'])) { $where .= " AND r.service_id = ?"; $params[] = intval($_GET['service']); }
if (!empty($_GET['statut'])) { $where .= " AND r.statut = ?"; $params[] = $_GET['statut']; }
if (!empty($_GET['date'])) { $where .= " AND r.date_rdv = ?"; $params[] = $_GET['date']; }

$query = "SELECT r.*, s.nom as service_nom FROM rendezvous r JOIN services s ON r.service_id = s.id WHERE $where ORDER BY r.date_creation DESC";
$stmt = $pdo->prepare($query); $stmt->execute($params);
$rdvs = $stmt->fetchAll();

$services = $pdo->query("SELECT * FROM services")->fetchAll();
$pendingUsers = $pdo->query("SELECT * FROM admins WHERE status = 'pending'")->fetchAll();
$activeUsers = $pdo->query("SELECT * FROM admins WHERE status IN ('active','suspended')")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - MERIZON-HAITI</title>
    <link rel="stylesheet" href="style.css?v=5">
</head>
<body>
    <div class="bg-image"></div>
    <div class="admin-panel glass-container" style="max-width:1100px;">
        <div class="admin-header">
            <h1>Gestion des Rendez-vous</h1>
            <div>
                <a href="admin_actions.php?action=download_backup" class="btn-save" title="Télécharger la sauvegarde du jour">💾 Backup</a>
                <span>Connecté : <?= htmlspecialchars($_SESSION['admin_email']) ?></span>
                <a href="admin.php?logout=1" class="btn-logout">Déconnexion</a>
                <a href="index.php" class="btn-back">← Site</a>
            </div>
        </div>

        <!-- Filtres -->
        <form method="get" class="filtres">
            <input type="text" name="search" placeholder="Recherche (nom, tél, email)" value="<?= htmlspecialchars($_GET['search']??'') ?>">
            <select name="service">
                <option value="">Tous les services</option>
                <?php foreach ($services as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (($_GET['service']??'')==$s['id'])?'selected':'' ?>><?= htmlspecialchars($s['nom']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="statut">
                <option value="">Tous les statuts</option>
                <option value="en_attente" <?= (($_GET['statut']??'')=='en_attente')?'selected':'' ?>>En attente</option>
                <option value="accepte" <?= (($_GET['statut']??'')=='accepte')?'selected':'' ?>>Accepté</option>
                <option value="refuse" <?= (($_GET['statut']??'')=='refuse')?'selected':'' ?>>Refusé</option>
            </select>
            <input type="date" name="date" value="<?= htmlspecialchars($_GET['date']??'') ?>">
            <button type="submit" class="btn-filter">Filtrer</button>
        </form>

        <!-- Gestion des administrateurs -->
        <h2>Administrateurs</h2>
        <?php if (count($pendingUsers)): ?>
        <h3>En attente d'approbation</h3>
        <table class="user-table">
            <tr><th>Email</th><th>Date</th><th>Actions</th></tr>
            <?php foreach ($pendingUsers as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= $u['created_at'] ?></td>
                <td>
                    <a href="admin_actions.php?action=approve_user&id=<?= $u['id'] ?>" class="icon-btn approve" title="Approuver">✅</a>
                    <a href="admin_actions.php?action=delete_user&id=<?= $u['id'] ?>" class="icon-btn delete" title="Supprimer" onclick="return confirm('Supprimer cet utilisateur ?')">🗑️</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>

        <h3>Actifs / Suspendus</h3>
        <table class="user-table">
            <tr><th>Email</th><th>Rôle</th><th>Statut</th><th>Date</th><th>Actions</th></tr>
            <?php foreach ($activeUsers as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= $u['role'] ?></td>
                <td><?= $u['status'] === 'active' ? '✅ Actif' : '⏸️ Suspendu' ?></td>
                <td><?= $u['created_at'] ?></td>
                <td>
                    <button onclick="openEditAdminModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['email']) ?>', '<?= $u['role'] ?>')" class="icon-btn edit" title="Modifier">✏️</button>
                    <?php if ($u['status'] === 'active'): ?>
                        <a href="admin_actions.php?action=suspend_user&id=<?= $u['id'] ?>" class="icon-btn suspend" title="Suspendre">⏸️</a>
                    <?php else: ?>
                        <a href="admin_actions.php?action=activate_user&id=<?= $u['id'] ?>" class="icon-btn activate" title="Réactiver">▶️</a>
                    <?php endif; ?>
                    <a href="admin_actions.php?action=delete_user&id=<?= $u['id'] ?>" class="icon-btn delete" title="Supprimer" onclick="return confirm('Supprimer définitivement ?')">🗑️</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <!-- Rendez-vous -->
        <h2 style="margin-top:2rem;">Rendez-vous</h2>
        <div class="rdv-list">
            <?php foreach ($rdvs as $rdv): ?>
                <div class="rdv-card <?= $rdv['statut'] ?>">
                    <div class="rdv-info">
                        <strong><?= htmlspecialchars($rdv['nom_prenom']) ?></strong>
                        <span><?= htmlspecialchars($rdv['service_nom']) ?></span>
                        <span><?= $rdv['date_rdv'] ?> à <?= $rdv['heure_rdv'] ?></span>
                        <span>Tél : <?= htmlspecialchars($rdv['telephone']) ?></span>
                        <span>Email : <?= htmlspecialchars($rdv['email']) ?></span>
                        <?php if ($rdv['service_id']==1): ?>
                            <span>Zone : <?= htmlspecialchars($rdv['zone_implementation']) ?></span>
                        <?php else: ?>
                            <span>Univ. : <?= htmlspecialchars($rdv['universite']) ?>, Fac. : <?= htmlspecialchars($rdv['faculte']) ?>, Niv. : <?= htmlspecialchars($rdv['niveau_etude']) ?></span>
                        <?php endif; ?>
                        <span>Paiement : <?= htmlspecialchars($rdv['methode_paiement']) ?> - <?= htmlspecialchars($rdv['nom_payeur']) ?></span>
                    </div>
                    <div class="rdv-actions-icons">
                        <button class="icon-btn preview" onclick="openPreviewModal(<?= $rdv['id'] ?>)" title="Prévisualiser">👁️</button>
                        <?php if ($rdv['statut'] == 'en_attente'): ?>
                            <button class="icon-btn accept" onclick="openActionModal(<?= $rdv['id'] ?>,'accepte')" title="Accepter">✅</button>
                            <button class="icon-btn refuse" onclick="openActionModal(<?= $rdv['id'] ?>,'refuse')" title="Refuser">❌</button>
                        <?php else: ?>
                            <span class="statut-badge <?= $rdv['statut'] ?>"><?= ucfirst($rdv['statut']) ?></span>
                        <?php endif; ?>
                        <button class="icon-btn delete" onclick="confirmDelete(<?= $rdv['id'] ?>)" title="Supprimer">🗑️</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modals existantes (action, preview, edit admin) -->
    <div id="actionModal" class="modal">
        <div class="modal-content glass-container">
            <h3 id="modalTitle"></h3>
            <form method="post" action="admin_actions.php">
                <input type="hidden" name="rdv_id" id="modalRdvId">
                <input type="hidden" name="action" id="modalAction">
                <div class="form-group">
                    <label>Notification</label>
                    <select name="notification_method">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="email">Email</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" rows="6"></textarea>
                </div>
                <div class="modal-buttons">
                    <button type="submit" class="btn-submit">Envoyer</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('actionModal')">Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <div id="previewModal" class="modal">
        <div class="modal-content glass-container" style="max-width:600px;">
            <h3>Détails du rendez-vous</h3>
            <div id="previewContent" style="text-align:left; max-height:60vh; overflow-y:auto;"></div>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('previewModal')">Fermer</button>
            </div>
        </div>
    </div>

    <div id="editAdminModal" class="modal">
        <div class="modal-content glass-container" style="max-width:500px;">
            <h3>Modifier l'administrateur</h3>
            <form method="post" action="admin_actions.php">
                <input type="hidden" name="edit_admin_id" id="editAdminId">
                <div class="form-group"><label>Email</label><input type="email" name="email" id="editAdminEmail" required></div>
                <div class="form-group"><label>Nouveau mot de passe (laisser vide pour ne pas changer)</label><input type="password" name="password"></div>
                <div class="form-group"><label>Rôle</label><select name="role" id="editAdminRole"><option value="admin">Admin</option><option value="superadmin">Super Admin</option></select></div>
                <div class="modal-buttons">
                    <button type="submit" name="edit_admin" class="btn-submit">Enregistrer</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('editAdminModal')">Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal confirmation suppression -->
    <div id="deleteModal" class="modal">
        <div class="modal-content glass-container" style="max-width:450px;">
            <h3>Confirmer la suppression</h3>
            <p>Voulez-vous sauvegarder ce formulaire avant de le supprimer ?</p>
            <div class="modal-buttons" style="justify-content:center; gap:15px; flex-wrap:wrap;">
                <button class="btn-submit" onclick="downloadAndDelete()">💾 Télécharger et supprimer</button>
                <button class="btn-cancel" onclick="deleteWithoutBackup()">🗑️ Supprimer sans sauvegarder</button>
                <button class="btn-cancel" onclick="closeModal('deleteModal')">Annuler</button>
            </div>
        </div>
    </div>

    <?php if (isset($_SESSION['notification_lien'])): ?>
    <script>window.open('<?= $_SESSION['notification_lien'] ?>', '_blank');</script>
    <?php unset($_SESSION['notification_lien']); endif; ?>
    <script src="script.js?v=5"></script>
</body>
</html>