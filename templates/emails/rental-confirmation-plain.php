<?php
/**
 * Template email texte brut pour confirmation de réservation
 * Variables disponibles : $order, $vehicle_data, $customer_data, $booking, $vehicle, $insurance_slug, $selected_options, $options_quantities, $wpdb
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
CONFIRMATION DE VOTRE RÉSERVATION DE VÉHICULE
=============================================

Commande #<?php echo $order->get_order_number(); ?>
Date: <?php echo $order->get_date_created()->format('d/m/Y H:i'); ?>

DATES ET LIEUX
--------------
Départ: <?php echo date('d/m/Y à H:i', strtotime($booking->start_date)); ?>
Lieu: <?php echo esc_html($booking->start_location); ?>

Retour: <?php echo date('d/m/Y à H:i', strtotime($booking->end_date)); ?>
Lieu: <?php echo esc_html($booking->return_agency); ?>

Durée: <?php echo $vehicle_data['rental_days']; ?> jour(s)

VÉHICULE
--------
<?php echo esc_html($vehicle->name . ' (' . $vehicle->type . ')'); ?>
- <?php echo $vehicle->seats; ?> places
- <?php echo $vehicle->doors; ?> portes
- Transmission: <?php echo esc_html($vehicle->transmission); ?>
- Carburant: <?php echo esc_html($vehicle->fuel_type); ?>
- Climatisation: <?php echo $vehicle->air_conditioning ? 'Oui' : 'Non'; ?>

ASSURANCE
---------
<?php if ($insurance_slug && $insurance_slug !== 'standard'): ?>
    <?php
    $insurance = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}vb_insurances WHERE slug = %s",
        $insurance_slug
    ));
    ?>
Type: <?php echo esc_html($insurance->name); ?>
Prix: <?php echo number_format($insurance->price_per_day, 2); ?>€/jour
<?php else: ?>
Type: Assurance Standard
Assurance de base incluse dans le prix
<?php endif; ?>

<?php
// Options
$has_options = false;
$options_text = '';

// Options avec quantité
if (!empty($options_quantities)):
    foreach ($options_quantities as $option_key => $quantity):
        if ($quantity > 0):
            $has_options = true;
            switch($option_key):
                case 'additional_driver':
                    $options_text .= '- ' . $quantity . ' Conducteur(s) supplémentaire(s) - 15€ x ' . $quantity . ' = ' . (15 * $quantity) . "€\n";
                    break;
                case 'baby_seat':
                    $options_text .= '- ' . $quantity . ' Siège(s) bébé - 15€ x ' . $quantity . ' = ' . (15 * $quantity) . "€\n";
                    break;
                case 'booster_seat':
                    $options_text .= '- ' . $quantity . ' Réhausseur(s) - 10€ x ' . $quantity . ' = ' . (10 * $quantity) . "€\n";
                    break;
            endswitch;
        endif;
    endforeach;
endif;

// Options depuis la base
if (!empty($selected_options) && is_array($selected_options)):
    foreach ($selected_options as $option_id):
        $option = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vb_options WHERE id = %s",
            $option_id
        ));
        if ($option):
            $has_options = true;
            $options_text .= '- ' . esc_html($option->name) . ' - ' . number_format($option->price, 2) . "€\n";
        endif;
    endforeach;
endif;
?>

<?php if ($has_options): ?>
OPTIONS SUPPLÉMENTAIRES
-----------------------
<?php echo $options_text; ?>
<?php endif; ?>

RÉCAPITULATIF DES PRIX
---------------------
<?php
$rental_days = $vehicle_data['rental_days'];
$vehicle_total = $vehicle->price_per_day * $rental_days;
?>
Véhicule (<?php echo $rental_days; ?> jour<?php echo $rental_days > 1 ? 's' : ''; ?>): <?php echo number_format($vehicle_total, 2); ?>€

<?php $fees = $order->get_fees(); ?>
<?php foreach ($fees as $fee): ?>
<?php echo esc_html($fee->get_name()); ?>: <?php echo number_format($fee->get_amount(), 2); ?>€
<?php endforeach; ?>

TOTAL: <?php echo strip_tags($order->get_formatted_order_total()); ?>

<?php if ($customer_data): ?>
VOS INFORMATIONS
---------------
Nom: <?php echo esc_html(($customer_data['main_first_name'] ?? '') . ' ' . ($customer_data['main_last_name'] ?? '')); ?>
Email: <?php echo esc_html($customer_data['main_email'] ?? ''); ?>
Téléphone: <?php echo esc_html($customer_data['main_phone'] ?? ''); ?>
<?php endif; ?>

CONTACT
-------
Téléphone: 06 49 26 34 35
Email: contact@ecoshuttlerent.fr
Adresse: 10 Impasse de l’Orée de la Forêt, 41120 Cellettes
Horaires: Du lundi au samedi, 9h-18h

Merci pour votre confiance !