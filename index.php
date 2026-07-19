<?php
require_once 'config.php';
$services = $pdo->query("SELECT * FROM services")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MERIZON-HAITI - Prise de Rendez-vous</title>
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body>
    <div class="bg-image"></div>
    <div class="glass-container" id="mainContainer">
        <img src="assets/logo.png?v=2" alt="MERIZON-HAITI" class="logo" id="logo">
        <div class="steps-indicator" id="stepsIndicator">
            <span class="step active" data-step="1">1</span>
            <span class="step" data-step="2">2</span>
            <span class="step" data-step="3">3</span>
            <span class="step" data-step="4">4</span>
            <span class="step" data-step="5">5</span>
        </div>

        <form id="mainForm" enctype="multipart/form-data" method="post" action="traitement.php">
            <!-- Étape 1 -->
            <div class="form-step active" data-step="1">
                <h2>Choisissez votre service</h2>
                <div class="form-group service-selector">
                    <select name="service_id" id="serviceSelect" required>
                        <option value="">-- Sélectionnez --</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn-next" onclick="validateStep1()">Suivant</button>
                </div>
            </div>

            <!-- Étape 2 -->
            <div class="form-step" data-step="2">
                <div id="dynamicFields"></div>
                <div class="btn-container">
                    <button type="button" class="btn-prev" onclick="prevStep()">Précédent</button>
                    <button type="button" class="btn-next" onclick="validateStep2()">Suivant</button>
                </div>
            </div>

            <!-- Étape 3 : Calendrier centré -->
            <div class="form-step" data-step="3">
                <h2>Choisissez votre rendez-vous</h2>
                <div class="form-group calendar-container">
                    <label>Date</label>
                    <div id="dateDisplay">Sélectionnez une date</div>
                    <div class="calendar-popup" id="calendarPopup">
                        <div class="calendar-header">
                            <button type="button" id="prevMonth">←</button>
                            <span id="monthYear"></span>
                            <button type="button" id="nextMonth">→</button>
                        </div>
                        <div class="calendar-grid" id="calendarDays"></div>
                    </div>
                    <input type="hidden" name="date_rdv" id="date_rdv">
                </div>
                <div class="form-group">
                    <label for="heure_rdv">Heure</label>
                    <select id="heure_rdv" name="heure_rdv" required disabled>
                        <option value="">-- Sélectionnez d'abord une date --</option>
                    </select>
                </div>
                <div class="btn-container">
                    <button type="button" class="btn-prev" onclick="prevStep()">Précédent</button>
                    <button type="button" class="btn-next" onclick="validateStep3()">Suivant</button>
                </div>
            </div>

            <!-- Étape 4 : Paiement -->
            <div class="form-step" data-step="4">
                <h2>Informations de paiement</h2>
                <div class="form-group">
                    <label>Méthode de paiement</label>
                    <select name="methode_paiement" id="methode_paiement" required>
                        <option value="">-- Choisissez --</option>
                        <option value="Natcash">Natcash</option>
                        <option value="Moncash">Moncash</option>
                    </select>
                </div>
                <div id="paymentDetails" class="payment-info"></div>
                <div class="form-group">
                    <label for="nom_payeur">Nom & Prénom (payeur)</label>
                    <input type="text" id="nom_payeur" name="nom_payeur" required>
                </div>
                <div class="form-group">
                    <label for="telephone_payeur">Numéro de téléphone (payeur)</label>
                    <input type="text" id="telephone_payeur" name="telephone_payeur" required>
                </div>
                <div class="form-group">
                    <label>Preuve de transaction</label>
                    <p class="small">Téléversez une capture d'écran OU entrez le transcode.</p>
                    <input type="file" name="capture_transaction" id="capture_transaction" accept="image/*">
                    <input type="text" name="transcode" id="transcode" placeholder="Ou entrez le transcode">
                </div>
                <div class="btn-container">
                    <button type="button" class="btn-prev" onclick="prevStep()">Précédent</button>
                    <button type="button" class="btn-next" onclick="validateStep4()">Suivant</button>
                </div>
            </div>

            <!-- Étape 5 : Récapitulatif -->
            <div class="form-step" data-step="5">
                <h2>Récapitulatif</h2>
                <div id="recapContent"></div>
                <div class="btn-container">
                    <button type="button" class="btn-prev" onclick="prevStep()">Précédent</button>
                    <button type="submit" name="final_submit" class="btn-submit">Envoyer</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Icône admin flottante -->
    <a href="admin.php" class="admin-icon" title="Administration">⚙️</a>

    <script src="script.js?v=2"></script>
</body>
</html>