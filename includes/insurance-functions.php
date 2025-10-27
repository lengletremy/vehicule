<?php
function vb_initialize_insurance_data() {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    // Vérifier si la table existe et si elle est vide
    $count = $wpdb->get_var("SELECT COUNT(*) FROM $table");

    if ($count == 0) {
        // Ajouter les assurances par défaut
        $default_insurances = [
            [
                'name' => 'Protection standard',
                'slug' => 'standard',
                'price_per_day' => 0,
                'description' => 'Inclus dans le prix de location',
                'features' => "Franchise de 1 600 € en cas de sinistre\nFranchise de 1 600 € en cas de vol\nDépannage non compris\nReste à charge maximal de 1 800 € par incident",
                'is_default' => 1
            ],
            [
                'name' => 'Cover',
                'slug' => 'cover',
                'price_per_day' => 27,
                'description' => 'Protection intermédiaire',
                'features' => "Rachat total de franchise\nPas de franchise à payer en cas de sinistre ou de vol\nAssistance dépannage non incluse",
                'is_default' => 0
            ],
            [
                'name' => 'Cover Max',
                'slug' => 'cover_max',
                'price_per_day' => 33,
                'description' => 'Protection maximale',
                'features' => "Rachat total de franchise\nPas de franchise à payer en cas de sinistre ou de vol\nAssistance dépannage incluse",
                'is_default' => 0
            ]
        ];

        foreach ($default_insurances as $insurance) {
            $wpdb->insert($table, $insurance);
        }
    }
}

function vb_get_all_insurances() {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    return $wpdb->get_results("SELECT * FROM $table ORDER BY price_per_day ASC");
}

function vb_get_insurance_by_id($id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
}

function vb_get_insurance_by_slug($slug) {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE slug = %s", $slug));
}

function vb_get_default_insurance() {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    return $wpdb->get_row("SELECT * FROM $table WHERE is_default = 1");
}