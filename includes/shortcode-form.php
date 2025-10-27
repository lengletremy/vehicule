<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enregistre le shortcode pour le formulaire de réservation
 */
function vb_register_booking_form_shortcode()
{
    add_shortcode('vehicle_booking_form', 'vb_booking_form_shortcode');
}

add_action('init', 'vb_register_booking_form_shortcode');

/**
 * Fonction de callback pour le shortcode [vehicle_booking_form]
 */
function vb_booking_form_shortcode()
{
    // Inclure les styles et scripts
    wp_enqueue_style('vb-style', plugin_dir_url(__FILE__) . '../assets/css/style.css');
    wp_enqueue_script('vb-form', plugin_dir_url(__FILE__) . '../assets/js/form.js', array('jquery'), '', true);

    // Récupérer le contenu du template
    ob_start();
    include plugin_dir_path(__FILE__) . '../templates/booking-form.php';
    return ob_get_clean();
}
