<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="vehicle-booking-form-container">
    <form id="vehicle-booking-form" method="post" action="">
        <?php wp_nonce_field('vb_search_nonce', 'vb_nonce'); ?>

        <div class="form-row-perso">
            <div class="form-group-perso">
                <label for="start_location">Point de départ</label>
                <select name="start_location" id="start_location" required>
                    <option value="Mairie de Blois">Mairie de Blois</option>
                    <option value="Château de Blois">Château de Blois</option>
                    <option value="Gare de Blois">Gare de Blois</option>
                    <option value="Centre-ville de Blois">Centre-ville de Blois</option>
                </select>
            </div>
        </div>

        <div class="form-row-perso">
            <div class="form-group-perso half-width">
                <label for="start_date">Date de départ</label>
                <input type="date" id="start_date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group-perso half-width">
                <label for="start_time">Heure de départ</label>
                <select id="start_time" name="start_time" required></select>
            </div>
        </div>

        <div class="form-row-perso">
            <div class="form-group-perso half-width">
                <label for="end_date">Date de retour</label>
                <input type="date" id="end_date" name="end_date" required min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group-perso half-width">
                <label for="end_time">Heure de retour</label>
                <select id="end_time" name="end_time" required></select>
            </div>
        </div>

        <div class="form-row-perso">
            <div class="form-group-perso">
                <label for="return_agency">Agence de retour</label>
                <select name="return_agency" id="return_agency">
                    <option value="Blois">Blois (sans frais supplémentaires)</option>
                    <option value="Gare de Tours">Gare de Tours (+50€) *</option>
                    <option value="Gare de Orléans">Gare de Orléans (+50€) *</option>
                </select>
                <small>* Le retour dans une autre agence entraîne des frais supplémentaires de 50€</small>
            </div>
        </div>

        <div class="form-row-perso">
            <div class="form-group-perso">
                <label for="type_location">Type de location</label>
                <select name="type_location" id="type_location" required>
                    <option value="loisir">Loisir</option>
                    <option value="travail">Travail</option>
                    <option value="autre">Autre</option>
                </select>
            </div>
        </div>

        <div class="form-row-perso">
            <div class="checkbox-wrapper-19">
                <input type="checkbox" id="cbtest-19" name="over_25" value="1">
                <label for="cbtest-19" class="check-box"></label>
                <label for="cbtest-19">Le conducteur a 25 ans ou plus (évite les frais "jeune conducteur")</label>
            </div>
            <div class="checkbox-wrapper-19">
                <input type="checkbox" id="over-20" value="1">
                <label for="over-20" class="check-box"></label>
                <label for="over-20" id="over-20-text">Je certifie que le conducteur a au moins 20 ans et n'est plus en période probatoire (obligatoire pour réserver) *</label>
            </div>
        </div>

        <div class="form-row-perso margintop">
            <button type="submit" name="vb_submit_search" class="button button-primary">Rechercher un véhicule</button>
        </div>

    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Validation de base du formulaire
        const bookingForm = document.getElementById('vehicle-booking-form');
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');

        bookingForm.addEventListener('submit', function(e) {
            // Vérifier que la date de retour est après la date de départ
            const startDateValue = new Date(startDate.value + 'T' + document.getElementById('start_time').value);
            const endDateValue = new Date(endDate.value + 'T' + document.getElementById('end_time').value);

            if (endDateValue <= startDateValue) {
                e.preventDefault();
                alert('La date et l\'heure de retour doivent être après la date et l\'heure de départ.');
                return false;
            }

            if (!document.getElementById('over-20').checked) {
                e.preventDefault();
                document.getElementById('over-20-text').style.color = '#b63333';
                return false;
            }
        });

        // Configuration des dates min/max
        startDate.addEventListener('change', function() {
            endDate.min = startDate.value;
            if (new Date(endDate.value) < new Date(startDate.value)) {
                endDate.value = startDate.value;
            }
        });
    });

    function generateTimeOptions(selectId, selectedTime = null) {
        const select = document.getElementById(selectId);
        select.innerHTML = '';
        for (let hour = 8; hour < 19; hour++) {
            for (let min = 0; min < 60; min += 30) {
                const h = hour.toString().padStart(2, '0');
                const m = min.toString().padStart(2, '0');
                const time = `${h}:${m}`;
                const option = document.createElement('option');
                option.value = time;
                option.textContent = time;
                if (time === selectedTime) option.selected = true;
                select.appendChild(option);
            }
        }
        const lastOption = document.createElement('option');
        lastOption.value = '19:00';
        lastOption.textContent = '19:00';
        if ('19:00' === selectedTime) lastOption.selected = true;
        select.appendChild(lastOption);
    }

    generateTimeOptions('start_time');
    generateTimeOptions('end_time');
</script>