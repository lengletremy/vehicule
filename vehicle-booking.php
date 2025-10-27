<?php
/*
Plugin Name: Vehicle Booking
Description: Plugin de réservation de véhicules avec formulaire et affichage des résultats.
Version: 1.0
Author: Plein écran
*/

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

// Définir le chemin absolu du plugin
define('VB_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Charger les fichiers nécessaires
require_once VB_PLUGIN_PATH . 'includes/shortcode-form.php';
require_once VB_PLUGIN_PATH . 'includes/form-handler.php';
require_once VB_PLUGIN_PATH . 'includes/booking-functions.php';
require_once VB_PLUGIN_PATH . 'includes/vehicle-functions.php';
require_once VB_PLUGIN_PATH . 'includes/calendar-functions.php';
require_once VB_PLUGIN_PATH . 'includes/shortcode-vehicles-list.php';
require_once VB_PLUGIN_PATH . 'includes/shortcode-results.php';
require_once VB_PLUGIN_PATH . 'includes/shortcode-insurance.php';
require_once VB_PLUGIN_PATH . 'includes/shortcode-options.php';
require_once VB_PLUGIN_PATH . 'includes/shortcode-confirmation.php';
require_once VB_PLUGIN_PATH . 'includes/shortcode-vehicles-display.php';
require_once VB_PLUGIN_PATH . 'includes/insurance-functions.php';
require_once VB_PLUGIN_PATH . 'includes/options-functions.php';
require_once VB_PLUGIN_PATH . 'includes/booking-completed.php';
require_once VB_PLUGIN_PATH . 'data/create-tables.php';

add_action('woocommerce_init', function() {
    require_once VB_PLUGIN_PATH . 'includes/woocommerce-integration.php';
});

// Fallback si woocommerce_init ne fonctionne pas
add_action('plugins_loaded', function() {
    if (class_exists('WooCommerce') && function_exists('WC')) {
        if (!class_exists('VB_WooCommerce_Integration')) {
            require_once VB_PLUGIN_PATH . 'includes/woocommerce-integration.php';
        }
    }
}, 20); // Priorité plus basse pour s'assurer que WooCommerce est chargé

if (is_admin()) {
    require_once VB_PLUGIN_PATH . 'admin/admin-menu.php';
    require_once VB_PLUGIN_PATH . 'admin/vehicle-manager.php';
    require_once VB_PLUGIN_PATH . 'admin/options-management.php';
    require_once VB_PLUGIN_PATH . 'admin/insurance-management.php';
}

function vb_save_default_pages() {
    if (!get_option('vb_results_page')) {
        $results_page = get_page_by_path('resultats-recherche');
        if ($results_page) {
            update_option('vb_results_page', $results_page->ID);
        }
    }

    if (!get_option('vb_confirmation_page')) {
        $confirmation_page = get_page_by_path('confirmation-reservation');
        if ($confirmation_page) {
            update_option('vb_confirmation_page', $confirmation_page->ID);
        }
    }

    if (!get_option('vb_insurance_page')) {
        $insurance_page = get_page_by_path('assurances-vehicules');
        if ($insurance_page) {
            update_option('vb_insurance_page', $insurance_page->ID);
        }
    }

    if (!get_option('vb_options_page')) {
        $options_page = get_page_by_path('options-vehicules');
        if ($options_page) {
            update_option('vb_options_page', $options_page->ID);
        }
    }
}
add_action('admin_init', 'vb_save_default_pages');

function vb_enqueue_ajax_scripts() {
    wp_localize_script('vb-form-js', 'vb_ajax_object', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('vb_ajax_nonce')
    ]);
}
add_action('wp_enqueue_scripts', 'vb_enqueue_ajax_scripts');

// Enregistrer les styles et scripts
function vb_enqueue_assets() {
    wp_enqueue_style('vb-style', plugins_url('assets/css/style.css', __FILE__), array(), filemtime(plugin_dir_path(__FILE__) . 'assets/css/style.css'));
    wp_enqueue_script('vb-script', plugins_url('assets/js/form.js', __FILE__), array('jquery'), null, true);
}
add_action('wp_enqueue_scripts', 'vb_enqueue_assets');

register_activation_hook(__FILE__, 'vb_create_tables');