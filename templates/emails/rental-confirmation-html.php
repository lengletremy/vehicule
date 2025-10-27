<?php
/**
 * Template d'email de confirmation de réservation (HTML)
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Récupération des données du véhicule
$vehicle = null;
if (isset($vehicle_data) && !empty($vehicle_data['vehicle_id'])) {
    $vehicle = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}vb_vehicles WHERE id = %d",
        $vehicle_data['vehicle_id']
    ));
}

// Récupération de l'assurance
$insurance = null;
if (isset($insurance_slug) && $insurance_slug && $insurance_slug !== 'standard') {
    $insurance = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}vb_insurances WHERE slug = %s",
        $insurance_slug
    ));
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de réservation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }

        .email-container {
            max-width: 800px;
            width: 100%;
            margin: 0 auto;
            background-color: #ffffff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .header {
            background: linear-gradient(135deg, #2c5aa0 0%, #1e3a8a 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            color: white !important;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .content {
            padding: 30px;
        }

        .booking-info {
            background-color: #f8f9fa;
            border-left: 4px solid #2c5aa0;
            padding: 20px;
            margin-bottom: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-item {
            background: white;
            padding: 15px;
            border-radius: 5px;
            border: 1px solid #e9ecef;
        }

        .info-item strong {
            color: #2c5aa0;
            display: block;
            margin-bottom: 5px;
        }

        .vehicle-section {
            margin-bottom: 30px;
        }

        .vehicle-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            background: white;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .vehicle-image {
            width: 150px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
        }

        .vehicle-details {
            flex: 1;
        }

        .vehicle-name {
            font-size: 20px;
            font-weight: bold;
            color: #2c5aa0;
            margin-bottom: 10px;
        }

        .vehicle-specs {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }

        .spec-item {
            font-size: 14px;
            color: #666;
        }

        .section-title {
            color: #2c5aa0;
            font-size: 20px;
            margin-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 5px;
        }

        .pricing-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .pricing-table th,
        .pricing-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .pricing-table th {
            background-color: #f8f9fa;
            color: #2c5aa0;
            font-weight: bold;
        }

        .total-row {
            background-color: #2c5aa0;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .billing-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 30px;
        }

        .footer {
            background-color: #2c5aa0;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .footer a {
            color: white;
            text-decoration: none;
        }

        @media (max-width: 600px) {
            .email-container {
                margin: 0;
                width: 100% !important;
            }

            .vehicle-card {
                display: block !important;
                text-align: center;
            }

            .vehicle-image {
                display: block !important;
                width: 100% !important;
                max-width: 250px !important;
                height: auto !important;
                margin: 0 auto 20px auto !important;
            }

            .vehicle-details {
                width: 100% !important;
                display: block !important;
            }

            .vehicle-name {
                font-size: 18px !important;
                text-align: center !important;
                margin-bottom: 20px !important;
            }

            .vehicle-specs {
                display: block !important;
                text-align: left !important;
                margin-top: 15px !important;
            }

            .spec-item {
                background-color: #f8f9fa !important;
                padding: 12px !important;
                margin-bottom: 8px !important;
                border-radius: 4px !important;
                border: 1px solid #e9ecef !important;
                display: block !important;
                width: calc(100% - 24px) !important;
            }

            .info-grid {
                grid-template-columns: 1fr !important;
                gap: 10px !important;
            }

            .content, .booking-info, .billing-section {
                padding: 15px !important;
            }

            .header {
                padding: 20px 15px !important;
            }

            .header h1 {
                font-size: 22px !important;
            }

            .pricing-table {
                font-size: 14px !important;
            }

            .pricing-table th,
            .pricing-table td {
                padding: 8px !important;
            }
        }
    </style>
</head>
<body>
<div class="email-container">
    <!-- Header -->
    <div class="header">
        <p style="margin: 10px 0 0 0; font-size: 18px;">Commande n°<?php echo $order->get_order_number(); ?></p>
    </div>

    <!-- Content -->
    <div class="content">
        <!-- Informations de réservation -->
        <div class="booking-info">
            <h2 class="section-title">📅 Détails de votre location</h2>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Départ</strong>
                    <?php echo date('d/m/Y à H:i', strtotime($booking->start_date)); ?><br>
                    <em><?php echo esc_html($booking->start_location); ?></em>
                </div>
                <div class="info-item">
                    <strong>Retour</strong>
                    <?php echo date('d/m/Y à H:i', strtotime($booking->end_date)); ?><br>
                    <em><?php echo esc_html($booking->return_agency); ?></em>
                </div>
                <div class="info-item">
                    <strong>Durée</strong>
                    <?php echo $vehicle_data['rental_days']; ?> jour<?php echo $vehicle_data['rental_days'] > 1 ? 's' : ''; ?>
                </div>
                <div class="info-item">
                    <strong>Type de location</strong>
                    <?php echo ucfirst($booking->type_location); ?>
                </div>
            </div>
        </div>

        <!-- Véhicule -->
        <?php if ($vehicle): ?>
            <div class="vehicle-section">
                <h2 class="section-title">🚗 Votre véhicule</h2>
                <div class="vehicle-card">
                    <?php if ($vehicle->image_id): ?>
                        <img src="<?php echo wp_get_attachment_url($vehicle->image_id); ?>" alt="<?php echo esc_attr($vehicle->name); ?>" class="vehicle-image">
                    <?php endif; ?>
                    <div class="vehicle-details">
                        <div class="vehicle-name"><?php echo esc_html($vehicle->name); ?></div>
                        <div class="vehicle-specs">
                            <div class="spec-item"><strong>Type:</strong> <?php echo esc_html($vehicle->type); ?></div>
                            <div class="spec-item"><strong>Places:</strong> <?php echo $vehicle->seats; ?></div>
                            <div class="spec-item"><strong>Portes:</strong> <?php echo $vehicle->doors; ?></div>
                            <div class="spec-item"><strong>Transmission:</strong> <?php echo esc_html($vehicle->transmission); ?></div>
                            <div class="spec-item"><strong>Carburant:</strong> <?php echo esc_html($vehicle->fuel_type); ?></div>
                            <div class="spec-item"><strong>Climatisation:</strong> <?php echo $vehicle->air_conditioning ? 'Oui' : 'Non'; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Récapitulatif des prix -->
        <div class="pricing-section">
            <h2 class="section-title">💰 Récapitulatif des prix</h2>
            <table class="pricing-table">
                <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: right;">Prix</th>
                </tr>
                </thead>
                <tbody>
                <!-- Prix véhicule -->
                <?php if ($vehicle): ?>
                    <tr>
                        <td><?php echo esc_html($vehicle->name); ?> (<?php echo $vehicle_data['rental_days']; ?> jour<?php echo $vehicle_data['rental_days'] > 1 ? 's' : ''; ?>)</td>
                        <td style="text-align: right;"><?php echo number_format($vehicle->price_per_day * $vehicle_data['rental_days'], 2); ?>€</td>
                    </tr>
                <?php endif; ?>

                <!-- Assurance -->
                <?php if ($insurance): ?>
                    <tr>
                        <td>Assurance <?php echo esc_html($insurance->name); ?></td>
                        <td style="text-align: right;"><?php echo number_format($insurance->price_per_day * $vehicle_data['rental_days'], 2); ?>€</td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td>Assurance Standard</td>
                        <td style="text-align: right;">Incluse</td>
                    </tr>
                <?php endif; ?>

                <!-- Options -->
                <?php
                $fees = $order->get_fees();
                if (!empty($fees)):
                    foreach ($fees as $fee):
                        $fee_name = $fee->get_name();
                        $is_insurance = (strpos(strtolower($fee_name), 'assurance') !== false);
                        if (!$is_insurance):
                            ?>
                            <tr>
                                <td><?php echo esc_html($fee->get_name()); ?></td>
                                <td style="text-align: right;"><?php echo number_format($fee->get_amount(), 2); ?>€</td>
                            </tr>
                        <?php
                        endif;
                    endforeach;
                endif;
                ?>

                <!-- Total -->
                <tr class="total-row">
                    <td><strong>TOTAL</strong></td>
                    <td style="text-align: right;"><strong><?php echo $order->get_formatted_order_total(); ?></strong></td>
                </tr>
                </tbody>
            </table>
        </div>

        <!-- Adresse de facturation -->
        <div class="billing-section">
            <h2 class="section-title">📋 Adresse de facturation</h2>
            <div style="background: white; padding: 15px; border-radius: 5px;">
                <strong><?php echo $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(); ?></strong><br>
                <?php if ($order->get_billing_company()): ?>
                    <?php echo esc_html($order->get_billing_company()); ?><br>
                <?php endif; ?>
                <?php echo esc_html($order->get_billing_address_1()); ?><br>
                <?php if ($order->get_billing_address_2()): ?>
                    <?php echo esc_html($order->get_billing_address_2()); ?><br>
                <?php endif; ?>
                <?php echo esc_html($order->get_billing_postcode() . ' ' . $order->get_billing_city()); ?><br>
                <?php echo esc_html($order->get_billing_country()); ?><br>
                <?php if ($order->get_billing_phone()): ?>
                    <strong>Tél:</strong> <?php echo esc_html($order->get_billing_phone()); ?><br>
                <?php endif; ?>
                <strong>Email:</strong> <?php echo esc_html($order->get_billing_email()); ?>
            </div>
        </div>

        <!-- Instructions -->
        <div style="background-color: #e8f4f8; border: 1px solid #bee5eb; padding: 20px; border-radius: 5px; margin-top: 30px;">
            <h3 style="color: #0c5460; margin-top: 0;">📌 Informations importantes</h3>
            <ul style="margin: 0; padding-left: 20px;">
                <li>Veuillez vous présenter avec une pièce d'identité valide et votre permis de conduire</li>
                <li>Arrivez 15 minutes avant l'heure de prise en charge</li>
                <li>Un état des lieux sera effectué au départ et au retour</li>
                <li>Pour toute question, contactez-nous à <a href="mailto:contact@ecoshuttlerent.fr">contact@ecoshuttlerent.fr</a></li>
            </ul>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p style="margin: 0;">
            <strong>Eco Shuttle Rent</strong><br>
            Pour toute question : <a href="mailto:contact@ecoshuttlerent.fr">contact@ecoshuttlerent.fr</a>
        </p>
    </div>
</div>
</body>
</html>