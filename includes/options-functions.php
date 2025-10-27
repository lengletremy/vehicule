<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Récupère toutes les options
 */
function vb_get_all_options() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'vb_options';
    return $wpdb->get_results("SELECT * FROM $table_name ORDER BY id ASC");
}
function vb_get_options_by_category() {
    $options = vb_get_all_options();
    error_log('Options récupérées : ' . print_r($options, true));
    $result = [];

    foreach ($options as $option) {
        $category = !empty($option->category) ? $option->category : 'Options';

        if (!isset($result[$category])) {
            $result[$category] = [
                'emoji' => !empty($option->emoji) ? $option->emoji : '🔧',
                'category' => $category,
                'options' => []
            ];
        }

        $result[$category]['options'][$option->slug] = [
            'name' => $option->name,
            'description' => $option->description,
            'price' => (float)$option->price,
            'per_day' => (bool)$option->per_day,
            'is_counter' => (bool)$option->is_counter,
            'is_popular' => (bool)$option->is_popular,
            'emoji' => $option->emoji,
            'slug' => $option->slug
        ];
    }

    return $result;
}