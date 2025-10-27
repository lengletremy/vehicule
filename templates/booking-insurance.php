<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

// Récupérer les données de session
if (!session_id()) {
    session_start();
}
//error_log('POST reçu : ' . print_r($_POST, true));
//error_log('SESSION : ' . print_r($_SESSION, true));

// Si on vient de la page de résultats de recherche
if (isset($_POST['vehicle_id']) && isset($_POST['start_datetime']) && isset($_POST['end_datetime'])) {
    // Stocker les données du véhicule sélectionné en session
    $_SESSION['vb_selected_vehicle'] = [
        'vehicle_id' => intval($_POST['vehicle_id']),
        'start_location' => sanitize_text_field($_POST['start_location']),
        'start_datetime' => sanitize_text_field($_POST['start_datetime']),
        'end_datetime' => sanitize_text_field($_POST['end_datetime']),
        'return_agency' => sanitize_text_field($_POST['return_agency']),
        'type_location' => sanitize_text_field($_POST['type_location']),
        'over_25' => isset($_POST['over_25']) ? (bool)$_POST['over_25'] : false,
        'total_price' => floatval($_POST['total_price']),
        'rental_days' => intval($_POST['rental_days'])
    ];
}

// Récupérer les données du véhicule sélectionné
$selected_vehicle = isset($_SESSION['vb_selected_vehicle']) ? $_SESSION['vb_selected_vehicle'] : null;

if (!$selected_vehicle) {
    error_log('Pas de véhicule sélectionné en session. POST : ' . print_r($_POST, true));

    if (isset($_POST['vehicle_id'])) {
        $_SESSION['vb_selected_vehicle'] = [
            'vehicle_id' => intval($_POST['vehicle_id']),
            'start_location' => sanitize_text_field($_POST['start_location']),
            'start_datetime' => sanitize_text_field($_POST['start_datetime']),
            'end_datetime' => sanitize_text_field($_POST['end_datetime']),
            'return_agency' => sanitize_text_field($_POST['return_agency']),
            'type_location' => sanitize_text_field($_POST['type_location']),
            'over_25' => isset($_POST['over_25']) ? (bool)$_POST['over_25'] : false,
            'total_price' => floatval($_POST['total_price']),
            'rental_days' => intval($_POST['rental_days'])
        ];
        $selected_vehicle = $_SESSION['vb_selected_vehicle'];
    } else {
        wp_redirect(home_url());
        exit;
    }
}

// Récupérer toutes les assurances disponibles
global $wpdb;
$insurances = vb_get_all_insurances();

// Si aucune assurance n'est configurée, utiliser les valeurs par défaut
if (empty($insurances)) {
    $insurances = [
        (object)[
            'id' => 0,
            'name' => 'Protection standard',
            'slug' => 'standard',
            'price_per_day' => 0,
            'description' => 'Inclus dans le prix de location',
            'features' => "Franchise de 1 600 € en cas de sinistre\nFranchise de 1 600 € en cas de vol\nDépannage non compris\nReste à charge maximal de 1 800 € par incident",
            'is_default' => true
        ],
        (object)[
            'name' => 'Cover',
            'slug' => 'cover',
            'price_per_day' => 27,
            'description' => 'Protection intermédiaire',
            'features' => "Rachat total de franchise\nPas de franchise à payer en cas de sinistre ou de vol\nAssistance dépannage non incluse",
            'is_default' => false
        ],
        (object)[
            'name' => 'Cover Max',
            'slug' => 'cover_max',
            'price_per_day' => 33,
            'description' => 'Protection maximale',
            'features' => "Rachat total de franchise\nPas de franchise à payer en cas de sinistre ou de vol\nAssistance dépannage incluse",
            'is_default' => false
        ]
    ];
}

// Calculer les prix des assurances
$rental_days = $selected_vehicle['rental_days'];
$vehicle_price = $selected_vehicle['total_price'];

// Récupérer le véhicule sélectionné
$vehicle = vb_get_vehicle_by_id($selected_vehicle['vehicle_id']);

// Assurance par défaut
$selected_insurance = isset($_SESSION['vb_selected_insurance']) ? $_SESSION['vb_selected_insurance'] : 'standard';
$insurance_price = 0;

// Trouver l'assurance sélectionnée
$selected_insurance_data = null;
foreach ($insurances as $insurance) {
    if ($insurance->slug === $selected_insurance) {
        $insurance_price = $insurance->price_per_day * $rental_days;
        $selected_insurance_data = $insurance;
        break;
    }
}

$total_price = $vehicle_price + $insurance_price;
?>

    <div class="vehicle-booking-insurance-container">
        <h2>Sélectionnez un complément de protection</h2>

        <div class="insurance-options">
            <?php foreach ($insurances as $insurance): ?>
                <?php
                $total_insurance_price = $insurance->price_per_day * $rental_days;
                $features = explode("\n", $insurance->features);
                ?>
                <div class="insurance-option <?php echo $selected_insurance === $insurance->slug ? 'selected' : ''; ?>"
                     data-insurance="<?php echo esc_attr($insurance->slug); ?>"
                     data-price="<?php echo esc_attr($total_insurance_price); ?>">

                    <h3><?php echo esc_html($insurance->name); ?></h3>

                    <div class="insurance-price">
                        <?php if ($insurance->price_per_day > 0 && $rental_days > 0): ?>
                            <?php echo number_format($insurance->price_per_day, 2, ',', ' ') * $rental_days; ?> €
                            <div class="insurance-total">(<?php echo $rental_days; ?> jours x <?php echo number_format($insurance->price_per_day, 2, ',', ' ') ?>€)</div>
                        <?php else: ?>
                            OFFERT
                            <div class="insurance-total">Pour <?php echo $rental_days; ?> jour<?php echo $rental_days > 1 ? 's' : ''; ?></div>
                        <?php endif; ?>
                    </div>

                    <?php if ($insurance->slug === 'standard'): ?>
                        <div class="franchise-section">
                            <div class="franchise-title">Franchise en cas de sinistre</div>
                            <div class="franchise-amount">1 600,00 €</div>
                        </div>
                        <div class="franchise-section">
                            <div class="franchise-title">Franchise en cas de vol</div>
                            <div class="franchise-amount">1 600,00 €</div>
                        </div>
                    <?php else: ?>
                        <div class="franchise-section">
                            <div class="franchise-title">Franchise en cas de sinistre</div>
                            <div class="franchise-amount">0,00 €</div>
                        </div>
                        <div class="franchise-section">
                            <div class="franchise-title">Franchise en cas de vol</div>
                            <div class="franchise-amount">0,00 €</div>
                        </div>
                    <?php endif; ?>

                    <ul>
                        <?php foreach ($features as $feature): ?>
                            <?php if (trim($feature)): ?>
                                <li><?php echo esc_html(trim($feature)); ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>

                    <button class="select-insurance" data-insurance="<?php echo esc_attr($insurance->slug); ?>">
                        <?php echo $insurance->slug === 'standard' ? 'INCLUS' : 'AJOUTER'; ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <input type="hidden" id="price_vehicle" value="<?php echo $vehicle_price; ?>">

        <div class="booking-actions">
            <div class="subtotal">
                <span class="subtotal-label">SOUS TOTAL :</span>
                <span class="subtotal-price" id="subtotal-price"><?php echo number_format($total_price, 2, ',', ' '); ?> €</span>
            </div>

            <form method="post" action="<?php echo esc_url(get_permalink(get_option('vb_options_page'))); ?>">
                <?php wp_nonce_field('vb_insurance_selection', 'vb_insurance_nonce'); ?>
                <input type="hidden" name="insurance_type" id="insurance_type"
                       value="<?php echo esc_attr($selected_insurance); ?>">
                <button type="submit" id="continue-button" class="button button-primary">Continuer</button>
            </form>
        </div>
    </div>

<style>
    .vehicle-booking-insurance-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
    }

    .vehicle-booking-insurance-container h2 {
        text-align: center;
        font-size: 28px;
        color: #333;
        margin-bottom: 65px;
    }

    .insurance-options {
        display: flex;
        gap: 20px;
        margin-bottom: 40px;
        align-items: stretch;
    }

    .insurance-option {
        flex: 1;
        background: white;
        border: 3px solid #e0e0e0;
        border-radius: 12px;
        padding: 25px 20px;
        text-align: center;
        position: relative;
        transition: all 0.3s ease;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);

        display: flex;
        flex-direction: column;
        & li {
            list-style: none;
        }
    }

    .insurance-option.selected {
        border-color: #11b60c;
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(17, 182, 12, 0.2);
    }

    .insurance-option:hover:not(.selected) {
        border-color: #11b60c;
        transform: translateY(-2px);
    }

    /* Badge populaire */
    .insurance-option[data-insurance="cover"]::before {
        content: "La sélection la plus populaire";
        position: absolute;
        top: -30px;
        left: 50%;
        transform: translateX(-50%);
        background: #11b60c;
        color: white;
        padding: 8px 20px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        white-space: nowrap;
    }

    .insurance-option h3 {
        margin: 0 0 15px 0;
        font-size: 20px;
        font-weight: bold;
        color: #333;
    }

    .insurance-option[data-insurance="standard"] h3 {
        color: #696969;
        font-size: xx-large;
    }

    .insurance-option[data-insurance="cover"] h3,
    .insurance-option[data-insurance="cover_max"] h3 {
        font-size: xx-large;
        color: #11b60c;
    }

    .insurance-price {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 20px;
        color: #333;
    }

    .insurance-option[data-insurance="standard"] .insurance-price {
        font-size: 18px;
        color: #666;
    }

    .insurance-total {
        font-size: 14px;
        color: #666;
    }

    .insurance-features {
        margin: 20px 0;
        text-align: left;
    }

    .insurance-option ul {
        list-style: none;
        padding: 0;
        margin: 20px 0;
    }

    .insurance-option ul li {
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
        position: relative;
        padding-left: 25px;
        font-size: 14px;
        color: #555;
    }

    .insurance-option ul li:last-child {
        border-bottom: none;
    }

    .franchise-section {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin: 15px 0;
    }

    .franchise-title {
        font-weight: bold;
        font-size: 13px;
        color: #666;
        text-transform: uppercase;
        margin-bottom: 10px;
    }

    .franchise-amount {
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .insurance-option[data-insurance="standard"] .franchise-amount {
        color: #d32f2f;
    }

    .insurance-option[data-insurance="cover"] .franchise-amount,
    .insurance-option[data-insurance="cover_max"] .franchise-amount {
        color: #11b60c;
    }

    .select-insurance {
        width: 100%;
        padding: 15px 20px;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: auto;
    }

    .insurance-option[data-insurance="standard"] .select-insurance {
        background: #696969;
        color: white;
    }

    .insurance-option[data-insurance="cover"] .select-insurance,
    .insurance-option[data-insurance="cover_max"] .select-insurance {
        background: #11b60c;
        color: white;
    }

    .selected .select-insurance {
        background: #0ea008 !important;
        transform: scale(1.05);
    }

    .select-insurance:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .booking-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8f9fa;
        padding: 25px;
        border-radius: 12px;
        margin-top: 30px;
    }

    .subtotal {
        font-size: 24px;
        font-weight: bold;
    }

    .subtotal-label {
        color: #666;
        margin-right: 15px;
    }

    .subtotal-price {
        color: #11b60c;
        font-size: 28px;
    }

    #continue-button {
        padding: 15px 40px;
        font-size: 18px;
        font-weight: bold;
        background: linear-gradient(135deg, #11b60c, #0ea008);
        color: white;
        border: none;
        border-radius: 25px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(17, 182, 12, 0.3);
    }

    #continue-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(17, 182, 12, 0.4);
    }

    @media (max-width: 768px) {
        .insurance-options {
            flex-direction: column;
            gap: 50px;
        }

        .booking-actions {
            flex-direction: column;
            gap: 20px;
            text-align: center;
        }

        .insurance-option[data-insurance="cover"]::before {
            display: block;
            margin-bottom: 15px;
        }
    }
</style>