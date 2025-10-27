<?php

if (!defined('ABSPATH')) {
    exit;
}

function vb_admin_menu() {
    add_menu_page(
        'Gestion des locations',
        'Locations',
        'manage_options',
        'vb-vehicles',
        'vb_vehicles_page_callback',
        'dashicons-car',
        6
    );

    add_submenu_page(
        'vb-vehicles',
        'Gérer les véhicules',
        'Véhicules',
        'manage_options',
        'vb-vehicles',
        'vb_vehicles_page_callback'
    );

    add_submenu_page(
        'vb-vehicles',
        'Options supplémentaires',
        'Options',
        'manage_options',
        'vb-options',
        'vb_options_page_callback'
    );

    add_submenu_page(
        'vb-vehicles',
        'Gérer les assurances',
        'Assurances',
        'manage_options',
        'vb-insurances',
        'vb_insurances_page_callback'
    );

    add_submenu_page(
        'vb-vehicles',
        'Calendrier de disponibilité',
        'Disponibilités',
        'manage_options',
        'vb-availability',
        'vb_availability_page_callback'
    );
}

add_action('admin_menu', 'vb_admin_menu');

function vb_insurances_page_callback() {
    vb_insurance_admin_page();
}

function vb_availability_page_callback() {
    $current_month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
    $current_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

    $prev_month = $current_month == 1 ? 12 : $current_month - 1;
    $prev_year = $current_month == 1 ? $current_year - 1 : $current_year;
    $next_month = $current_month == 12 ? 1 : $current_month + 1;
    $next_year = $current_month == 12 ? $current_year + 1 : $current_year;

    $vehicles = vb_get_all_vehicles();

    $planning_data = vb_get_planning_data($current_month, $current_year);
    $month_name = date_i18n('F Y', mktime(0, 0, 0, $current_month, 1, $current_year));
    $days_in_month = date('t', mktime(0, 0, 0, $current_month, 1, $current_year));

    $vehicle_colors = vb_get_vehicle_colors();

    ?>
    <div class="wrap">
        <h1>Planning des véhicules - <?php echo esc_html($month_name); ?></h1>

        <div class="vb-planning-header">
            <div class="vb-navigation">
                <a href="?page=vb-availability&month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="button">
                    ← <?php echo date_i18n('F Y', mktime(0, 0, 0, $prev_month, 1, $prev_year)); ?>
                </a>
                <a href="?page=vb-availability&month=<?php echo date('n'); ?>&year=<?php echo date('Y'); ?>" class="button button-primary">
                    Aujourd'hui
                </a>
                <a href="?page=vb-availability&month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="button">
                    <?php echo date_i18n('F Y', mktime(0, 0, 0, $next_month, 1, $next_year)); ?> →
                </a>
            </div>
        </div>

        <?php
        // Traiter la synchronisation du stock
        if (isset($_GET['action']) && $_GET['action'] === 'sync_stock' && wp_verify_nonce($_GET['_wpnonce'], 'sync_stock')) {
            echo '<div class="notice notice-success"><p>Stock synchronisé avec succès!</p></div>';
        }
        ?>

        <div class="vb-planning-container">
            <div class="vb-planning-grid">
                <!-- En-tête avec les jours -->
                <div class="vb-planning-header-row">
                    <div class="vb-vehicle-header">Véhicule</div>
                    <?php for ($day = 1; $day <= $days_in_month; $day++):
                        $date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                        $weekday = date('w', strtotime($date));
                        $is_weekend = ($weekday == 0 || $weekday == 6);
                        $is_today = ($date == date('Y-m-d'));
                        ?>
                        <div class="vb-day-header <?php echo $is_weekend ? 'weekend' : ''; ?> <?php echo $is_today ? 'today' : ''; ?>">
                            <div class="day-number"><?php echo $day; ?></div>
                            <div class="day-name"><?php echo date_i18n('D', strtotime($date)); ?></div>
                        </div>
                    <?php endfor; ?>
                </div>

                <!-- Lignes des véhicules -->
                <?php foreach ($vehicles as $vehicle): ?>
                    <div class="vb-planning-row">
                        <div class="vb-vehicle-name" style="border-left: 4px solid <?php echo $vehicle_colors[$vehicle->name]; ?>">
                            <div class="vehicle-type"><?php echo esc_html($vehicle->name); ?></div>
                            <div class="vehicle-model"><?php echo esc_html($vehicle->type); ?></div>
                        </div>

                        <?php for ($day = 1; $day <= $days_in_month; $day++):
                            $date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                            $bookings = vb_get_bookings_for_vehicle_date($vehicle->id, $date, $planning_data);
                            $weekday = date('w', strtotime($date));
                            $is_weekend = ($weekday == 0 || $weekday == 6);
                            $is_today = ($date == date('Y-m-d'));

                            // Calculer la hauteur de cellule basée sur le nombre de réservations
                            $cell_height = count($bookings) > 0 ? (count($bookings) * 40) : 40;
                            ?>
                            <div class="vb-day-cell <?php echo $is_weekend ? 'weekend' : ''; ?> <?php echo $is_today ? 'today' : ''; ?>"
                                 data-vehicle-id="<?php echo $vehicle->id; ?>"
                                 data-date="<?php echo $date; ?>"
                                 style="min-height: <?php echo $cell_height; ?>px;">
                                <?php if (!empty($bookings)): ?>
                                    <?php foreach ($bookings as $index => $booking): ?>
                                        <?php if ($booking['is_start']): ?>
                                            <div class="vb-booking booking-<?php echo $index; ?>"
                                                 style="background-color: <?php echo $vehicle_colors[$vehicle->name]; ?>;
                                                         width: calc(<?php echo $booking['days_span']; ?> * 100% + <?= $booking['days_span']; ?> * 1.5px);
                                                         top: <?php echo 8 + ($booking['line_number'] * 40); ?>px;
                                                         cursor: pointer;"
                                                 onclick="window.open('<?php echo esc_url($booking['edit_url']); ?>', '_blank')"
                                                 title="<?php echo esc_attr($booking['customer_name']); ?> - <?php echo esc_attr($booking['dates']); ?> - Cliquer pour voir la commande">
                                                <div class="booking-info">
                                                    <span class="customer"><?php echo esc_html($booking['customer_name']); ?></span>
                                                    <span class="duration"><?php echo $booking['duration']; ?> jours</span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="vb-planning-legend">
            <h3>Légende</h3>
            <div class="legend-content">
                <div class="legend-section">
                    <?php foreach (array_unique(wp_list_pluck($vehicles, 'name')) as $name): ?>
                        <div class="legend-item">
                            <div class="legend-color" style="background-color: <?php echo $vehicle_colors[$name]; ?>"></div>
                            <span><?php echo esc_html($name); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <style>
            .vb-planning-header {
                margin-bottom: 20px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .vb-navigation {
                display: flex;
                gap: 10px;
                align-items: center;
            }

            .vb-sync-controls {
                display: flex;
                gap: 10px;
            }

            .vb-planning-container {
                background: white;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                overflow-x: auto;
                max-width: 100%;
            }

            .vb-planning-grid {
                min-width: 1200px;
                display: grid;
                grid-template-columns: 200px repeat(<?php echo $days_in_month; ?>, 1fr);
            }

            .vb-planning-header-row {
                display: contents;
            }

            .vb-vehicle-header {
                background: #f8f9fa;
                border: 1px solid #e9ecef;
                padding: 15px;
                font-weight: bold;
                position: sticky;
                left: 0;
                z-index: 10;
            }

            .vb-day-header {
                background: #f8f9fa;
                border: 1px solid #e9ecef;
                padding: 8px 4px;
                text-align: center;
                font-size: 11px;
                min-width: 35px;
            }

            .vb-day-header.weekend {
                background: #fff5f5;
            }

            .vb-day-header.today {
                background: #e3f2fd;
                font-weight: bold;
            }

            .day-number {
                font-weight: bold;
                font-size: 12px;
            }

            .day-name {
                font-size: 9px;
                color: #666;
                text-transform: uppercase;
            }

            .vb-planning-row {
                display: contents;
            }

            .vb-vehicle-name {
                background: white;
                border: 1px solid #e9ecef;
                padding: 15px;
                position: sticky;
                left: 0;
                z-index: 5;
                height: 100%; /* Hauteur à 100% pour s'adapter à la taille des cellules */
                box-sizing: border-box;
            }

            .vehicle-type {
                font-weight: bold;
                font-size: 13px;
                color: #333;
            }

            .vehicle-model {
                font-size: 11px;
                color: #666;
                margin-top: 2px;
            }

            .vehicle-stock {
                font-size: 10px;
                color: #007cba;
                margin-top: 2px;
                font-weight: bold;
            }

            .vb-day-cell {
                border: 1px solid #e9ecef;
                min-height: 40px; /* Hauteur minimale de base */
                position: relative;
                background: white;
                padding: 6px;
            }

            .vb-day-cell.weekend {
                background: #fafafa;
            }

            .vb-day-cell.today {
                background: #f0f8ff;
            }

            .vb-booking {
                position: absolute;
                left: 2px;
                height: 35px;
                border-radius: 4px;
                color: white;
                font-size: 11px;
                display: flex;
                align-items: center;
                padding: 0;
                box-shadow: 0 1px 3px rgba(0,0,0,0.2);
                z-index: 2;
            }

            .booking-info {
                display: flex;
                flex-direction: column;
                overflow: hidden;
                white-space: nowrap;
                margin-left: 10px;
            }

            .customer {
                font-weight: bold;
                font-size: 10px;
            }

            .duration {
                font-size: 9px;
                opacity: 0.9;
            }

            .vb-planning-legend {
                margin-top: 20px;
                padding: 15px;
                background: white;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }

            .vb-planning-legend h3 {
                margin-top: 0;
                margin-bottom: 15px;
            }

            .legend-content {
                display: flex;
                gap: 40px;
            }

            .legend-section {
                display: flex;
                gap: 40px;
            }

            .legend-section h4 {
                margin-bottom: 10px;
                color: #333;
            }

            .legend-item {
                display: flex;
                align-items: center;
                margin-bottom: 8px;
                gap: 8px;
            }

            .legend-color {
                width: 20px;
                height: 20px;
                border-radius: 4px;
            }
        </style>
    </div>
    <?php
}

function vb_get_vehicle_colors() {
    return [
        'Renault Trafic' => '#4CAF50',
        'Citroën C3' => '#2196F3',
        'Dacia Sandero' => '#FF9800',
        'Opel Corsa' => '#9C27B0'
    ];
}

function vb_get_planning_data($month, $year) {
    global $wpdb;

    $start_date = sprintf('%04d-%02d-01', $year, $month);
    $end_date = date('Y-m-t', strtotime($start_date));
    $bookings = [];

    // 1. Récupérer les réservations depuis notre table de réservations
    $bookings_table = $wpdb->prefix . 'vb_bookings';

    $query = $wpdb->prepare(
        "SELECT b.*, v.name as vehicle_name, v.type as vehicle_type
         FROM $bookings_table b
         LEFT JOIN {$wpdb->prefix}vb_vehicles v ON b.vehicle_id = v.id
         WHERE (b.start_date <= %s AND b.end_date >= %s) 
         OR (b.start_date >= %s AND b.start_date <= %s) 
         OR (b.end_date >= %s AND b.end_date <= %s)
         ORDER BY b.start_date",
        $end_date, $start_date,
        $start_date, $end_date,
        $start_date, $end_date
    );

    $db_bookings = $wpdb->get_results($query);

    foreach ($db_bookings as $booking) {
        $rental_start = new DateTime($booking->start_date);
        $rental_end = new DateTime($booking->end_date);
        $duration = $rental_start->diff($rental_end)->days + 1;

        $customer_name = 'Réservation #' . $booking->wc_order_id;

        $bookings[] = [
            'vehicle_id' => $booking->vehicle_id,
            'start_date' => $rental_start->format('Y-m-d'),
            'end_date' => $rental_end->format('Y-m-d'),
            'customer_name' => $customer_name,
            'duration' => $duration,
            'order_id' => $booking->wc_order_id ?: $booking->id,
            'booking_id' => $booking->id,
            'status' => $booking->status,
            'edit_url' => $booking->wc_order_id ?
                admin_url('admin.php?page=wc-orders&action=edit&id=' . $booking->wc_order_id) :
                admin_url('admin.php?page=vb-vehicles')
        ];
    }

    return $bookings;
}

function vb_get_bookings_for_vehicle_date($vehicle_id, $date, $planning_data) {
    $bookings = [];
    $current_date_obj = new DateTime($date);
    $current_month = $current_date_obj->format('n');
    $current_year = $current_date_obj->format('Y');
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $current_month, $current_year);

    // 🔥 NOUVEAU : Récupérer toutes les réservations pour ce véhicule ce mois-ci
    $vehicle_bookings = [];
    foreach ($planning_data as $booking) {
        if ($booking['vehicle_id'] == $vehicle_id) {
            $booking_start = new DateTime($booking['start_date']);
            $booking_end = new DateTime($booking['end_date']);

            // Si la réservation touche ce mois
            $month_start = new DateTime(sprintf('%04d-%02d-01', $current_year, $current_month));
            $month_end = new DateTime(sprintf('%04d-%02d-%02d', $current_year, $current_month, $days_in_month));

            if ($booking_start <= $month_end && $booking_end >= $month_start) {
                $vehicle_bookings[] = $booking;
            }
        }
    }

    // 🔥 ALGORITHME D'OPTIMISATION DES LIGNES
    $line_assignments = vb_optimize_booking_lines($vehicle_bookings, $current_month, $current_year);

    // Maintenant traiter uniquement pour la date demandée
    foreach ($vehicle_bookings as $booking) {
        $booking_start = new DateTime($booking['start_date']);
        $booking_end = new DateTime($booking['end_date']);

        if ($current_date_obj >= $booking_start && $current_date_obj <= $booking_end) {
            $is_start = ($current_date_obj->format('Y-m-d') == $booking_start->format('Y-m-d')) ||
                ($current_date_obj->format('j') == 1 && $booking_start < $current_date_obj);

            if ($is_start) {
                $end_in_current_month = clone $booking_end;
                if ($booking_end->format('Y-m') > $current_date_obj->format('Y-m')) {
                    $end_in_current_month = new DateTime(sprintf('%04d-%02d-%02d', $current_year, $current_month, $days_in_month));
                }

                $days_span = (int)$current_date_obj->diff($end_in_current_month)->format('%a') + 1;
                $line_number = $line_assignments[$booking['booking_id']] ?? 0;

                $bookings[] = [
                    'is_start' => true,
                    'customer_name' => $booking['customer_name'],
                    'duration' => $booking['duration'],
                    'dates' => $booking_start->format('d/m/Y') . ' - ' . $booking_end->format('d/m/Y'),
                    'width' => $days_span * 100,
                    'days_span' => $days_span,
                    'booking_id' => $booking['booking_id'],
                    'status' => $booking['status'],
                    'edit_url' => $booking['edit_url'],
                    'line_number' => $line_number // 🔥 NOUVEAU : numéro de ligne
                ];
            } else {
                $line_number = $line_assignments[$booking['booking_id']] ?? 0;
                $bookings[] = [
                    'is_start' => false,
                    'booking_id' => $booking['booking_id'],
                    'line_number' => $line_number
                ];
            }
        }
    }

    return $bookings;
}

/**
 * Optimise l'attribution des lignes pour éviter les chevauchements
 */
function vb_optimize_booking_lines($bookings, $month, $year) {
    if (empty($bookings)) return [];

    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $lines_occupation = []; // [line_number => [day1, day2, ...]]
    $assignments = []; // [booking_id => line_number]

    // Trier les réservations par date de début
    usort($bookings, function($a, $b) {
        return strtotime($a['start_date']) - strtotime($b['start_date']);
    });

    foreach ($bookings as $booking) {
        $booking_start = new DateTime($booking['start_date']);
        $booking_end = new DateTime($booking['end_date']);

        // Déterminer les jours occupés par cette réservation dans ce mois
        $occupied_days = [];
        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_day = new DateTime(sprintf('%04d-%02d-%02d', $year, $month, $day));
            if ($current_day >= $booking_start && $current_day <= $booking_end) {
                $occupied_days[] = $day;
            }
        }

        if (empty($occupied_days)) continue;

        // Trouver la première ligne disponible
        $line_found = false;
        $line_number = 0;

        while (!$line_found) {
            if (!isset($lines_occupation[$line_number])) {
                $lines_occupation[$line_number] = [];
            }

            // Vérifier si cette ligne est libre pour tous les jours nécessaires
            $can_use_line = true;
            foreach ($occupied_days as $day) {
                if (in_array($day, $lines_occupation[$line_number])) {
                    $can_use_line = false;
                    break;
                }
            }

            if ($can_use_line) {
                // Assigner cette ligne
                $assignments[$booking['booking_id']] = $line_number;
                $lines_occupation[$line_number] = array_merge($lines_occupation[$line_number], $occupied_days);
                $line_found = true;
            } else {
                $line_number++;
            }
        }
    }

    return $assignments;
}