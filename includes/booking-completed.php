<?php
// includes/booking-completed.php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Remplace la page de remerciement WooCommerce par notre template personnalisé
 */
function vb_replace_woocommerce_thankyou_page($thankyou_text) {
    // Vérifier si nous sommes sur la page de remerciement
    if (is_wc_endpoint_url('order-received')) {
        // Récupérer l'ID de la commande
        global $wp;
        $order_id = absint($wp->query_vars['order-received']);

        // Vérifier si c'est une commande valide
        $order = wc_get_order($order_id);
        if ($order) {
            // Charger notre template personnalisé
            ob_start();
            include_once VB_PLUGIN_PATH . 'templates/booking-terminated.php';
            $content = ob_get_clean();

            // Remplacer le contenu de la page de remerciement
            return $content;
        }
    }
    return $thankyou_text;
}
add_filter('woocommerce_thankyou_order_received_text', 'vb_replace_woocommerce_thankyou_page', 10, 1);

// Ajouter le CSS personnalisé
function vb_add_terminated_css() {
    if (is_wc_endpoint_url('order-received')) {
        wp_enqueue_style('vb-terminated', plugin_dir_url(__FILE__) . '../assets/css/terminated.css', array(), '1.0.0');
    }
}
add_action('wp_enqueue_scripts', 'vb_add_terminated_css');

/**
 * Remplacer complètement la page de remerciement WooCommerce
 */
function vb_override_thankyou_template($template, $template_name) {
    if ('checkout/thankyou.php' === $template_name) {
        $template = VB_PLUGIN_PATH . 'templates/booking-terminated.php';
    }
    return $template;
}
add_filter('woocommerce_locate_template', 'vb_override_thankyou_template', 20, 2);