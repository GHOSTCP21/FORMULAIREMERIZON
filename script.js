// === Variables globales (client) ===
let currentStep = 1;
const totalSteps = 5;
let selectedDate = '';
let today = new Date(); today.setHours(0,0,0,0);

document.addEventListener('DOMContentLoaded', function() {
    // Formulaire client
    const serviceSelect = document.getElementById('serviceSelect');
    if (serviceSelect) serviceSelect.addEventListener('change', updateDynamicFields);
    initCalendar();
    const paiementSelect = document.getElementById('methode_paiement');
    if (paiementSelect) paiementSelect.addEventListener('change', updatePaymentInfo);
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('success') === '1') showSuccessMessage();
});

// ---------- Navigation entre étapes ----------
function nextStep() {
    if (currentStep < totalSteps) {
        document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.remove('active');
        document.querySelector(`.step[data-step="${currentStep}"]`).classList.remove('active');
        currentStep++;
        document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.add('active');
        document.querySelector(`.step[data-step="${currentStep}"]`).classList.add('active');
        if (currentStep === 5) generateRecap();
    }
}

function prevStep() {
    if (currentStep > 1) {
        document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.remove('active');
        document.querySelector(`.step[data-step="${currentStep}"]`).classList.remove('active');
        currentStep--;
        document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.add('active');
        document.querySelector(`.step[data-step="${currentStep}"]`).classList.add('active');
    }
}

// ---------- Étape 1 : validation du service ----------
function validateStep1() {
    const service = document.getElementById('serviceSelect').value;
    if (!service) {
        alert('Veuillez sélectionner un service.');
        return;
    }
    nextStep();
}

// ---------- Étape 2 : champs dynamiques ----------
function updateDynamicFields() {
    const serviceId = document.getElementById('serviceSelect').value;
    const container = document.getElementById('dynamicFields');
    let html = '<h2>Informations personnelles</h2>';
    html += `
        <div class="form-group"><label>Nom & Prénom</label><input type="text" name="nom_prenom" required></div>
        <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Numéro de téléphone (WhatsApp)</label><input type="text" name="telephone" required></div>
    `;
    if (serviceId === '1') {
        html += `<div class="form-group"><label>Zone d'implémentation du projet</label><input type="text" name="zone_implementation" required></div>`;
    } else if (serviceId === '2') {
        html += `
            <div class="form-group"><label>Université</label><input type="text" name="universite" required></div>
            <div class="form-group"><label>Faculté</label>
                <select name="faculte" required>
                    <option value="">-- Sélectionnez --</option>
                    <option>Science Juridique</option>
                    <option>Science Agronomie</option>
                    <option>Science Administrative</option>
                </select>
            </div>
            <div class="form-group"><label>Niveau d'étude (année)</label><input type="text" name="niveau_etude" required></div>
        `;
    }
    container.innerHTML = html;
}

function validateStep2() {
    const required = document.querySelectorAll('#dynamicFields [required]');
    for (let input of required) {
        if (!input.value.trim()) {
            alert('Veuillez remplir tous les champs obligatoires.');
            return;
        }
    }
    nextStep();
}

// ---------- Calendrier centré ----------
function initCalendar() {
    const dateDisplay = document.getElementById('dateDisplay');
    const popup = document.getElementById('calendarPopup');
    if (!dateDisplay || !popup) return;

    let overlay = document.querySelector('.calendar-overlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.className = 'calendar-overlay';
        document.body.appendChild(overlay);
    }

    let currentMonth = today.getMonth();
    let currentYear = today.getFullYear();
    const months = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

    function render() {
        document.getElementById('monthYear').textContent = `${months[currentMonth]} ${currentYear}`;
        const firstDay = new Date(currentYear, currentMonth, 1).getDay();
        const daysInMonth = new Date(currentYear, currentMonth+1, 0).getDate();
        let html = '';
        for (let i = 0; i < firstDay; i++) html += '<div></div>';
        for (let d = 1; d <= daysInMonth; d++) {
            const dateObj = new Date(currentYear, currentMonth, d);
            let cls = 'calendar-day';
            if (dateObj < today) cls += ' past';
            if (dateObj.getDay() === 0 || dateObj.getDay() === 6) cls += ' weekend';
            if (selectedDate === dateObj.toISOString().split('T')[0]) cls += ' selected';
            html += `<div class="${cls}" data-date="${dateObj.toISOString().split('T')[0]}">${d}</div>`;
        }
        document.getElementById('calendarDays').innerHTML = html;
        document.querySelectorAll('.calendar-day:not(.past)').forEach(day => {
            day.addEventListener('click', function() {
                selectedDate = this.dataset.date;
                dateDisplay.textContent = selectedDate;
                document.getElementById('date_rdv').value = selectedDate;
                close();
                loadCreneaux(selectedDate);
            });
        });
    }

    function open() { popup.classList.add('active'); overlay.classList.add('active'); render(); }
    function close() { popup.classList.remove('active'); overlay.classList.remove('active'); }

    dateDisplay.addEventListener('click', open);
    overlay.addEventListener('click', close);
    document.getElementById('prevMonth').addEventListener('click', (e) => {
        e.stopPropagation(); currentMonth--; if (currentMonth<0) { currentMonth=11; currentYear--; } render();
    });
    document.getElementById('nextMonth').addEventListener('click', (e) => {
        e.stopPropagation(); currentMonth++; if (currentMonth>11) { currentMonth=0; currentYear++; } render();
    });
    popup.addEventListener('click', e => e.stopPropagation());
    dateDisplay.textContent = 'Sélectionnez une date';
}

function loadCreneaux(date) {
    const select = document.getElementById('heure_rdv');
    if (!date) { select.disabled = true; select.innerHTML = '<option>-- Sélectionnez d\'abord une date --</option>'; return; }
    fetch(`verifier_creneau.php?date=${date}`)
        .then(r => r.json())
        .then(creneaux => {
            select.disabled = false;
            let opts = '<option value="">-- Choisissez une heure --</option>';
            creneaux.forEach(h => opts += `<option value="${h}">${h}</option>`);
            select.innerHTML = opts;
        });
}

function validateStep3() {
    if (!selectedDate || !document.getElementById('heure_rdv').value) { alert('Choisissez une date et une heure.'); return; }
    fetch(`verifier_creneau.php?date=${selectedDate}&heure=${document.getElementById('heure_rdv').value}`)
        .then(r => r.json())
        .then(data => { if (data.libre) nextStep(); else { alert('Créneau déjà réservé.'); loadCreneaux(selectedDate); } });
}

// ---------- Paiement ----------
function updatePaymentInfo() {
    const m = document.getElementById('methode_paiement').value;
    const div = document.getElementById('paymentDetails');
    div.innerHTML = (m === 'Natcash') ?
        '<p>Envoyez à :<br><strong>MERIZON HAITI</strong><br>Natcash : <strong>+509 12345678</strong></p>' :
        (m === 'Moncash') ? '<p>Envoyez à :<br><strong>MERIZON HAITI</strong><br>Moncash : <strong>+509 98765432</strong></p>' : '';
}

function validateStep4() {
    const methode = document.getElementById('methode_paiement').value;
    if (!methode || !document.getElementById('nom_payeur').value || !document.getElementById('telephone_payeur').value) { alert('Remplissez tous les champs.'); return; }
    if (!document.getElementById('capture_transaction').files.length && !document.getElementById('transcode').value) { alert('Fournissez une preuve.'); return; }
    nextStep();
}

// ---------- Récapitulatif ----------
function generateRecap() {
    const form = document.getElementById('mainForm');
    const fd = new FormData(form);
    let html = '<ul>';
    html += `<li><strong>Nom complet :</strong> ${fd.get('nom_prenom')||''}</li>`;
    html += `<li><strong>Email :</strong> ${fd.get('email')||''}</li>`;
    html += `<li><strong>Téléphone :</strong> ${fd.get('telephone')||''}</li>`;
    if (fd.get('service_id') === '1') {
        html += `<li><strong>Zone :</strong> ${fd.get('zone_implementation')||''}</li>`;
    } else if (fd.get('service_id') === '2') {
        html += `<li><strong>Université :</strong> ${fd.get('universite')||''}</li>`;
        html += `<li><strong>Faculté :</strong> ${fd.get('faculte')||''}</li>`;
        html += `<li><strong>Niveau :</strong> ${fd.get('niveau_etude')||''}</li>`;
    }
    html += `<li><strong>Date :</strong> ${selectedDate}</li>`;
    html += `<li><strong>Heure :</strong> ${document.getElementById('heure_rdv').value}</li>`;
    html += `<li><strong>Paiement :</strong> ${fd.get('methode_paiement')||''}</li>`;
    html += `<li><strong>Payeur :</strong> ${fd.get('nom_payeur')||''} (${fd.get('telephone_payeur')||''})</li>`;
    const capture = document.getElementById('capture_transaction').files[0];
    const transcode = document.getElementById('transcode').value;
    if (capture) html += `<li><strong>Preuve :</strong> Capture ${capture.name}</li>`;
    else if (transcode) html += `<li><strong>Preuve :</strong> Transcode ${transcode}</li>`;
    html += '</ul>';
    document.getElementById('recapContent').innerHTML = html;
}

// ---------- Message succès ----------
function showSuccessMessage() {
    document.querySelector('.glass-container').innerHTML = `
        <img src="assets/logo.png?v=2" alt="MERIZON-HAITI" class="logo">
        <div class="success-message">
            <h2>Formulaire envoyé avec succès</h2>
            <div class="letter">
                <p>Cher(e) client(e),</p>
                <p>Nous avons bien reçu votre demande de rendez-vous. Un membre de l'équipe MERIZON-HAITI examinera votre dossier et vous contactera dans les plus brefs délais pour confirmer ou ajuster votre créneau.</p>
                <p>Merci de votre confiance.</p>
                <p><strong>L'équipe MERIZON-HAITI</strong></p>
            </div>
            <p style="margin-top:1.5rem;"><a href="index.php" style="color:white;">Retour à l'accueil</a></p>
        </div>`;
}

// ---------- Fonctions admin ----------
function openActionModal(rdvId, action) {
    document.getElementById('modalRdvId').value = rdvId;
    document.getElementById('modalAction').value = action;
    document.getElementById('modalTitle').textContent = action === 'accepte' ? 'Accepter le rendez-vous' : 'Refuser le rendez-vous';
    document.querySelector('#actionModal textarea').value = action === 'accepte' ? 'Votre rendez-vous a été accepté.' : 'Votre rendez-vous a été refusé.';
    document.getElementById('actionModal').classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

function openPreviewModal(rdvId) {
    fetch('admin_actions.php?get_rdv_details=' + rdvId)
        .then(response => response.json())
        .then(data => {
            let html = `<p><strong>Service :</strong> ${data.service_nom}</p>`;
            html += `<p><strong>Nom :</strong> ${data.nom_prenom}</p>`;
            html += `<p><strong>Email :</strong> ${data.email}</p>`;
            html += `<p><strong>Téléphone :</strong> ${data.telephone}</p>`;
            if (data.service_id == 1) html += `<p><strong>Zone :</strong> ${data.zone_implementation}</p>`;
            else {
                html += `<p><strong>Université :</strong> ${data.universite}</p>`;
                html += `<p><strong>Faculté :</strong> ${data.faculte}</p>`;
                html += `<p><strong>Niveau :</strong> ${data.niveau_etude}</p>`;
            }
            html += `<p><strong>Date :</strong> ${data.date_rdv}</p>`;
            html += `<p><strong>Heure :</strong> ${data.heure_rdv}</p>`;
            html += `<p><strong>Paiement :</strong> ${data.methode_paiement}</p>`;
            html += `<p><strong>Payeur :</strong> ${data.nom_payeur} (${data.telephone_payeur})</p>`;
            if (data.capture_transaction) html += `<p><strong>Preuve :</strong> <a href="${data.capture_transaction}" target="_blank">Voir capture</a></p>`;
            else if (data.transcode) html += `<p><strong>Preuve :</strong> Transcode ${data.transcode}</p>`;
            document.getElementById('previewContent').innerHTML = html;
            document.getElementById('previewModal').classList.add('active');
        });
}

function openEditAdminModal(id, email, role) {
    document.getElementById('editAdminId').value = id;
    document.getElementById('editAdminEmail').value = email;
    document.getElementById('editAdminRole').value = role;
    document.getElementById('editAdminModal').classList.add('active');
}

// ---------- Suppression avec sauvegarde ou non ----------
let pendingDeleteId = null;

function confirmDelete(rdvId) {
    pendingDeleteId = rdvId;
    document.getElementById('deleteModal').classList.add('active');
}

function downloadAndDelete() {
    if (!pendingDeleteId) return;
    fetch('admin_actions.php?action=download_single&id=' + pendingDeleteId)
        .then(response => response.json())
        .then(data => {
            const blob = new Blob([data.content], { type: 'text/plain;charset=utf-8' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = data.filename;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            setTimeout(() => {
                window.location.href = 'admin_actions.php?action=delete_rdv&id=' + pendingDeleteId + '&skip_backup=1';
            }, 500);
        })
        .catch(() => alert('Erreur lors du téléchargement.'));
    closeModal('deleteModal');
}

function deleteWithoutBackup() {
    if (!pendingDeleteId) return;
    window.location.href = 'admin_actions.php?action=delete_rdv&id=' + pendingDeleteId + '&skip_backup=1';
    closeModal('deleteModal');
}

// Fermeture modale en cliquant en dehors
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('active');
    }
}