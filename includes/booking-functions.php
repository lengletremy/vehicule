<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Crée une nouvelle réservation
 */
function vb_create_booking($booking_data) {
    global $wpdb;
    $bookings_table = $wpdb->prefix . 'vb_bookings';
    $options_table = $wpdb->prefix . 'vb_booking_options';

    error_log('Données de réservation: ' . print_r($booking_data, true));

    // Vérifier la disponibilité du véhicule
    if (!vb_is_vehicle_available(
        $booking_data['vehicle_id'],
        $booking_data['start_datetime'],
        $booking_data['end_datetime']
    )) {
        return [
            'success' => false,
            'message' => 'Le véhicule n\'est pas disponible pour cette période.'
        ];
    }

    // Préparer les données pour l'insertion
    $data = [
        'vehicle_id' => intval($booking_data['vehicle_id']),
        'start_location' => sanitize_text_field($booking_data['start_location']),
        'start_date' => date('Y-m-d H:i:s', strtotime($booking_data['start_datetime'])),
        'end_date' => date('Y-m-d H:i:s', strtotime($booking_data['end_datetime'])),
        'return_agency' => sanitize_text_field($booking_data['return_agency']),
        'type_location' => sanitize_text_field($booking_data['type_location']),
        'over_25' => isset($booking_data['over_25']) ? 1 : 0,
        'insurance_type' => sanitize_text_field($booking_data['insurance_type'] ?? 'standard'),
        'total_price' => floatval($booking_data['total_price']),
        'created_at' => current_time('mysql'),
        'status' => 'pending'
    ];

    // Insérer la réservation
    $result = $wpdb->insert($bookings_table, $data);

    if ($result === false) {
        return [
            'success' => false,
            'message' => 'Une erreur s\'est produite lors de la création de la réservation.'
        ];
    }

    $booking_id = $wpdb->insert_id;

    // Ajouter les options si présentes
    if (!empty($booking_data['selected_options'])) {
        foreach ($booking_data['selected_options'] as $option_id) {
            $wpdb->insert($options_table, [
                'booking_id' => $booking_id,
                'option_id' => $option_id
            ]);
        }
    }
    if (!empty($booking_data['additional_drivers']) && intval($booking_data['additional_drivers']) > 0) {
        $count = intval($booking_data['additional_drivers']);
        for ($i = 0; $i < $count; $i++) {
            $wpdb->insert($options_table, [
                'booking_id' => $booking_id,
                'option_id' => 'additional_driver'
            ]);
        }
    }

    if (!empty($booking_data['baby_seats']) && intval($booking_data['baby_seats']) > 0) {
        $count = intval($booking_data['baby_seats']);
        for ($i = 0; $i < $count; $i++) {
            $wpdb->insert($options_table, [
                'booking_id' => $booking_id,
                'option_id' => 'baby_seat'
            ]);
        }
    }

    if (!empty($booking_data['booster_seats']) && intval($booking_data['booster_seats']) > 0) {
        $count = intval($booking_data['booster_seats']);
        for ($i = 0; $i < $count; $i++) {
            $wpdb->insert($options_table, [
                'booking_id' => $booking_id,
                'option_id' => 'booster_seat'
            ]);
        }
    }

    return [
        'success' => true,
        'message' => 'Réservation créée avec succès.',
        'booking_id' => $booking_id
    ];
}

/**
 * Gestion du processus de réservation
 */
function vb_handle_booking_submission() {
    // Vérifier le nonce pour la sécurité
    if (!isset($_POST['vb_booking_nonce']) || !wp_verify_nonce($_POST['vb_booking_nonce'], 'vb_book_vehicle')) {
        wp_die('La vérification de sécurité a échoué. Veuillez réessayer.', 'Erreur de sécurité', ['response' => 403]);
    }

    // Récupérer et valider les données
    $booking_data = [
        'vehicle_id' => isset($_POST['vehicle_id']) ? intval($_POST['vehicle_id']) : 0,
        'start_location' => isset($_POST['start_location']) ? sanitize_text_field($_POST['start_location']) : '',
        'start_datetime' => isset($_POST['start_datetime']) ? sanitize_text_field($_POST['start_datetime']) : '',
        'end_datetime' => isset($_POST['end_datetime']) ? sanitize_text_field($_POST['end_datetime']) : '',
        'return_agency' => isset($_POST['return_agency']) ? sanitize_text_field($_POST['return_agency']) : '',
        'type_location' => isset($_POST['type_location']) ? sanitize_text_field($_POST['type_location']) : '',
        'over_25' => isset($_POST['over_25']) ? (bool)$_POST['over_25'] : false,
        'insurance_type' => isset($_POST['insurance_type']) ? sanitize_text_field($_POST['insurance_type']) : 'standard'
    ];

    // Validation rapide
    if (!$booking_data['vehicle_id'] || empty($booking_data['start_datetime']) || empty($booking_data['end_datetime'])) {
        wp_die('Données de réservation incomplètes. Veuillez réessayer.', 'Données invalides', ['response' => 400]);
    }

    // Créer la réservation
    $result = vb_create_booking($booking_data);

    // Rediriger en fonction du résultat
    if ($result['success']) {
        // Créer une page de confirmation dans session
        if (!session_id()) {
            session_start();
        }
        $_SESSION['vb_booking_confirmation'] = [
            'booking_id' => $result['booking_id'],
            'message' => $result['message']
        ];

        // Rediriger vers la page de confirmation
        wp_redirect(get_permalink(get_option('vb_confirmation_page')) ?: home_url('/confirmation-reservation/'));
        exit;
    } else {
        // En cas d'erreur, rediriger avec message d'erreur
        wp_redirect(add_query_arg('booking_error', urlencode($result['message']), wp_get_referer() ?: home_url()));
        exit;
    }
}

// Enregistrer les hooks pour traiter la réservation
add_action('admin_post_vb_book_vehicle', 'vb_handle_booking_submission');
add_action('admin_post_nopriv_vb_book_vehicle', 'vb_handle_booking_submission');