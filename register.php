<?php
require_once 'config.php';
$error = $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (empty($email) || empty($password) || $password !== $confirm) {
        $error = 'Tous les champs sont obligatoires et les mots de passe doivent correspondre.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide.';
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Cet email est déjà utilisé.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO admins (email, password) VALUES (?, ?)")->execute([$email, $hashed]);
            $success = 'Compte créé. Un administrateur doit l\'approuver avant connexion.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Admin - MERIZON-HAITI</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <div class="bg-image"></div>
    <div class="glass-container" style="max-width:400px;">
        <h2>Créer un compte administrateur</h2>
        <?php if ($error): ?><div class="error-msg"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success-msg"><?= $success ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Mot de passe</label><input type="password" name="password" required></div>
            <div class="form-group"><label>Confirmer le mot de passe</label><input type="password" name="confirm_password" required></div>
            <button type="submit" class="btn-submit">S'inscrire</button>
        </form>
        <p style="margin-top:1rem;"><a href="admin.php">← Retour à la connexion</a></p>
    </div>
</body>
</html>