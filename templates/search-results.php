<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

// Récupérer les données de recherche de la session
if (!session_id()) {
    session_start();
}

$search_data = isset($_SESSION['vb_search_data']) ? $_SESSION['vb_search_data'] : null;

// Si pas de données, rediriger vers la page d'accueil
if (!$search_data) {
    wp_redirect(home_url());
    exit;
}

// Trouver les véhicules disponibles
$available_vehicles = vb_find_available_vehicles($search_data);

// Calculer la durée de location en jours
$start_date = new DateTime($search_data['start_datetime']);
$end_date = new DateTime($search_data['end_datetime']);
$interval = $start_date->diff($end_date);
$rental_days = $interval->days > 0 ? $interval->days : 1;

foreach ($available_vehicles as $index => $vehicle) {
    $available_vehicles[$index]->available_quantity = vb_get_vehicle_available_quantity(
        $vehicle->id,
        $search_data['start_datetime'],
        $search_data['end_datetime']
    );
}

$start_time = '';
$end_time = '';

if (isset($search_data['start_time']) && !empty($search_data['start_time'])) {
    $start_time = $search_data['start_time'];
} else if (isset($search_data['start_datetime'])) {
    $tmp_date = new DateTime($search_data['start_datetime']);
    $start_time = $tmp_date->format('H:i');
}

if (isset($search_data['end_time']) && !empty($search_data['end_time'])) {
    $end_time = $search_data['end_time'];
} else if (isset($search_data['end_datetime'])) {
    $tmp_date = new DateTime($search_data['end_datetime']);
    $end_time = $tmp_date->format('H:i');
}

?>

<div class="vehicle-search-results">
    <div class="search-criteria">
        <h2>Critères de recherche</h2>
        <form id="vehicle-search-form" method="post" action="">
            <?php wp_nonce_field('vb_search_nonce', 'vb_nonce'); ?>
            <div class="form-row-perso">
                <div class="form-group-perso half-width">
                    <label for="start_date">Date de départ</label>
                    <input type="date" id="start_date" name="start_date"
                           required min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo esc_attr($start_date->format('Y-m-d')); ?>">
                </div>
                <div class="form-group-perso half-width">
                    <label for="start_time">Heure de départ</label>
                    <select id="start_time" name="start_time" required></select>
                </div>

                <div class="form-group-perso half-width">
                    <label for="end_date">Date de retour</label>
                    <input type="date" id="end_date" name="end_date"
                           required min="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo esc_attr($end_date->format('Y-m-d')); ?>">
                </div>
                <div class="form-group-perso half-width">
                    <label for="end_time">Heure de retour</label>
                    <select id="end_time" name="end_time" required></select>
                </div>
            </div>

            <div class="form-row-perso">
                <div class="form-group-perso half-width">
                    <label for="start_location">Point de départ</label>
                    <select name="start_location" id="start_location" required>
                        <option value="Mairie de Blois" <?php selected($search_data['start_location'], 'Mairie de Blois'); ?>>Mairie de Blois</option>
                        <option value="Château de Blois" <?php selected($search_data['start_location'], 'Château de Blois'); ?>>Château de Blois</option>
                        <option value="Gare de Blois" <?php selected($search_data['start_location'], 'Gare de Blois'); ?>>Gare de Blois</option>
                        <option value="Centre-ville de Blois" <?php selected($search_data['start_location'], 'Centre-ville de Blois'); ?>>Centre-ville de Blois</option>
                    </select>
                </div>
                <div class="form-group-perso half-width">
                    <label for="return_agency">Agence de retour</label>
                    <select name="return_agency" id="return_agency">
                        <option value="Blois" <?php selected($search_data['return_agency'], 'Blois'); ?>>Blois (sans frais supplémentaires)</option>
                        <option value="Gare de Tours" <?php selected($search_data['return_agency'], 'Tours'); ?>>Gare de Tours (+50€) *</option>
                        <option value="Gare de Orléans" <?php selected($search_data['return_agency'], 'Orleans'); ?>>Gare de Orléans (+50€) *</option>
                    </select>
                </div>
                <div class="form-group-perso half-width">
                    <label for="type_location">Type de location</label>
                    <select name="type_location" id="type_location" required>
                        <option value="loisir" <?php selected($search_data['type_location'], 'loisir'); ?>>Loisir</option>
                        <option value="travail" <?php selected($search_data['type_location'], 'travail'); ?>>Travail</option>
                        <option value="autre" <?php selected($search_data['type_location'], 'autre'); ?>>Autre</option>
                    </select>
                </div>
                <div class="form-row-perso margintop">
                    <button type="submit" name="vb_submit_search" id="maj" class="button button-primary">Mettre à jour la recherche</button>
                </div>
            </div>
            <small>* Le retour dans une autre agence entraîne des frais supplémentaires de 50€</small>
        </form>
    </div>

    <?php if (empty($available_vehicles)) : ?>
        <div class="no-vehicles">
            <p>Aucun véhicule disponible pour cette période. Veuillez modifier votre recherche.</p>
        </div>
    <?php else : ?>
        <h2>Véhicules disponibles (<?php echo count($available_vehicles); ?>)</h2>

        <div class="vehicles-list">
            <?php foreach ($available_vehicles as $vehicle) : ?>
                <div class="vehicle-card">
                    <div class="vehicle-details">
                        <div class="vehicle-left">
                            <div class="vehicle-title">
                                <h1><?php echo esc_html($vehicle->name); ?></h1>
                                <p class="vehicle-category">Catégorie : <?php echo esc_html(ucfirst($vehicle->type)); ?></p>
                            </div>
                        </div>
                        <div class="vehicle-image">
                            <?php if (!empty($vehicle->image_id)) : ?>
                                <img src="<?php echo esc_url(wp_get_attachment_url($vehicle->image_id)); ?>" alt="<?php echo esc_attr($vehicle->name); ?>">
                            <?php else : ?>
                                <div class="no-image">Pas d'image disponible</div>
                            <?php endif; ?>
                        </div>

                        <div class="vehicle-info">
                            <div class="price-details">
                                <div class="price-included">
                                    <h2>LE PRIX INCLUT</h2>
                                    <ul>
                                        <li><img src="<?php echo esc_url(plugins_url('../assets/img/check.png', __FILE__)); ?>" alt="✓" class="checkimg"> Le véhicule pendant <?php echo $rental_days; ?> jour<?php echo $rental_days > 1 ? 's' : ''; ?></li>
                                        <li><img src="<?php echo esc_url(plugins_url('../assets/img/check.png', __FILE__)); ?>" alt="✓" class="checkimg"> La taxe locale</li>
                                        <li><img src="<?php echo esc_url(plugins_url('../assets/img/check.png', __FILE__)); ?>" alt="✓" class="checkimg"> Assurance responsabilité civile</li>
                                    </ul>
                                </div>

                                <div class="payment-options">
                                    <div class="payment-option">
                                        <h3>RÉSERVER CE VÉHICULE</h3>
                                        <div class="price"><?php echo number_format($vehicle->total_price, 2, ',', ' '); ?> €</div>
                                        <form method="post" action="<?php echo esc_url(get_permalink(get_option('vb_insurance_page'))); ?>" class="booking-form">
                                            <?php wp_nonce_field('vb_book_vehicle', 'vb_booking_nonce'); ?>
                                            <input type="hidden" name="action" value="vb_book_vehicle">
                                            <input type="hidden" name="vehicle_id" value="<?php echo esc_attr($vehicle->id); ?>">
                                            <input type="hidden" name="start_location" value="<?php echo esc_attr($search_data['start_location']); ?>">
                                            <input type="hidden" name="start_datetime" value="<?php echo esc_attr($search_data['start_datetime']); ?>">
                                            <input type="hidden" name="end_datetime" value="<?php echo esc_attr($search_data['end_datetime']); ?>">
                                            <input type="hidden" name="return_agency" value="<?php echo esc_attr($search_data['return_agency']); ?>">
                                            <input type="hidden" name="type_location" value="<?php echo esc_attr($search_data['type_location']); ?>">
                                            <input type="hidden" name="over_25" value="<?php echo esc_attr($search_data['over_25']); ?>">
                                            <input type="hidden" name="rental_days" value="<?php echo esc_attr($rental_days); ?>">
                                            <input type="hidden" name="total_price" value="<?php echo esc_attr($vehicle->total_price); ?>">
                                            <input type="hidden" name="payment_method" value="agency">
                                            <button type="submit" class="reserve-button">RÉSERVER</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="vehicle-options" id="vehicle-options-display">
                        <span class="options-label">Options :</span>

                        <div class="options-list">
<!--                            --><?php //if (!empty($vehicle->seats)) : ?>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/avatar.png', __FILE__)); ?>" alt="Sièges"> <?php echo esc_html($vehicle->seats); ?> Sièges
                                </div>
<!--                            --><?php //endif; ?>
<!--                            --><?php //if (!empty($vehicle->doors)) : ?>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/portiere.png', __FILE__)); ?>" alt="Portes"> <?php echo esc_html($vehicle->doors); ?> Portes
                                </div>
<!--                            --><?php //endif; ?>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/gear.png', __FILE__)); ?>" alt="Transmission"> <?php echo !empty($vehicle->transmission) ? esc_html($vehicle->transmission) : 'Manuelle'; ?>
                                </div>
                                <?php if (!empty($vehicle->air_conditioning) && $vehicle->air_conditioning == 1) : ?>
                                    <div class="option">
                                        <img src="<?php echo esc_url(plugins_url('../assets/img/snow.png', __FILE__)); ?>" alt="Climatisation"> Climatisation
                                    </div>
                                <?php else : ?>
                                    <div class="option">
                                        <img src="<?php echo esc_url(plugins_url('../assets/img/snow.png', __FILE__)); ?>" alt="Non climatisé"> Non climatisé
                                    </div>
                                <?php endif; ?>
<!--                            --><?php //if (!empty($vehicle->fuel_type)) : ?>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/fuel.png', __FILE__)); ?>" alt="Carburant"> <?php echo !empty($vehicle->fuel_type) ? esc_html($vehicle->fuel_type) : 'Essence'; ?>
                                </div>
<!--                            --><?php //endif; ?>
                        </div>

                        <div class="cancellation">
                            Annulation sans frais
                            <div class="info-tooltip">
                                <img src="<?php echo esc_url(plugins_url('../assets/img/info.png', __FILE__)); ?>" alt="Information" class="info-icon">
                                <div class="tooltip-content">
                                    <p>Il est possible d'annuler sans frais jusqu'à 48h avant la date prévue.<br>
                                    Si l'annulation se fait de 48h à 24h avant la date, un remboursement de 50% sera effectué.<br>
                                    En cas d'annulation moins de 24h avant la date prévue, aucun remboursement ne sera disponible.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Validation de base du formulaire
        const bookingForm = document.getElementById('vehicle-search-form');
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
        });

        // Configuration des dates min/max
        startDate.addEventListener('change', function() {
            endDate.min = startDate.value;
            if (new Date(endDate.value) < new Date(startDate.value)) {
                endDate.value = startDate.value;
            }
        });

        document.querySelectorAll('.info-tooltip').forEach(tooltip => {
            const icon = tooltip.querySelector('.info-icon');
            const content = tooltip.querySelector('.tooltip-content');

            // Fonction pour positionner le tooltip
            function positionTooltip() {
                const iconRect = icon.getBoundingClientRect();
                const tooltipWidth = 220;

                // Position au-dessus et décalé à gauche
                const top = iconRect.top - 10; // 10px au-dessus de l'icône
                const left = iconRect.right - tooltipWidth + 20; // Décalé à gauche, flèche à droite

                content.style.top = Math.max(10, top - content.offsetHeight) + 'px';
                content.style.left = Math.max(10, left) + 'px';
            }

            // Au hover (desktop)
            tooltip.addEventListener('mouseenter', positionTooltip);

            // Au clic (mobile)
            tooltip.addEventListener('click', function(e) {
                e.stopPropagation();

                // Fermer les autres tooltips
                document.querySelectorAll('.info-tooltip.active').forEach(other => {
                    if (other !== this) other.classList.remove('active');
                });

                // Toggle et positionner
                this.classList.toggle('active');
                if (this.classList.contains('active')) {
                    positionTooltip();
                }
            });
        });

        // Fermer au clic ailleurs
        document.addEventListener('click', function() {
            document.querySelectorAll('.info-tooltip.active').forEach(tooltip => {
                tooltip.classList.remove('active');
            });
        });

            // Repositionner au scroll/resize
        window.addEventListener('scroll', () => {
            document.querySelectorAll('.info-tooltip:hover, .info-tooltip.active').forEach(tooltip => {
                const icon = tooltip.querySelector('.info-icon');
                const content = tooltip.querySelector('.tooltip-content');
                const iconRect = icon.getBoundingClientRect();
                const tooltipWidth = 220;

                const top = iconRect.top - 10;
                const left = iconRect.right - tooltipWidth + 20;

                content.style.top = Math.max(10, top - content.offsetHeight) + 'px';
                content.style.left = Math.max(10, left) + 'px';
            });
        });
    });


    function generateTimeOptions(selectId, selectedTime = null) {
        const select = document.getElementById(selectId);
        select.innerHTML = '';
        let foundSelected = false;

        for (let hour = 8; hour < 19; hour++) {
            for (let min = 0; min < 60; min += 30) {
                const h = hour.toString().padStart(2, '0');
                const m = min.toString().padStart(2, '0');
                const time = `${h}:${m}`;
                const option = document.createElement('option');
                option.value = time;
                option.textContent = time;

                if (time === selectedTime) {
                    option.selected = true;
                    foundSelected = true;
                }

                select.appendChild(option);
            }
        }

        const lastOption = document.createElement('option');
        lastOption.value = '19:00';
        lastOption.textContent = '19:00';

        if ('19:00' === selectedTime) {
            lastOption.selected = true;
            foundSelected = true;
        }

        select.appendChild(lastOption);

        if (!foundSelected && select.options.length > 0) {
            select.options[0].selected = true;
        }
    }

    generateTimeOptions('start_time', "<?php echo esc_attr($start_date->format('H:i')); ?>");
    generateTimeOptions('end_time', "<?php echo esc_attr($end_date->format('H:i')); ?>");
</script>