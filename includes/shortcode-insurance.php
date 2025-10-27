<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

function vb_register_insurance_shortcode()
{
    add_shortcode('vehicle_booking_insurance', 'vb_insurance_shortcode');
}

add_action('init', 'vb_register_insurance_shortcode');

function vb_insurance_shortcode()
{
    // Inclure les styles et scripts
    wp_enqueue_style('vb-style', plugin_dir_url(__FILE__) . '../assets/css/style.css');
    wp_enqueue_script('vb-insurance', plugin_dir_url(__FILE__) . '../assets/js/insurance.js', array('jquery'), '', true);

    // Récupérer le contenu du template
    ob_start();
    include plugin_dir_path(__FILE__) . '../templates/booking-insurance.php';
    return ob_get_clean();
}