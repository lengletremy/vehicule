<?php

if (!defined('ABSPATH')) {
    exit;
}

function vb_create_tables() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    // 1. SUPPRIMER TOUTES LES CLÉS ÉTRANGÈRES D'ABORD
    $tables_to_clean = [
        $wpdb->prefix . 'vb_bookings',
        $wpdb->prefix . 'vb_availability',
        $wpdb->prefix . 'vb_booking_options'
    ];

    foreach ($tables_to_clean as $table) {
        $constraints = $wpdb->get_results("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = '$table'
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($constraints as $constraint) {
            $wpdb->query("ALTER TABLE $table DROP FOREIGN KEY {$constraint->CONSTRAINT_NAME}");
        }
    }

    // 2. CRÉER/MODIFIER LES TABLES SANS CONTRAINTES
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';
    $vehicles_sql = "CREATE TABLE $vehicles_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        type varchar(50) NOT NULL,
        name varchar(255) NOT NULL,
        price_per_day decimal(10,2) NOT NULL,
        image_url varchar(255) DEFAULT NULL,
        seats int(11) DEFAULT 5,
        doors int(11) DEFAULT 5,
        transmission varchar(50) DEFAULT 'Manuelle',
        air_conditioning tinyint(1) DEFAULT 1,
        fuel_type varchar(50) DEFAULT 'Essence',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        quantity int(11) DEFAULT 1,
        image_id bigint(20) DEFAULT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    $bookings_table = $wpdb->prefix . 'vb_bookings';
    $bookings_sql = "CREATE TABLE $bookings_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        vehicle_id int(11) NOT NULL,
        start_location varchar(255) NOT NULL,
        start_date datetime NOT NULL,
        end_date datetime NOT NULL,
        return_agency varchar(255) NOT NULL,
        type_location varchar(50) DEFAULT 'loisir',
        over_25 tinyint(1) DEFAULT 0,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        wc_order_id int(11) DEFAULT NULL,
        insurance_type varchar(50) DEFAULT 'standard',
        total_price decimal(10,2) NOT NULL,
        status varchar(50) DEFAULT 'pending',
        woocommerce_order_id int(11) DEFAULT NULL,
        customer_name varchar(255) DEFAULT NULL,
        customer_email varchar(255) DEFAULT NULL,
        customer_phone varchar(50) DEFAULT NULL,
        payment_type varchar(50) DEFAULT 'online',
        PRIMARY KEY (id),
        INDEX idx_vehicle_id (vehicle_id),
        INDEX idx_dates (start_date, end_date),
        INDEX idx_wc_order (woocommerce_order_id)
    ) $charset_collate;";

    $availability_table = $wpdb->prefix . 'vb_availability';
    $availability_sql = "CREATE TABLE $availability_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        vehicle_id int(11) NOT NULL,
        start_date datetime NOT NULL,
        end_date datetime NOT NULL,
        status varchar(50) NOT NULL,
        booking_id int(11) DEFAULT NULL,
        date date DEFAULT NULL,
        is_booked tinyint(1) DEFAULT 0,
        PRIMARY KEY (id),
        INDEX idx_vehicle_date (vehicle_id, date)
    ) $charset_collate;";

    $booking_options_table = $wpdb->prefix . 'vb_booking_options';
    $booking_options_sql = "CREATE TABLE $booking_options_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        booking_id int(11) NOT NULL,
        option_id varchar(50) NOT NULL,
        quantity int(11) DEFAULT 1,
        option_slug varchar(50) NOT NULL,
        option_name varchar(255) NOT NULL,
        price decimal(10,2) DEFAULT 0.00,
        PRIMARY KEY (id),
        INDEX idx_booking_id (booking_id)
    ) $charset_collate;";

    $options_table = $wpdb->prefix . 'vb_options';
    $options_sql = "CREATE TABLE $options_table (
        id varchar(50) NOT NULL,
        name varchar(255) NOT NULL,
        slug varchar(50) NOT NULL,
        category varchar(50) DEFAULT NULL,
        emoji varchar(10) DEFAULT '',
        description text,
        price decimal(10,2) NOT NULL DEFAULT 0.00,
        per_day tinyint(1) NOT NULL DEFAULT 0,
        is_counter tinyint(1) NOT NULL DEFAULT 0,
        is_popular tinyint(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug),
        UNIQUE KEY unique_slug (slug)
    ) $charset_collate;";

    $insurances_table = $wpdb->prefix . 'vb_insurances';
    $insurances_sql = "CREATE TABLE $insurances_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        slug varchar(50) NOT NULL,
        price_per_day decimal(10,2) NOT NULL,
        description text,
        features longtext,
        is_default tinyint(1) DEFAULT 0,
        PRIMARY KEY (id),
        UNIQUE KEY slug (slug)
    ) $charset_collate;";

    $secondary_drivers_table = $wpdb->prefix . 'vb_secondary_drivers';
    $secondary_drivers_sql = "CREATE TABLE $secondary_drivers_table (
        id int(11) NOT NULL AUTO_INCREMENT,
        booking_id int(11) NOT NULL,
        first_name varchar(100) NOT NULL,
        last_name varchar(100) NOT NULL,
        birth_date date NOT NULL,
        license_date date NOT NULL,
        phone varchar(20) DEFAULT NULL,
        email varchar(100) DEFAULT NULL,
        license_document_id bigint(20) DEFAULT NULL,
        id_document_id bigint(20) DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        INDEX idx_booking_id (booking_id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($vehicles_sql);
    dbDelta($bookings_sql);
    dbDelta($availability_sql);
    dbDelta($booking_options_sql);
    dbDelta($options_sql);
    dbDelta($insurances_sql);
    dbDelta($secondary_drivers_sql);
}