<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

function vb_register_results_shortcode() {
    add_shortcode('vehicle_search_results', 'vb_search_results_shortcode');
}
add_action('init', 'vb_register_results_shortcode');

function vb_search_results_shortcode() {
    ob_start();
    include plugin_dir_path(__FILE__) . '../templates/search-results.php';
    return ob_get_clean();
}