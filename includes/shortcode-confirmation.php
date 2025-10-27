<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

function vb_register_confirmation_shortcode() {
    add_shortcode('vehicle_booking_confirmation', 'vb_confirmation_shortcode');
}

add_action('init', 'vb_register_confirmation_shortcode');

function vb_confirmation_shortcode() {
    // Inclure les styles et scripts
    wp_enqueue_style('vb-style', plugin_dir_url(__FILE__) . '../assets/css/style.css');

    // Récupérer le contenu du template
    ob_start();
    include plugin_dir_path(__FILE__) . '../templates/booking-confirmation.php';
    return ob_get_clean();
}