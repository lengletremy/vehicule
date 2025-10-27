<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Récupère tous les véhicules
 */
function vb_get_all_vehicles() {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';

    return $wpdb->get_results("SELECT * FROM $vehicles_table ORDER BY type, name");
}

/**
 * Récupère un véhicule par son ID
 */
function vb_get_vehicle_by_id($vehicle_id) {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';

    return $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $vehicles_table WHERE id = %d",
        $vehicle_id
    ));
}

/**
 * Trouve les véhicules disponibles selon les critères
 */
function vb_find_available_vehicles($search_data) {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';

    // Vérifier la disponibilité avec la fonction du calendrier
    $available_vehicle_ids = vb_calendar_get_available_vehicle_ids(
        $search_data['start_datetime'],
        $search_data['end_datetime']
    );

    if (empty($available_vehicle_ids)) {
        return [];
    }

    // Convertir le tableau d'IDs en chaîne formatée pour SQL
    $id_list = implode(',', array_map('intval', $available_vehicle_ids));

    // Récupérer les détails des véhicules disponibles
    $available_vehicles = $wpdb->get_results(
        "SELECT * FROM $vehicles_table
        WHERE id IN ($id_list)
        ORDER BY type, price_per_day"
    );

    // Calculer le prix total pour chaque véhicule
    foreach ($available_vehicles as &$vehicle) {
        $price_data = vb_calculate_price($vehicle, $search_data);
        $vehicle->total_price = $price_data['total_price'];
        $vehicle->price_details = $price_data['price_details'];
    }

    return $available_vehicles;
}

/**
 * Calcule le prix total de location
 */
function vb_calculate_price($vehicle, $search_data) {
    // Prix de base par jour
    $price_per_day = floatval($vehicle->price_per_day);

    // Calculer le nombre de jours de location
    $start_date = new DateTime($search_data['start_datetime']);
    $end_date = new DateTime($search_data['end_datetime']);
    $interval = $start_date->diff($end_date);
    $days = $interval->days;

    // Si la réservation est de moins d'une journée, on compte pour 1 jour minimum
    if ($days < 1) {
        $days = 1;
    }

    // Prix de base pour la durée
    $base_price = $price_per_day * $days;

    // Frais supplémentaires pour le retour dans une autre agence
    $agency_fee = 0;
    if ($search_data['return_agency'] !== 'Blois') {
        $agency_fee = 50.0; // 50€ pour un retour à Tours ou Orleans
    }

    // Prix total
    $total_price = $base_price + $agency_fee;

    return [
        'total_price' => $total_price,
        'price_details' => [
            'base_price' => $base_price,
            'price_per_day' => $price_per_day,
            'days' => $days,
            'agency_fee' => $agency_fee
        ]
    ];
}