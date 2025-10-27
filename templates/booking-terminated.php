<?php
/**
 * Template de confirmation de réservation simplifié
 */

defined('ABSPATH') || exit;

// Récupération correcte de l'ID de commande en contexte WooCommerce
global $wp;
$order_id = 0;

// Vérifier si nous sommes sur l'endpoint order-received
if (is_wc_endpoint_url('order-received')) {
    // Récupérer l'ID de la commande depuis l'URL
    $order_id = absint($wp->query_vars['order-received']);
} else {
    // Fallback pour d'autres contextes
    $order_id = get_query_var('order-id') ? get_query_var('order-id') : (isset($_GET['order-id']) ? $_GET['order-id'] : 0);
}

// Récupération de l'objet commande
$order = wc_get_order($order_id);

// Récupération des informations du client
$email = $order ? $order->get_billing_email() : '';
$first_name = $order ? $order->get_billing_first_name() : '';
?>

<div class="rental-booking-container">
    <h2 class="rental-booking-header">Réservation #<?php echo esc_html($order_id); ?> confirmée</h2>

    <div class="rental-basic-info" style="text-align: center; padding: 30px;">
        <p style="font-size: 18px; margin-bottom: 20px;">
            <?php if ($first_name) : ?>
                Merci <?php echo esc_html($first_name); ?> pour votre réservation.
            <?php else : ?>
                Merci pour votre réservation.
            <?php endif; ?>
            <?php if ($email) : ?>
                Un email de confirmation vous a été envoyé à l'adresse <strong><?php echo esc_html($email); ?></strong>
            <?php else : ?>
                Un email de confirmation vous a été envoyé.
            <?php endif; ?>
        </p>

        <div style="margin-top: 40px;">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="home-button">
                RETOUR À L'ACCUEIL
            </a>
        </div>
    </div>
</div>