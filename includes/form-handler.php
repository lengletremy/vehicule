<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialisation du gestionnaire de formulaire
 */
function vb_init_form_handler() {
    add_action('wp_ajax_vb_search_vehicles', 'vb_search_vehicles_handler');
    add_action('wp_ajax_nopriv_vb_search_vehicles', 'vb_search_vehicles_handler');
    add_action('template_redirect', 'vb_handle_form_submission');
    add_action('template_redirect', 'vb_handle_options_selection');
}
add_action('init', 'vb_init_form_handler');


/**
 * Stocke le statut "plus de 25 ans" en session via AJAX
 */
function vb_store_over_25_status() {
    check_ajax_referer('vb_ajax_nonce', 'nonce');

    if (!session_id()) {
        session_start();
    }

    $over_25 = isset($_POST['over_25']) ? (bool) intval($_POST['over_25']) : false;
    $_SESSION['vb_over_25'] = $over_25;

    wp_send_json_success(['stored' => $over_25]);
}

add_action('wp_ajax_store_over_25_status', 'vb_store_over_25_status');
add_action('wp_ajax_nopriv_store_over_25_status', 'vb_store_over_25_status');

/**
 * Enregistre les données d'assurance sélectionnées dans la session
 */
function vb_handle_insurance_selection() {
    if (isset($_POST['vb_insurance_nonce']) && wp_verify_nonce($_POST['vb_insurance_nonce'], 'vb_insurance_selection')) {
        // Valider et sanitiser les données
        $insurance_type = isset($_POST['insurance_type']) ? sanitize_text_field($_POST['insurance_type']) : 'standard';

        // Stocker les données dans la session
        if (!session_id()) {
            session_start();
        }
        $_SESSION['vb_selected_insurance'] = $insurance_type;

        // Rediriger vers la page des options
        $options_page = get_option('vb_options_page');
        if ($options_page) {
            wp_redirect(get_permalink($options_page));
            exit;
        } else {
            // Redirection par défaut si la page d'options n'est pas configurée
            wp_redirect(home_url('/options-vehicules/'));
            exit;
        }
    }
}

add_action('template_redirect', 'vb_handle_insurance_selection');

/**
 * Traite les données des options et redirige vers la page de confirmation
 */
function vb_handle_options_selection() {
    if (isset($_POST['vb_options_nonce']) && wp_verify_nonce($_POST['vb_options_nonce'], 'vb_options_selection')) {
        // Récupérer et sanitiser les options sélectionnées
        $selected_options = isset($_POST['selected_options']) ?
            array_filter(explode(',', sanitize_text_field($_POST['selected_options']))) : [];

        // Stocker dans la session
        if (!session_id()) {
            session_start();
        }
        $_SESSION['vb_selected_options'] = $selected_options;

        // Rediriger vers la page de confirmation
        $confirmation_page = get_option('vb_confirmation_page');
        if ($confirmation_page) {
            wp_redirect(get_permalink($confirmation_page));
            exit;
        } else {
            // Redirection par défaut
            wp_redirect(home_url('/confirmation-reservation/'));
            exit;
        }
    }
}

/**
 * Gère la soumission du formulaire sans AJAX
 */
function vb_handle_form_submission() {
    if (isset($_POST['vb_submit_search']) && wp_verify_nonce($_POST['vb_nonce'], 'vb_search_nonce')) {
        // Valider et sanitiser les données
        $search_data = vb_validate_search_form($_POST);

        // Stocker les données dans la session pour les utiliser sur la page de résultats
        if (!session_id()) {
            session_start();
        }
        $_SESSION['vb_search_data'] = $search_data;

        // Rediriger vers la page des résultats
        $results_page = get_option('vb_results_page');
        if ($results_page) {
            wp_redirect(get_permalink($results_page));
            exit;
        } else {
            // Redirection par défaut si la page de résultats n'est pas configurée
            wp_redirect(home_url('/resultats-recherche-vehicules/'));
            exit;
        }
    }
}

/**
 * Gère les requêtes AJAX pour rechercher des véhicules
 */
function vb_search_vehicles_handler() {
    check_ajax_referer('vb_ajax_nonce', 'nonce');

    // Valider et sanitiser les données
    $search_data = vb_validate_search_form($_POST);

    // Rechercher les véhicules disponibles
    $available_vehicles = vb_find_available_vehicles($search_data);

    wp_send_json_success([
        'vehicles' => $available_vehicles,
        'search' => $search_data
    ]);
}

/**
 * Valide et nettoie les données du formulaire
 */
function vb_validate_search_form($data) {
    $clean_data = [];

    // Point de départ (Blois)
    $clean_data['start_location'] = isset($data['start_location']) ?
                                   sanitize_text_field($data['start_location']) : 'Blois';

    // Date de départ
    $clean_data['start_date'] = isset($data['start_date']) ?
                               sanitize_text_field($data['start_date']) : '';

    // Heure de départ
    $clean_data['start_time'] = isset($data['start_time']) ?
                               sanitize_text_field($data['start_time']) : '';

    // Date de retour
    $clean_data['end_date'] = isset($data['end_date']) ?
                             sanitize_text_field($data['end_date']) : '';

    // Heure de retour
    $clean_data['end_time'] = isset($data['end_time']) ?
                             sanitize_text_field($data['end_time']) : '';

    // Agence de retour (par défaut Blois)
    $clean_data['return_agency'] = isset($data['return_agency']) ?
                                  sanitize_text_field($data['return_agency']) : 'Blois';

    // Type de location
    $clean_data['type_location'] = isset($data['type_location']) ?
                                  sanitize_text_field($data['type_location']) : '';

    // Conducteur de plus de 25 ans
    $clean_data['over_25'] = isset($data['over_25']) ?
                            (bool) $data['over_25'] : false;

    if (!session_id()) {
        session_start();
    }
    $_SESSION['vb_over_25'] = $clean_data['over_25'];

    // Fusionner date et heure
    if (!empty($clean_data['start_date']) && !empty($clean_data['start_time'])) {
        $clean_data['start_datetime'] = $clean_data['start_date'] . ' ' . $clean_data['start_time'] . ':00';
    }

    if (!empty($clean_data['end_date']) && !empty($clean_data['end_time'])) {
        $clean_data['end_datetime'] = $clean_data['end_date'] . ' ' . $clean_data['end_time'] . ':00';
    }

    return $clean_data;
}