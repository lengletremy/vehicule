<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

// Récupérer les données de session
if (!session_id()) {
    session_start();
}

// Traiter la sélection d'assurance
if (isset($_POST['insurance_type']) && isset($_POST['vb_insurance_nonce']) && wp_verify_nonce($_POST['vb_insurance_nonce'], 'vb_insurance_selection')) {
    $_SESSION['vb_selected_insurance'] = sanitize_text_field($_POST['insurance_type']);
}

// Récupérer les données du véhicule et de l'assurance sélectionnée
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

// Calculer le prix de l'assurance sélectionnée
$insurance_price = 0;
$insurance_name = "Standard";

switch ($selected_insurance) {
    case 'cover':
        $insurance_price = 27 * $rental_days;
        $insurance_name = "Cover";
        break;
    case 'cover_max':
        $insurance_price = 33 * $rental_days;
        $insurance_name = "Cover Max";
        break;
}

if (!empty($_POST)) {
    vb_save_options_to_session();
}

// Initialiser les quantités pour les options à compteur
$additional_drivers_count = isset($_SESSION['vb_options_quantities']['additional_driver']) ? $_SESSION['vb_options_quantities']['additional_driver'] : 0;
$baby_seat_count = isset($_SESSION['vb_options_quantities']['baby_seat']) ? $_SESSION['vb_options_quantities']['baby_seat'] : 0;
$booster_seat_count = isset($_SESSION['vb_options_quantities']['booster_seat']) ? $_SESSION['vb_options_quantities']['booster_seat'] : 0;

// Dans le fichier booking-options.php, remplacer la définition des options disponibles par:

// Récupérer les options de la base de données
$available_options = vb_get_options_by_category();
error_log('Options disponibles: ' . print_r($available_options, true));
// Si aucune option n'est configurée, utiliser un tableau vide
if (empty($available_options)) {
    $available_options = [];
}

// Calculer le prix des options sélectionnées
$options_price = 0;
$selected_options_details = [];

// Traiter les options à compteur
if (!empty($_SESSION['vb_options_quantities'])) {
    foreach ($available_options as $category) {
        foreach ($category['options'] as $option_id => $option) {
            if ($option['is_counter'] && isset($_SESSION['vb_options_quantities'][$option_id]) && $_SESSION['vb_options_quantities'][$option_id] > 0) {
                $quantity = intval($_SESSION['vb_options_quantities'][$option_id]);
                $option_price = $option['price'] * $quantity;

                if ($option['per_day']) {
                    $option_price *= $rental_days;
                }

                $options_price += $option_price;
                $selected_options_details[] = [
                    'name' => $option['name'],
                    'quantity' => $quantity,
                    'price' => $option_price
                ];
            }
        }
    }
}

// Traiter les options standard (non compteur)
foreach ($selected_options as $option_id) {
    foreach ($available_options as $category) {
        if (isset($category['options'][$option_id])) {
            $option = $category['options'][$option_id];
            $option_price = $option['price'];

            if ($option['per_day']) {
                $option_price *= $rental_days;
            }

            $options_price += $option_price;
            $selected_options_details[] = [
                'name' => $option['name'],
                'price' => $option_price
            ];
        }
    }
}

// Ajouter le prix des options à compteur
//$options_price += $additional_drivers_total + $baby_seat_total + $booster_seat_total;

$total_price = $vehicle_price + $insurance_price + $options_price;

function vb_save_options_to_session() {
    if (!session_id()) {
        session_start();
    }

    // Initialiser les tableaux si nécessaire
    if (!isset($_SESSION['vb_options_quantities'])) {
        $_SESSION['vb_options_quantities'] = [];
    }
    if (!isset($_SESSION['vb_selected_options'])) {
        $_SESSION['vb_selected_options'] = [];
    }

    // Récupérer les options disponibles
    $available_options = vb_get_options_by_category();

    // Traitement des options toggle normales (exclure les options à compteur)
    if (isset($_POST['selected_options'])) {
        $posted_options = !empty($_POST['selected_options']) ? explode(',', sanitize_text_field($_POST['selected_options'])) : [];
        $filtered_options = [];
        foreach ($posted_options as $option_id) {
            $is_counter = false;
            foreach ($available_options as $category) {
                if (isset($category['options'][$option_id]['is_counter']) && $category['options'][$option_id]['is_counter']) {
                    $is_counter = true;
                    break;
                }
            }
            if (!$is_counter) {
                $filtered_options[] = $option_id;
            }
        }
        $_SESSION['vb_selected_options'] = $filtered_options;
    }

    // Traiter les options à compteur dynamiquement
    foreach ($available_options as $category) {
        foreach ($category['options'] as $option_id => $option) {
            if ($option['is_counter']) {
                $post_key = null;
                foreach ($_POST as $key => $value) {
                    if ($key === $option_id || $key === $option_id . '_count' || $key === $option_id . 's') {
                        $post_key = $key;
                        break;
                    }
                }
                if ($post_key) {
                    $count = intval($_POST[$post_key]);
                    $_SESSION['vb_options_quantities'][$option_id] = $count;
                }
            }
        }
    }

    // Maintenir la compatibilité avec l'ancien système
    if (isset($_POST['additional_drivers'])) {
        $_SESSION['vb_options_quantities']['additional_driver'] = intval($_POST['additional_drivers']);
    }
    if (isset($_POST['baby_seats'])) {
        $_SESSION['vb_options_quantities']['baby_seat'] = intval($_POST['baby_seats']);
    }
    if (isset($_POST['booster_seats'])) {
        $_SESSION['vb_options_quantities']['booster_seat'] = intval($_POST['booster_seats']);
    }

    // Debug
    error_log('Options sauvegardées: ' . print_r($_SESSION['vb_selected_options'], true));
    error_log('Quantités sauvegardées: ' . print_r($_SESSION['vb_options_quantities'], true));
}

// Sauvegarde des options si formulaire soumis
if (!empty($_POST) && isset($_POST['vb_options_nonce'])) {
    vb_save_options_to_session();
}

// Sauvegarder le prix total en session
$_SESSION['vb_total_price'] = $total_price;
?>

<div class="vehicle-booking-options-container">
    <center><h2>Ajoutez des options supplémentaires</h2></center>

    <div style="display: none;">
        <span id="total-price"><?php echo number_format($total_price, 2, ',', ' '); ?></span>
        <div id="selected-options-summary"></div>
    </div>

    <div class="booking-options-selection">
        <?php
        if (empty($available_options)):
            ?>
            <div class="notice">
                <p>Aucune option supplémentaire n'est disponible pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($available_options as $category_key => $category): ?>
                    <?php foreach ($category['options'] as $option_id => $option): ?>
                        <?php
                        $option_price = $option['price'];
                        if ($option['per_day']) {
                            $option_price *= $rental_days;
                        }

                        $slug = isset($option['slug']) ? $option['slug'] : $option_id;
                        $option_count = isset($_SESSION['vb_options_quantities'][$option_id]) ?
                            intval($_SESSION['vb_options_quantities'][$option_id]) : 0;
                        $is_selected = in_array($option_id, $selected_options);
                        ?>

                    <div class="option-card"
                         data-option-id="<?php echo esc_attr($option_id); ?>"
                         data-price="<?php echo esc_attr($option_price); ?>">
                            <div class="option-header">
                                <h4 class="option-title"><?php echo $option['emoji'] ?? '⚙️'; ?> <?php echo esc_html($option['name']); ?></h4>
                                <?php if (isset($option['is_popular']) && $option['is_popular']): ?>
                                    <span class="option-tag">Populaire</span>
                                <?php endif; ?>
                            </div>
                            <p class="option-description"><?php echo esc_html($option['description']); ?></p>
                            <div class="option-footer">
                                <div class="option-price">
                                    <span class="price-amount"><?php echo number_format($option_price, 2, ',', ' '); ?> €</span>
                                    <?php if ($option['per_day']): ?>
                                        <span class="price-period">(<?php echo number_format($option['price'], 2, ',', ' '); ?> € × <?php echo $rental_days; ?> jours)</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($option['is_counter']): ?>
                                    <div class="counter-controls">
                                        <button type="button" class="counter-decrease" style="border-radius: 50% !important;">−</button>
                                        <span class="counter-value" data-count="<?php echo $option_count; ?>"><?php echo $option_count; ?></span>
                                        <button type="button" class="counter-increase" style="border-radius: 50% !important;">+</button>
                                    </div>
                                <?php else: ?>
                                    <button type="button" class="toggle-option" id="<?php echo esc_attr($slug); ?>-toggle" data-option="<?php echo esc_attr($option_id); ?>">
                                        AJOUTER
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>


    <div class="booking-actions">
        <div class="subtotal">
            <span class="subtotal-label">SOUS TOTAL :</span>
            <span class="subtotal-price" id="subtotal-price"><?php echo number_format($total_price, 2, ',', ' '); ?> €</span>
        </div>

        <form method="post" action="<?php echo esc_url(get_permalink(get_option('vb_confirmation_page'))); ?>" class="options-form">
            <?php wp_nonce_field('vb_options_selection', 'vb_options_nonce'); ?>
            <input type="hidden" name="selected_options" id="selected-options" value="<?php echo esc_attr(implode(',', $selected_options)); ?>">
            <input type="hidden" name="additional_drivers" id="additional-drivers-count" value="<?php echo esc_attr($additional_drivers_count); ?>">
            <input type="hidden" name="baby_seats" id="baby-seats-count" value="<?php echo esc_attr($baby_seat_count); ?>">
            <input type="hidden" name="booster_seats" id="booster-seats-count" value="<?php echo esc_attr($booster_seat_count); ?>">
            <button type="submit" id="continue-button" class="button button-primary">Continuer</button>
        </form>
    </div>
</div>

<style>

    .booking-options-selection {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-top: 20px;
    }
      .option-card {
        display: flex;
        flex-direction: column;
        background-color: #fff;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        padding: 20px;
        border: 1px solid #e0e0e0;
        margin-bottom: 15px;
        width: 100%;
        box-sizing: border-box;
    }

    .option-header {
        display: flex;
        align-items: center;
        margin-bottom: 12px;
    }

    .option-icon {
        margin-right: 12px;
        font-size: 22px;
        color: #555;
    }

    .option-title {
        font-size: 18px;
        font-weight: 600;
        color: #333;
        margin: 0;
    }

    .option-tag {
        background-color: #11b60c;
        color: white;
        font-size: 13px;
        padding: 3px 10px;
        border-radius: 20px;
        margin-left: auto;
        font-weight: 600;
    }

    .option-description {
        font-size: 14px;
        color: #444;
        line-height: 1.4;
        margin-bottom: 15px;
    }

    .option-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: auto;
    }

    .option-price {
        display: flex;
        flex-direction: column;
        margin: 0;
    }

    .price-amount {
        font-size: 18px;
        font-weight: 700;
        color: #333;
    }

    .price-period {
        font-size: 13px;
        color: #666;
    }

    .counter-controls {
        display: flex;
        align-items: center;
        background-color: #f8f8f8;
        border-radius: 50px;
        padding: 2px;
        border: 1px solid #e0e0e0;
    }

    .counter-decrease,
    .counter-increase {
        width: 36px;
        height: 36px;
        background-color: transparent;
        border: none;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        font-weight: 600;
        cursor: pointer;
        color: #555;
        transition: all 0.2s ease;
    }

    .counter-decrease:hover,
    .counter-increase:hover {
        background-color: #e0e0e0;
    }

    .counter-value {
        font-size: 16px;
        font-weight: 600;
        padding: 0 15px;
        min-width: 15px;
        text-align: center;
        color: #333;
    }

    .counter-increase {
        color: #11b60c;
    }
    button.toggle-option {
        transition: all 0.2s ease;
        border: solid 1px #e0e0e0;
        background-color: #f8f8f8;
        color: #333;
        font-size: 14px;
        font-weight: 700;
        padding: 12px 25px;
        border-radius: 100px !important;
    }
    button.toggle-option:hover {
        background-color: #b2eab0;
        border: 1px solid #11B60C;
        cursor: pointer;
    }

    #unlimited_km-toggle, #cross_border-toggle, #home_delivery-toggle, #off_hours-toggle, #different_location-toggle {
        border-radius: 100px !important;
    }


    /* -------- fin ----------- */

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

    .option-card.selected {
        border: 1px solid #12B50C !important;
        background-color: #12B50C20 !important;
    }

    .option-card.selected .toggle-option {
        background-color: #12B50C !important;
        color: #fff !important;
        border-color: #12B50C !important;
    }

    @media (max-width: 768px) {
        .booking-options-selection {
            grid-template-columns: 1fr !important;
            gap: 15px;
        }

        .option-card {
            margin-bottom: 10px;
        }

        .option-footer {
            flex-direction: column;
            gap: 15px;
            align-items: stretch;
        }

        .option-price {
            text-align: center;
        }

        .counter-controls {
            justify-content: center;
        }

        .toggle-option {
            width: 100%;
            text-align: center;
        }

        .booking-actions {
            flex-direction: column;
            gap: 20px;
            text-align: center;
        }

        .subtotal {
            order: 1;
        }

        .options-form {
            order: 2;
            width: 100%;
        }

        #continue-button {
            width: 100%;
            padding: 18px;
        }
    }

    @media (max-width: 480px) {
        .option-card {
            padding: 15px;
        }

        .option-title {
            font-size: 16px;
        }

        .option-description {
            font-size: 13px;
        }

        .price-amount {
            font-size: 16px;
        }

        .subtotal-price {
            font-size: 24px;
        }
    }
</style>