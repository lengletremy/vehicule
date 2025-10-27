<?php
/**
 * Template d'email de nouvelle réservation pour l'agence (HTML)
 */

if (!defined('ABSPATH')) {
    exit;
}

// Récupération des données
$vehicle = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}vb_vehicles WHERE id = %d",
    $vehicle_data['vehicle_id']
));

$insurance = null;
if ($insurance_slug && $insurance_slug !== 'standard') {
    $insurance = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}vb_insurances WHERE slug = %s",
        $insurance_slug
    ));
}

// Récupérer les conducteurs supplémentaires
$additional_drivers = [];
if ($options_quantities && isset($options_quantities['additional_driver']) && $options_quantities['additional_driver'] > 0) {
    for ($i = 1; $i <= $options_quantities['additional_driver']; $i++) {
        if (isset($customer_data['driver_' . $i . '_first_name'])) {
            $additional_drivers[] = [
                'first_name' => $customer_data['driver_' . $i . '_first_name'],
                'last_name' => $customer_data['driver_' . $i . '_last_name'],
                'email' => $customer_data['driver_' . $i . '_email'],
                'phone' => $customer_data['driver_' . $i . '_phone'],
                'birth_date' => $customer_data['driver_' . $i . '_birth_date'],
                'license_date' => $customer_data['driver_' . $i . '_license_date']
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle réservation - Commande <?php echo $order->get_order_number(); ?></title>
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
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
            background-color: #ffffff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .header {
            background-color: #21408E;
            border-radius: 8px;
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            text-align: center;
            color: white !important;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .urgent-notice {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            margin: 20px;
            border-radius: 5px;
            font-weight: bold;
            text-align: center;
        }

        .content {
            padding: 30px;
        }

        .booking-info {
            background-color: #f8f9fa;
            border-left: 4px solid #13B40C;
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
            margin-bottom: 8px;
        }

        .info-item strong {
            color: #13B40C;
            display: block;
            margin-bottom: 5px;
        }

        .section-title {
            color: #13B40C;
            font-size: 20px;
            margin-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 5px;
        }

        .customer-section {
            background-color: #e8f4f8;
            border: 1px solid #bee5eb;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }

        .driver-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .driver-name {
            font-size: 18px;
            font-weight: bold;
            color: #13B40C;
            margin-bottom: 10px;
        }

        .driver-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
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
            color: #13B40C;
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
            color: #13B40C;
            font-weight: bold;
        }

        .total-row {
            background-color: #13B40C;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .documents-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-top: 30px;
        }

        .document-list {
            list-style: none;
            padding: 0;
        }

        .document-list li {
            background: white;
            margin: 10px 0;
            padding: 10px 15px;
            border-radius: 5px;
            border-left: 3px solid #13B40C;
        }

        .footer {
            background-color: #13B40C;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .admin-actions {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 20px;
            border-radius: 5px;
            margin: 30px 0;
        }

        .admin-actions h3 {
            color: #155724;
            margin-top: 0;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #13B40C;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-bottom: 30px;
        }

        .btn-secondary {
            background-color: #6c757d;
        }

        @media (max-width: 600px) {
            .email-container {
                margin: 0;
                width: 100%;
            }

            .vehicle-card {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="email-container">
    <!-- Header -->
    <div class="header">
        <h1>NOUVELLE RÉSERVATION</h1>
        <p style="margin: 10px 0 0 0; font-size: 18px;">Commande n°<?php echo $order->get_order_number(); ?></p>
    </div>

    <!-- Notice urgente -->
    <div class="urgent-notice">
        ⚠️  Action requise : Vérifier la réservation, les documents et le paiement.
    </div>

    <!-- Content -->
    <div class="content">
        <!-- Informations de réservation -->
        <div class="booking-info">
            <h2 class="section-title">📅 Détails de la location</h2>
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
                <div class="info-item">
                    <strong>Date de commande</strong>
                    <?php echo $order->get_date_created()->date('d/m/Y à H:i'); ?>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <a href="<?php echo admin_url('admin.php?page=wc-orders&action=edit&id=' . $order->get_id()); ?>" class="btn">Voir la réservation</a>
        </div>

        <!-- Informations client -->
        <div class="customer-section">
            <h2 class="section-title">👤 Conducteur principal</h2>
            <div class="driver-card">
                <div class="driver-name"><?php echo esc_html($customer_data['main_first_name'] . ' ' . $customer_data['main_last_name']); ?></div>
                <div class="driver-details">
                    <div><strong>Email:</strong> <?php echo esc_html($customer_data['main_email']); ?></div>
                    <div><strong>Téléphone:</strong> <?php echo esc_html($customer_data['main_phone']); ?></div>
                    <div><strong>Date de naissance:</strong> <?php echo date('d/m/Y', strtotime($customer_data['main_birth_date'])); ?></div>
                    <div><strong>Permis obtenu le:</strong> <?php echo date('d/m/Y', strtotime($customer_data['main_license_date'])); ?></div>
                </div>
                <div style="margin-top: 15px;">
                    <strong>Adresse:</strong><br>
                    <?php echo nl2br(esc_html($customer_data['main_address'])); ?>
                </div>
            </div>

            <!-- Conducteurs supplémentaires -->
            <?php if (!empty($additional_drivers)): ?>
                <h3 style="color: #13B40C; margin-top: 30px;">👥 Conducteurs supplémentaires</h3>
                <?php foreach ($additional_drivers as $index => $driver): ?>
                    <div class="driver-card">
                        <div class="driver-name">Conducteur <?php echo $index + 2; ?> : <?php echo esc_html($driver['first_name'] . ' ' . $driver['last_name']); ?></div>
                        <div class="driver-details">
                            <div><strong>Email:</strong> <?php echo esc_html($driver['email']); ?></div>
                            <div><strong>Téléphone:</strong> <?php echo esc_html($driver['phone']); ?></div>
                            <div><strong>Date de naissance:</strong> <?php echo date('d/m/Y', strtotime($driver['birth_date'])); ?></div>
                            <div><strong>Permis obtenu le:</strong> <?php echo date('d/m/Y', strtotime($driver['license_date'])); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Véhicule -->
        <?php if ($vehicle): ?>
            <div class="vehicle-section">
                <h2 class="section-title">🚗 Véhicule à préparer</h2>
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
            <h2 class="section-title">💰 Récapitulatif financier</h2>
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
                    <td><strong>TOTAL ENCAISSÉ</strong></td>
                    <td style="text-align: right;"><strong><?php echo $order->get_formatted_order_total(); ?></strong></td>
                </tr>
                </tbody>
            </table>
        </div>

        <!-- Adresse de facturation -->
        <div style="background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin-top: 30px;">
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

        <!-- Documents à vérifier -->
        <div class="documents-section">
            <h2 class="section-title">📎 Documents clients joints</h2>
            <p><strong>⚠️ Vérifier attentivement tous les documents avant la remise du véhicule</strong></p>

            <h4>Conducteur principal :</h4>
            <ul class="document-list">
                <li>📄 Pièce d'identité (CNI/Passeport)</li>
                <li>🚗 Permis de conduire</li>
                <li>🏠 Justificatif de domicile</li>
            </ul>

            <?php if (!empty($additional_drivers)): ?>
                <h4>Conducteurs supplémentaires :</h4>
                <?php foreach ($additional_drivers as $index => $driver): ?>
                    <p><strong>Conducteur <?php echo $index + 2; ?> (<?php echo esc_html($driver['first_name'] . ' ' . $driver['last_name']); ?>) :</strong></p>
                    <ul class="document-list">
                        <li>📄 Pièce d'identité (CNI/Passeport)</li>
                        <li>🚗 Permis de conduire</li>
                    </ul>
                <?php endforeach; ?>
            <?php endif; ?>

            <p style="margin-top: 20px; padding: 10px; background: #fff3cd; border-radius: 5px;">
                <strong>Note :</strong> Les documents sont disponibles en pièces jointes de cet email ou sur <a href="<?php echo admin_url('admin.php?page=wc-orders&action=edit&id=' . $order->get_id()); ?>">la page de la commande</a>.
            </p>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p style="margin: 0;">
            <strong>Eco Shuttle Rent - Contact</strong>
        </p>
    </div>
</div>
</body>
</html>