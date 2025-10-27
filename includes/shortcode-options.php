<?php


// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

function vb_register_options_shortcode()
{
    add_shortcode('vehicle_booking_options', 'vb_options_shortcode');
}

add_action('init', 'vb_register_options_shortcode');

function vb_options_shortcode()
{
    // Inclure les styles et scripts
    wp_enqueue_style('vb-style', plugin_dir_url(__FILE__) . '../assets/css/style.css');
    wp_enqueue_script('vb-options', plugin_dir_url(__FILE__) . '../assets/js/options.js', array('jquery'), '', true);
    wp_localize_script('vb-options', 'vb_options_data', array(
        'ajax_url' => admin_url('admin-ajax.php')
    ));

    // Récupérer le contenu du template
    ob_start();
    include plugin_dir_path(__FILE__) . '../templates/booking-options.php';
    return ob_get_clean();
}

function vb_save_counter_option_ajax() {
    // Vérifier le nonce
    if (!isset($_POST['vb_options_nonce']) || !wp_verify_nonce($_POST['vb_options_nonce'], 'vb_options_selection')) {
        wp_send_json_error('Nonce non valide');
        exit;
    }

    if (!session_id()) {
        session_start();
    }

    // Initialiser le tableau si nécessaire
    if (!isset($_SESSION['vb_options_quantities'])) {
        $_SESSION['vb_options_quantities'] = [];
    }

    // Vérifier si option_id est défini
    if (!isset($_POST['option_id']) || empty($_POST['option_id'])) {
        error_log('Erreur: option_id non défini dans vb_save_counter_option_ajax');
        wp_send_json_error('option_id manquant');
        exit;
    }

    // Récupérer les données
    $option_id = sanitize_text_field($_POST['option_id']);
    $count = isset($_POST['count']) ? intval($_POST['count']) : 0;

    // Sauvegarder la valeur
    $_SESSION['vb_options_quantities'][$option_id] = $count;

    // Journal pour débogage
    error_log("Option compteur sauvegardée: $option_id = $count");

    wp_send_json_success();
    exit;
}

add_action('wp_ajax_save_counter_option', 'vb_save_counter_option_ajax');
add_action('wp_ajax_nopriv_save_counter_option', 'vb_save_counter_option_ajax');