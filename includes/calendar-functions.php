<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Récupère les IDs des véhicules disponibles avec gestion des quantités
 */
function vb_calendar_get_available_vehicle_ids($start_datetime, $end_datetime) {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';
    $bookings_table = $wpdb->prefix . 'vb_bookings';

    // Formater les dates pour MySQL
    $start_datetime = date('Y-m-d H:i:s', strtotime($start_datetime));
    $end_datetime = date('Y-m-d H:i:s', strtotime($end_datetime));

    // Obtenir tous les véhicules avec leurs quantités
    $all_vehicles = $wpdb->get_results(
        "SELECT id, quantity FROM $vehicles_table"
    );

    $available_vehicle_ids = [];

    foreach ($all_vehicles as $vehicle) {
        // Compter les réservations qui se chevauchent avec la période demandée
        $booked_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $bookings_table
            WHERE vehicle_id = %d AND (
                (start_date < %s AND end_date > %s) OR
                (start_date >= %s AND start_date < %s) OR  
                (end_date > %s AND end_date <= %s)
            )",
            $vehicle->id,
            $end_datetime, $start_datetime,
            $start_datetime, $end_datetime,
            $start_datetime, $end_datetime
        ));

        // Si le nombre de réservations est inférieur à la quantité disponible
        if ($booked_count < $vehicle->quantity) {
            $available_vehicle_ids[] = $vehicle->id;
        }
    }

    return $available_vehicle_ids;
}

/**
 * Vérifie si un véhicule spécifique est disponible pendant une période donnée
 */
function vb_is_vehicle_available($vehicle_id, $start_datetime, $end_datetime) {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';
    $bookings_table = $wpdb->prefix . 'vb_bookings';

    // Formater les dates pour MySQL
    $start_datetime = date('Y-m-d H:i:s', strtotime($start_datetime));
    $end_datetime = date('Y-m-d H:i:s', strtotime($end_datetime));

    // Récupérer la quantité disponible pour ce véhicule
    $vehicle_quantity = $wpdb->get_var($wpdb->prepare(
        "SELECT quantity FROM $vehicles_table WHERE id = %d",
        $vehicle_id
    ));

    if (!$vehicle_quantity) {
        return false; // Véhicule n'existe pas
    }

    // Compter les réservations qui chevauchent la période demandée
    $overlapping_bookings = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $bookings_table
        WHERE vehicle_id = %d AND (
            (start_date < %s AND end_date > %s) OR
            (start_date >= %s AND start_date < %s) OR
            (end_date > %s AND end_date <= %s)
        )",
        $vehicle_id,
        $end_datetime, $start_datetime,
        $start_datetime, $end_datetime,
        $start_datetime, $end_datetime
    ));

    // Vérifier s'il reste de la place
    return ($overlapping_bookings < $vehicle_quantity);
}

/**
 * Génère un tableau de disponibilités pour l'affichage d'un calendrier
 */
function vb_generate_availability_calendar($vehicle_id, $month, $year) {
    global $wpdb;
    $bookings_table = $wpdb->prefix . 'vb_bookings';

    // Début et fin du mois
    $start_date = sprintf('%d-%02d-01', $year, $month);
    $end_date = date('Y-m-t', strtotime($start_date));

    // Récupérer toutes les réservations pour ce véhicule pendant le mois
    $bookings = $wpdb->get_results($wpdb->prepare(
        "SELECT start_date, end_date FROM $bookings_table
        WHERE vehicle_id = %d AND (
            (start_date <= %s AND end_date >= %s) OR
            (start_date >= %s AND start_date <= %s) OR
            (end_date >= %s AND end_date <= %s)
        )",
        $vehicle_id,
        $end_date, $start_date,
        $start_date, $end_date,
        $start_date, $end_date
    ));

    // Générer un calendrier avec disponibilités
    $calendar = [];
    $current_date = new DateTime($start_date);
    $last_date = new DateTime($end_date);

    while ($current_date <= $last_date) {
        $date_str = $current_date->format('Y-m-d');
        $is_available = true;

        // Vérifier si cette date est dans une période de réservation
        foreach ($bookings as $booking) {
            $booking_start = new DateTime($booking->start_date);
            $booking_end = new DateTime($booking->end_date);

            if ($current_date >= $booking_start && $current_date <= $booking_end) {
                $is_available = false;
                break;
            }
        }

        $calendar[$date_str] = [
            'day' => $current_date->format('j'),
            'weekday' => $current_date->format('N'),
            'available' => $is_available,
        ];

        $current_date->modify('+1 day');
    }

    return $calendar;
}

/**
 * Marque les jours comme réservés lorsqu'une réservation est créée
 */
function vb_update_vehicle_availability($vehicle_id, $start_date, $end_date) {
    global $wpdb;
    $availability_table = $wpdb->prefix . 'vb_availability';

    // Convertir en objets DateTime
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $interval = DateInterval::createFromDateString('1 day');
    $period = new DatePeriod($start, $interval, $end->modify('+1 day'));

    // Parcourir chaque jour de la période et marquer comme réservé
    foreach ($period as $dt) {
        $current_date = $dt->format('Y-m-d');

        // Vérifier si une entrée existe déjà pour cette date et ce véhicule
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $availability_table WHERE vehicle_id = %d AND date = %s",
            $vehicle_id, $current_date
        ));

        if ($existing) {
            // Mise à jour de l'entrée existante
            $wpdb->update(
                $availability_table,
                [
                    'is_booked' => 1,
                    'status' => 'booked'
                ],
                [
                    'id' => $existing
                ],
                ['%d', '%s'],
                ['%d']
            );
        } else {
            // Insérer une nouvelle entrée
            $wpdb->insert(
                $availability_table,
                [
                    'vehicle_id' => $vehicle_id,
                    'date' => $current_date,
                    'is_booked' => 1,
                    'start_date' => $dt->format('Y-m-d 00:00:00'),
                    'end_date' => $dt->format('Y-m-d 23:59:59'),
                    'status' => 'booked'
                ],
                ['%d', '%s', '%d', '%s', '%s', '%s']
            );
        }
    }

    return true;
}


/**
 * Retourne le nombre d'exemplaires disponibles pour un véhicule
 */
function vb_get_vehicle_available_quantity($vehicle_id, $start_datetime, $end_datetime) {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';
    $bookings_table = $wpdb->prefix . 'vb_bookings';

    $start_datetime = date('Y-m-d H:i:s', strtotime($start_datetime));
    $end_datetime = date('Y-m-d H:i:s', strtotime($end_datetime));

    // Récupérer la quantité totale
    $total_quantity = $wpdb->get_var($wpdb->prepare(
        "SELECT quantity FROM $vehicles_table WHERE id = %d",
        $vehicle_id
    ));

    if (!$total_quantity) {
        return 0;
    }

    // Compter les réservations qui chevauchent
    $booked_quantity = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $bookings_table
        WHERE vehicle_id = %d AND (
            (start_date < %s AND end_date > %s) OR
            (start_date >= %s AND start_date < %s) OR
            (end_date > %s AND end_date <= %s)
        )",
        $vehicle_id,
        $end_datetime, $start_datetime,
        $start_datetime, $end_datetime,
        $start_datetime, $end_datetime
    ));

    return max(0, $total_quantity - $booked_quantity);
}

/**
 * Génère le HTML pour afficher un calendrier de disponibilité
 */
function vb_display_availability_calendar($vehicle_id, $month = null, $year = null) {
    if (!$month) $month = date('n');
    if (!$year) $year = date('Y');

    // Obtenir les données de disponibilité
    $availability = vb_generate_availability_calendar($vehicle_id, $month, $year);

    // Noms des jours de la semaine
    $weekdays = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];

    // Déterminer le premier jour du mois (1 = lundi, 7 = dimanche)
    $first_day_weekday = date('N', strtotime("$year-$month-01"));

    // Nombre de jours dans le mois
    $days_in_month = date('t', strtotime("$year-$month-01"));

    // Nom du mois
    $month_name = date_i18n('F Y', strtotime("$year-$month-01"));

    $html = '<div class="vb-availability-calendar">';
    $html .= '<h3>' . esc_html($month_name) . '</h3>';
    $html .= '<table>';

    // En-tête avec les jours de la semaine
    $html .= '<tr>';
    foreach ($weekdays as $weekday) {
        $html .= '<th>' . esc_html($weekday) . '</th>';
    }
    $html .= '</tr>';

    // Corps du calendrier
    $html .= '<tr>';

    // Ajouter les cellules vides pour les jours avant le début du mois
    for ($i = 1; $i < $first_day_weekday; $i++) {
        $html .= '<td class="empty"></td>';
    }

    // Jours du mois
    $current_weekday = $first_day_weekday;
    for ($day = 1; $day <= $days_in_month; $day++) {
        $date = sprintf('%d-%02d-%02d', $year, $month, $day);
        $available = isset($availability[$date]) ? $availability[$date]['available'] : true;

        $class = $available ? 'available' : 'booked';

        $html .= '<td class="' . $class . '">' . $day . '</td>';

        // Nouvelle ligne après dimanche
        if ($current_weekday == 7) {
            $html .= '</tr>';
            if ($day < $days_in_month) {
                $html .= '<tr>';
            }
            $current_weekday = 1;
        } else {
            $current_weekday++;
        }
    }

    // Ajouter les cellules vides pour compléter la dernière semaine
    while ($current_weekday <= 7 && $current_weekday > 1) {
        $html .= '<td class="empty"></td>';
        $current_weekday++;
    }

    $html .= '</tr>';
    $html .= '</table>';
    $html .= '<div class="legend"><span class="available-dot"></span> Disponible <span class="booked-dot"></span> Réservé</div>';
    $html .= '</div>';

    return $html;
}