<?php

if (!defined('ABSPATH')) {
    exit;
}

// Récupérer les données de session
if (!session_id()) {
    session_start();
}

// Traiter la sélection des options
if (isset($_POST['selected_options']) && isset($_POST['vb_options_nonce']) && wp_verify_nonce($_POST['vb_options_nonce'], 'vb_options_selection')) {
    $_SESSION['vb_selected_options'] = array_filter(explode(',', sanitize_text_field($_POST['selected_options'])));
}

// Récupérer toutes les données de la réservation
$selected_vehicle = isset($_SESSION['vb_selected_vehicle']) ? $_SESSION['vb_selected_vehicle'] : null;
$selected_insurance = isset($_SESSION['vb_selected_insurance']) ? $_SESSION['vb_selected_insurance'] : 'standard';
$selected_options = isset($_SESSION['vb_selected_options']) ? $_SESSION['vb_selected_options'] : [];

// Si pas de données, rediriger vers la page d'accueil
if (!$selected_vehicle) {
    wp_redirect(home_url());
    exit;
}

// Récupérer le véhicule sélectionné
$vehicle = vb_get_vehicle_by_id($selected_vehicle['vehicle_id']);
$rental_days = $selected_vehicle['rental_days'];
$vehicle_price = $selected_vehicle['total_price'];

// Récupérer l'assurance sélectionnée depuis la base de données
$insurance_data = vb_get_insurance_by_slug($selected_insurance);

// Calculer le prix de l'assurance
$insurance_price = 0;
$insurance_name = "Standard";

if ($insurance_data) {
    $insurance_price = $insurance_data->price_per_day * $rental_days;
    $insurance_name = $insurance_data->name;
}


// Formater les dates
$start_date = new DateTime($selected_vehicle['start_datetime']);
$end_date = new DateTime($selected_vehicle['end_datetime']);

// Avant le traitement des options à compteur
$options_price = 0;
$selected_options_details = [];


// Calculer le supplément jeune conducteur
$young_driver_supplement = 0;
$young_driver_details = null;

// Vérifier si la case "plus de 25 ans" n'était pas cochée dans le formulaire initial
// Cette information devrait être stockée dans la session depuis le formulaire de recherche
$over_25_confirmed = isset($_SESSION['vb_over_25']) ? $_SESSION['vb_over_25'] : false;

if (!$over_25_confirmed) {
    // Calculer le supplément : 25€ par jour, plafonné à 150€
    $daily_supplement = 25;
    $max_supplement = 150;
    $calculated_supplement = min($daily_supplement * $rental_days, $max_supplement);

    $young_driver_supplement = $calculated_supplement;
    $young_driver_details = [
        'name' => 'Supplément jeune conducteur (moins de 25 ans)',
        'description' => sprintf('25€/jour × %d jour(s), plafonné à 150€', $rental_days),
        'price' => $young_driver_supplement
    ];

    // Ajouter aux détails des options
    array_unshift($selected_options_details, $young_driver_details);
    $options_price += $young_driver_supplement;
}

// Définir les options disponibles (identique à booking-options.php)
$available_options = [
    'location' => [
        'emoji' => '🚗',
        'category' => 'Location & kilométrage',
        'options' => [
            'unlimited_km' => [
                'name' => 'Kilométrage illimité',
                'description' => 'Au lieu de 250 km inclus/jour, sinon 1 €/km supplémentaire',
                'price' => 20 * $rental_days,
                'per_day' => true
            ]
        ]
    ],
    'drivers' => [
        'emoji' => '👥',
        'category' => 'Conducteurs',
        'options' => [
            'additional_driver' => [
                'name' => 'Conducteur supplémentaire',
                'description' => 'Ajouter un conducteur supplémentaire à votre contrat',
                'price' => 15,
                'per_day' => false
            ]
        ]
    ],
    'children' => [
        'emoji' => '👶',
        'category' => 'Équipements enfants',
        'options' => [
            'baby_seat' => [
                'name' => 'Siège enfant',
                'description' => 'Siège adapté pour enfant de moins de 3 ans',
                'price' => 15,
                'per_day' => false
            ],
            'booster_seat' => [
                'name' => 'Réhausseur',
                'description' => 'Réhausseur pour enfant de 3 à 12 ans',
                'price' => 10,
                'per_day' => false
            ]
        ]
    ],
    'cross_border' => [
        'emoji' => '🌍',
        'category' => 'Conduite transfrontalière',
        'options' => [
            'cross_border' => [
                'name' => 'Supplément transfrontalier',
                'description' => 'Variable selon le pays',
                'price' => 40,
                'per_day' => false
            ]
        ]
    ],
    'delivery' => [
        'emoji' => '📍',
        'category' => 'Retrait / retour du véhicule',
        'options' => [
            'home_delivery' => [
                'name' => 'Livraison / restitution à domicile',
                'description' => 'Dans un rayon de 20 km de Blois',
                'price' => 35,
                'per_day' => false
            ],
            'off_hours' => [
                'name' => 'Livraison / restitution hors horaires',
                'description' => 'Avant 8h ou après 19h',
                'price' => 35,
                'per_day' => false
            ],
            'different_location' => [
                'name' => 'Retour dans un autre lieu',
                'description' => 'Dans un rayon de 20 km de Blois',
                'price' => 30,
                'per_day' => false
            ]
        ]
    ]
];

$options_quantities = isset($_SESSION['vb_options_quantities']) ? $_SESSION['vb_options_quantities'] : [];

// Ajouter les options à compteur dans selected_options_details
if (!empty($options_quantities)) {
    // Conducteur supplémentaire
    if (!empty($options_quantities['additional_driver']) && $options_quantities['additional_driver'] > 0) {
        $count = $options_quantities['additional_driver'];
        $price = 15 * $count;
        $selected_options_details[] = [
            'name' => 'Conducteur(s) supplémentaire(s)',
            'quantity' => $count,
            'price' => $price
        ];
        $options_price += $price;
    }

    // Siège enfant
    if (!empty($options_quantities['baby_seat']) && $options_quantities['baby_seat'] > 0) {
        $count = $options_quantities['baby_seat'];
        $price = 15 * $count;
        $selected_options_details[] = [
            'name' => 'Siège(s) enfant',
            'quantity' => $count,
            'price' => $price
        ];
        $options_price += $price;
    }

    // Réhausseur
    if (!empty($options_quantities['booster_seat']) && $options_quantities['booster_seat'] > 0) {
        $count = $options_quantities['booster_seat'];
        $price = 10 * $count;
        $selected_options_details[] = [
            'name' => 'Réhausseur(s)',
            'quantity' => $count,
            'price' => $price
        ];
        $options_price += $price;
    }
}

// Vérifier si le lieu de départ ou d'arrivée est différent de Blois
if (isset($selected_vehicle['return_agency']) && $selected_vehicle['return_agency'] !== 'Blois') {
    $options_price += 50;
    $selected_options_details[] = [
        'name' => 'Point de retour différent (' . esc_html($selected_vehicle['return_agency']) . ')',
        'price' => 50
    ];
}

if (isset($selected_vehicle['start_location']) && $selected_vehicle['start_location'] !== 'Mairie de Blois'
    && $selected_vehicle['start_location'] !== 'Château de Blois'
    && $selected_vehicle['start_location'] !== 'Gare de Blois'
    && $selected_vehicle['start_location'] !== 'Centre-ville de Blois') {
    $options_price += 50;
    $selected_options_details[] = [
        'name' => 'Point de départ différent (' . esc_html($selected_vehicle['start_location']) . ')',
        'price' => 50
    ];
}


// Calculer le prix des options sélectionnées
foreach ($selected_options as $option_id) {
    foreach ($available_options as $category) {
        if (isset($category['options'][$option_id])) {
            $option = $category['options'][$option_id];
            $options_price += $option['price'];
            $selected_options_details[] = [
                'name' => $option['name'],
                'price' => $option['price']
            ];
        }
    }
}

$total_price = $vehicle_price + $insurance_price + $options_price;

// Calculer le nombre de conducteurs supplémentaires
$additional_drivers_count = 0;
if (!empty($options_quantities['additional_driver'])) {
    $additional_drivers_count = intval($options_quantities['additional_driver']);
}
?>

<div class="booking-confirmation-container">
    <div class="booking-header">
        <h2>Votre Réservation</h2>
    </div>

    <div class="booking-grid">
        <!-- COLONNE 1: DATE ET LIEU -->
        <div class="booking-column date-location booking-column-1">
            <div class="column-header">
                <h3>Date et Lieu</h3>
            </div>
            <div class="column-content">
                <div class="date-time">
                    <div class="date"><?php echo date_i18n('d M Y', $start_date->getTimestamp()); ?></div>
                    <div class="time"><?php echo $start_date->format('H:i'); ?></div>
                </div>
                <div class="location-box">
                    <div><?php echo esc_html($selected_vehicle['start_location']); ?></div>
                </div>

                <div class="arrow-down">
                    <svg width="40" height="40" viewBox="0 0 40 40">
                        <path d="M20 5 L20 30 M10 20 L20 30 L30 20" stroke="#12B50C" stroke-width="3" fill="none"/>
                    </svg>
                </div>

                <div class="date-time">
                    <div class="date"><?php echo date_i18n('d M Y', $end_date->getTimestamp()); ?></div>
                    <div class="time"><?php echo $end_date->format('H:i'); ?></div>
                </div>
                <div class="location-box">
                    <div><?php echo esc_html($selected_vehicle['return_agency']); ?></div>
                </div>
            </div>
        </div>

        <!-- COLONNE 2: VÉHICULE -->
        <div class="booking-column vehicle booking-column-2">
            <div class="column-header">
                <h3>Véhicule</h3>
                <div class="price-badge"><?php echo number_format($vehicle_price, 0, ',', ' '); ?>€</div>
            </div>
            <div class="column-content">
                <div class="vehicle-name"><?php echo esc_html($vehicle->type); ?> : <?php echo esc_html($vehicle->name); ?></div>
                <div class="vehicle-image">
                    <?php if (!empty($vehicle->image_id)) : ?>
                        <img src="<?php echo esc_url(wp_get_attachment_url($vehicle->image_id)); ?>" alt="<?php echo esc_attr($vehicle->name); ?>">
                    <?php else : ?>
                        <div class="no-image">Pas d'image disponible</div>
                    <?php endif; ?>
                </div>
                <div class="vehicle-specs">
                    <?php
                    // Simuler les caractéristiques du véhicule - remplacer par les données réelles si disponibles
                    $specs = [
                        'Manuelle',
                        'Essence',
                        'Climatisation',
                        '5 Portes',
                        '5 Sièges'
                    ];
                    echo implode(' | ', array_map('esc_html', $specs));
                    ?>
                </div>
            </div>
        </div>

        <!-- COLONNE 3: ASSURANCE -->
        <div class="booking-column insurance booking-column-3">
            <div class="column-header">
                <h3>Assurance</h3>
                <div class="price-badge"><?php echo number_format($insurance_price, 0, ',', ' '); ?>€</div>
            </div>
            <div class="column-content">
                <div class="insurance-title">Forfait : <?php echo esc_html($insurance_name); ?></div>
                <?php
                $features = [];
                if ($insurance_data && $insurance_data->features) {
                    $features = explode("\n", $insurance_data->features);
                } else {
                    $features = ['Rachat total de franchise', 'Pas de franchise à payer en cas de sinistre ou de vol', 'Assistance dépannage incluse'];
                }
                ?>
                <ul class="insurance-features">
                    <?php foreach ($features as $feature): ?>
                        <?php if (trim($feature)): ?>
                            <li><?php echo esc_html(trim($feature)); ?></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- COLONNE 4: OPTIONS SUPPLÉMENTAIRES -->
        <div class="booking-column options booking-column-4">
            <div class="column-header">
                <h3>Options supplémentaires</h3>
                <div class="price-badge"><?php echo number_format($options_price, 0, ',', ' '); ?>€</div>
            </div>
            <div class="column-content">
                <ul class="options-list">
                    <?php foreach ($selected_options_details as $option) : ?>
                        <li>
                            <span class="option-bullet">•</span>
                            <?php if (isset($option['quantity'])) : ?>
                                <span class="option-name"><?php echo esc_html($option['quantity']); ?> <?php echo esc_html($option['name']); ?></span>
                            <?php else : ?>
                                <span class="option-name"><?php echo esc_html($option['name']); ?></span>
                            <?php endif; ?>
                            <?php if (isset($option['description'])) : ?>
                                <small style="display: block; color: #666; font-size: 11px;"><?php echo esc_html($option['description']); ?></small>
                            <?php endif; ?>
                            <span class="option-price"><?php echo number_format($option['price'], 0, ',', ' '); ?>€</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="booking-footer">
        <div class="total-price">
            <div class="total-label">TOTAL :</div>
            <div class="total-amount"><?php echo number_format($total_price, 2, ',', ' '); ?> €</div>
        </div>
    </div>

    <!-- FORMULAIRE D'INFORMATIONS CLIENT -->
    <div class="customer-info-section">
        <div class="section-header">
            <h3>Informations client</h3>
        </div>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" id="booking-form">
            <input type="hidden" name="action" value="vb_process_payment">
            <?php wp_nonce_field('vb_payment_process', 'vb_payment_nonce'); ?>

            <!-- INFORMATIONS PERSONNELLES -->
            <div class="form-section">
                <h4>Conducteur principal</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="main_first_name">Prénom *</label>
                        <input type="text" id="main_first_name" name="main_first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="main_last_name">Nom *</label>
                        <input type="text" id="main_last_name" name="main_last_name" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="main_email">Email *</label>
                        <input type="email" id="main_email" name="main_email" required>
                    </div>
                    <div class="form-group">
                        <label for="main_phone">Téléphone *</label>
                        <input type="tel" id="main_phone" name="main_phone" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group full-width">
                        <label for="main_address">Adresse complète *</label>
                        <textarea id="main_address" name="main_address" rows="3" required></textarea>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="main_birth_date">Date de naissance *</label>
                        <input type="date" id="main_birth_date" name="main_birth_date" required>
                    </div>
                    <div class="form-group">
                        <label for="main_license_date">Date d'obtention du permis *</label>
                        <input type="date" id="main_license_date" name="main_license_date" required>
                    </div>
                </div>
            </div>

            <!-- CONDUCTEURS SUPPLÉMENTAIRES -->
            <?php if ($additional_drivers_count > 0) : ?>
                <div class="form-section">
                    <h4>Conducteurs supplémentaires</h4>
                    <?php for ($i = 1; $i <= $additional_drivers_count; $i++) : ?>
                        <div class="additional-driver">
                            <h5>Conducteur <?php echo $i + 1; ?></h5>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_first_name">Prénom *</label>
                                    <input type="text" id="driver_<?php echo $i; ?>_first_name" name="driver_<?php echo $i; ?>_first_name" required>
                                </div>
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_last_name">Nom *</label>
                                    <input type="text" id="driver_<?php echo $i; ?>_last_name" name="driver_<?php echo $i; ?>_last_name" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_email">Email *</label>
                                    <input type="email" id="driver_<?php echo $i; ?>_email" name="driver_<?php echo $i; ?>_email" required>
                                </div>
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_phone">Téléphone *</label>
                                    <input type="tel" id="driver_<?php echo $i; ?>_phone" name="driver_<?php echo $i; ?>_phone" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_birth_date">Date de naissance *</label>
                                    <input type="date" id="driver_<?php echo $i; ?>_birth_date" name="driver_<?php echo $i; ?>_birth_date" required>
                                </div>
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_license_date">Date d'obtention du permis *</label>
                                    <input type="date" id="driver_<?php echo $i; ?>_license_date" name="driver_<?php echo $i; ?>_license_date" required>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <!-- DOCUMENTS REQUIS -->
            <div class="form-section">
                <h4>Documents requis</h4>
                <p class="documents-info">Tous les documents doivent être au format PDF ou image (JPG, PNG) et faire moins de 5 Mo chacun.</p>

                <!-- Documents pour le conducteur principal -->
                <div class="documents-group">
                    <h5>Conducteur principal</h5>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="main_id_card">Carte d'identité ou passeport *</label>
                            <input type="file" id="main_id_card" name="main_id_card" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="form-group">
                            <label for="main_license">Permis de conduire *</label>
                            <input type="file" id="main_license" name="main_license" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group full-width">
                            <label for="main_proof_address">Justificatif de domicile (moins de 3 mois) *</label>
                            <input type="file" id="main_proof_address" name="main_proof_address" accept=".pdf,.jpg,.jpeg,.png" required>
                            <small>Facture EDF, téléphone, eau, quittance de loyer, etc.</small>
                        </div>
                    </div>
                </div>

                <!-- Documents pour les conducteurs supplémentaires -->
                <?php if ($additional_drivers_count > 0) : ?>
                    <?php for ($i = 1; $i <= $additional_drivers_count; $i++) : ?>
                        <div class="documents-group">
                            <h5>Conducteur <?php echo $i + 1; ?></h5>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_id_card">Carte d'identité ou passeport *</label>
                                    <input type="file" id="driver_<?php echo $i; ?>_id_card" name="driver_<?php echo $i; ?>_id_card" accept=".pdf,.jpg,.jpeg,.png" required>
                                </div>
                                <div class="form-group">
                                    <label for="driver_<?php echo $i; ?>_license">Permis de conduire *</label>
                                    <input type="file" id="driver_<?php echo $i; ?>_license" name="driver_<?php echo $i; ?>_license" accept=".pdf,.jpg,.jpeg,.png" required>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>

            <!-- CONDITIONS GÉNÉRALES -->
            <div class="form-section">
                <div class="form-group checkbox-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="accept_terms" required>
                        <span class="checkmark"></span>
                    </label>
                    <p style="margin-top: -5px">J'accepte les <a href="<?php echo site_url('/conditions-generales/'); ?>" target="_blank">conditions générales de location</a> ainsi que les <a href="<?php echo site_url('/conditions-tarifaires/'); ?>" target="_blank">conditions tarifaires</a> *</p>
                </div>
            </div>

            <!-- BOUTON DE PAIEMENT -->
            <div class="booking-actions">
                <input type="hidden" name="payment_type" id="payment_type" value="online">
                <button type="submit" id="pay-online-button" class="button button-primary">Payer en ligne</button>
                <button type="button" id="pay-agency-button" class="button button-secondary" onclick="document.getElementById('payment_type').value='agency'; document.getElementById('booking-form').submit();">Payer en agence (25€)</button>
            </div>
        </form>
    </div>
</div>

<style>
    :root {
        --primary-color: #12B50C;
        --light-gray: #f2f2f2;
        --medium-gray: #e0e0e0;
        --dark-gray: #666;
        --border-radius: 4px;
    }

    .booking-confirmation-container {
        max-width: 1200px;
        margin: 0 auto;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
    }

    .booking-header {
        background-color: var(--light-gray);
        padding: 15px 20px;
        border-radius: var(--border-radius) var(--border-radius) 0 0;
    }

    .booking-header h2 {
        margin: 0;
        color: #333;
        font-size: 24px;
        font-weight: 600;
    }

    .booking-grid {
        display: flex;
        border-top: 1px solid #ddd;
    }

    .booking-column {
        /*flex: 1;*/
        padding: 0;
        box-sizing: border-box;
        border-right: 1px solid #ddd;
    }

    .booking-column:last-child {
        border-right: none;
    }

    .column-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: var(--light-gray);
        padding: 10px 15px;
        border-bottom: 1px solid #ddd;
    }

    .column-header h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #12B50C;
    }

    .price-badge {
        background-color: #dbdbdb;
        padding: 5px 10px;
        border-radius: 10px;
        font-weight: bold;
    }

    .column-content {
        padding: 15px;
        background-color: white;
        box-sizing: border-box;
    }

    .booking-column-1, .booking-column-3 {
        flex: 2;
    }
    .booking-column-2 {
        flex: 3;
    }
    .booking-column-4 {
        flex: 4;
    }

    /* DATE ET LIEU */
    .date-location .column-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
    }

    .date-time {
        text-align: center;
        margin-bottom: 5px;
    }

    .date {
        font-weight: bold;
        font-size: 16px;
    }

    .time {
        font-size: 18px;
        font-weight: bold;
    }

    .location-box {
        background-color: var(--medium-gray);
        padding: 8px 15px;
        border-radius: var(--border-radius);
        text-align: center;
        width: 80%;
        margin: 5px 0 15px;
    }

    .arrow-down {
        margin: 10px 0;
    }

    /* VÉHICULE */
    .vehicle-name {
        font-size: 16px;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .vehicle-image {
        width: 100%;
        height: 150px;
        margin: 10px 0;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow: hidden;
    }

    .vehicle-image img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    .vehicle-specs {
        font-size: 12px;
        color: var(--dark-gray);
        text-align: center;
        margin-top: 10px;
    }

    /* ASSURANCE */
    .insurance-title {
        font-weight: bold;
        margin-bottom: 15px;
    }

    .insurance-features {
        list-style-type: none;
        padding: 0;
        margin: 0;
    }

    .insurance-features li {
        position: relative;
        padding-left: 15px;
        list-style: none !important;
        margin-bottom: 10px;
        line-height: 1.3;
    }

    .insurance-features li:before {
        content: "•";
        color: var(--primary-color);
        position: absolute;
        left: 0;
        font-weight: bold;
    }

    /* OPTIONS */
    .options-list {
        list-style-type: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
    }

    .options-list li {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
        line-height: 1.3;
    }

    .option-bullet {
        color: var(--primary-color);
        margin-right: 8px;
        font-weight: bold;
        font-size: 16px;
    }

    .option-name {
        flex-grow: 1;
    }

    .option-price {
        font-weight: bold;
    }

    /* FOOTER: TOTAL ET PAIEMENT */
    .booking-footer {
        background-color: var(--light-gray);
        padding: 15px 20px;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        border-top: 1px solid #ddd;
        margin-top: 40px;
    }

    .button-secondary {
        background-color: #666;
        color: white;
        font-size: 18px;
        font-weight: bold;
        border: none;
        border-radius: 30px;
        padding: 12px 50px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        margin-left: 10px;
    }

    .button-secondary:hover {
        background-color: #555;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    }

    .total-price {
        display: flex;
        align-items: center;
        background-color: #dbdbdb;
        padding: 10px;
        border-radius: 10px;
    }

    .total-label {
        font-weight: bold;
        margin-right: 10px;
    }

    .total-amount {
        font-weight: bold;
        font-size: 18px;
    }

    /* FORMULAIRE CLIENT */
    .customer-info-section {
        margin-top: 30px;
        border: 1px solid #ddd;
        border-radius: var(--border-radius);
        background: white;
    }

    .section-header {
        background-color: var(--light-gray);
        padding: 15px 20px;
        border-bottom: 1px solid #ddd;
    }

    .section-header h3 {
        margin: 0;
        color: #333;
        font-size: 20px;
        font-weight: 600;
    }

    .form-section {
        padding: 20px;
        border-bottom: 1px solid #eee;
    }

    .form-section:last-child {
        border-bottom: none;
    }

    .form-section h4 {
        margin: 0 0 20px 0;
        color: var(--primary-color);
        font-size: 18px;
        font-weight: 600;
    }

    .form-section h5 {
        margin: 15px 0;
        color: #444;
        font-size: 16px;
        font-weight: 500;
        border-bottom: 1px solid #eee;
        padding-bottom: 5px;
    }

    .form-row {
        display: flex;
        margin-bottom: 15px;
        gap: 20px;
    }

    .form-group {
        flex: 1;
        margin-bottom: 15px;
    }

    .form-group.full-width {
        flex: 1 0 100%;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
        color: #444;
    }

    .form-group small {
        display: block;
        color: var(--dark-gray);
        font-size: 12px;
        margin-top: 3px;
    }

    .form-group input[type="text"],
    .form-group input[type="email"],
    .form-group input[type="tel"],
    .form-group input[type="date"],
    .form-group textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: var(--border-radius);
        font-size: 14px;
        transition: border-color 0.3s;
    }

    .form-group input[type="text"]:focus,
    .form-group input[type="email"]:focus,
    .form-group input[type="tel"]:focus,
    .form-group input[type="date"]:focus,
    .form-group textarea:focus {
        border-color: var(--primary-color);
        outline: none;
        box-shadow: 0 0 0 2px rgba(18, 181, 12, 0.1);
    }

    .form-group input[type="file"] {
        width: 100%;
        padding: 8px;
        border: 1px dashed #ddd;
        border-radius: var(--border-radius);
        background-color: #f9f9f9;
    }

    .documents-info {
        background-color: #f8f8f8;
        padding: 10px 15px;
        border-left: 3px solid var(--primary-color);
        margin-bottom: 20px;
        font-size: 14px;
        color: #666;
    }

    .documents-group {
        margin-bottom: 20px;
        padding-bottom: 20px;
        border-bottom: 1px dashed #eee;
    }

    .documents-group:last-child {
        border-bottom: none;
    }

    /* Style pour les checkboxes */
    .checkbox-group {
        position: relative;
        padding-left: 30px;
        margin-bottom: 12px;
    }

    .checkbox-label {
        position: relative;
        cursor: pointer;
        display: block;
        padding: 3px 0;
    }

    .checkbox-label input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
    }

    .checkmark {
        position: absolute;
        top: 4px;
        left: -30px;
        height: 20px;
        width: 20px;
        background-color: #f0f0f0;
        border: 1px solid #ddd;
        border-radius: 3px;
    }

    .checkbox-label:hover input ~ .checkmark {
        background-color: #e0e0e0;
    }

    .checkbox-label input:checked ~ .checkmark {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
    }

    .checkmark:after {
        content: "";
        position: absolute;
        display: none;
    }

    .checkbox-label input:checked ~ .checkmark:after {
        display: block;
        left: 7px;
        top: 3px;
        width: 5px;
        height: 10px;
        border: solid white;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
    }

    .checkbox-label a {
        color: var(--primary-color);
        text-decoration: underline;
    }

    /* Bouton de paiement */
    .booking-actions {
        display: flex;
        justify-content: center;
        margin: 25px 0 10px;
    }


    /* Additional driver section */
    .additional-driver {
        padding: 15px;
        background-color: #f9f9f9;
        border-radius: var(--border-radius);
        margin-bottom: 15px;
    }

    /* Responsive design */
    @media (max-width: 992px) {
        .booking-grid {
            flex-direction: column;
        }

        .booking-column {
            border-right: none;
            border-bottom: 1px solid #ddd;
        }

        .form-row {
            flex-direction: column;
            gap: 5px;
        }

        .form-group {
            margin-bottom: 10px;
        }
    }
</style>