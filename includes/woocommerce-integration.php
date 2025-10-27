<?php

if (!defined('ABSPATH')) {
    exit;
}


class VB_WooCommerce_Integration
{

    public function __construct()
    {
        add_action('init', array($this, 'init'));
        add_action('woocommerce_email', array($this, 'customize_rental_emails'));
        add_filter('woocommerce_email_attachments', array($this, 'add_rental_documents_attachments'), 10, 3);

    }

    public function init()
    {
        add_action('admin_post_vb_process_payment', array($this, 'process_rental_payment'));
        add_action('admin_post_nopriv_vb_process_payment', array($this, 'process_rental_payment'));

        // HOOK PRINCIPAL - woocommerce_new_order (PRIORITÉ 5 pour être avant tout)
        add_action('woocommerce_new_order', array($this, 'handle_order_creation_new'), 5, 2);

        // HOOKS DE FALLBACK
        add_action('woocommerce_checkout_create_order', array($this, 'save_rental_data_to_order'), 10, 2);
        add_action('woocommerce_checkout_order_processed', array($this, 'handle_order_creation'), 10, 3);
        add_action('woocommerce_thankyou', array($this, 'handle_order_creation_thankyou'), 10, 1);

        // HOOKS DE STATUT (garde-les au cas où)
        add_action('woocommerce_order_status_processing', array($this, 'handle_successful_payment'), 10, 1);
        add_action('woocommerce_order_status_completed', array($this, 'handle_successful_payment'), 10, 1);

        add_filter('woocommerce_checkout_fields', array($this, 'customize_checkout_fields'));
        add_action('woocommerce_checkout_before_order_review', array($this, 'display_rental_summary'));
        add_action('woocommerce_cart_calculate_fees', array($this, 'add_rental_fees'), 20);

        add_action('woocommerce_before_delete_order', array($this, 'handle_order_deletion'), 10, 2);
        add_action('wp_trash_post', array($this, 'handle_order_trash'), 10, 1);
        add_action('untrash_post', array($this, 'handle_order_untrash'), 10, 1);

        add_action('woocommerce_delete_order', array($this, 'handle_wc_order_deletion'), 10, 1);
        add_action('woocommerce_trash_order', array($this, 'handle_wc_order_trash'), 10, 1);

//        Enlever bouton ajout commande
        add_action('admin_footer', array($this, 'vb_remove_add_order_button_js'));

        add_action('admin_init', array($this, 'init_admin_metaboxes'));
    }

    public function process_rental_payment()
    {
        error_log('=== DEBUT PROCESS PAYMENT ===');

        // Vérifier le nonce
        if (!wp_verify_nonce($_POST['vb_payment_nonce'], 'vb_payment_process')) {
            error_log('Erreur de nonce dans process_rental_payment');
            wp_die('Erreur de sécurité');
        }

        if (!session_id()) {
            session_start();
        }

        // Récupérer les données de session
        $selected_vehicle = $_SESSION['vb_selected_vehicle'] ?? null;
        $selected_insurance = $_SESSION['vb_selected_insurance'] ?? 'standard';
        $selected_options = $_SESSION['vb_selected_options'] ?? [];
        $options_quantities = $_SESSION['vb_options_quantities'] ?? [];
        $total_price = floatval($_SESSION['vb_total_price'] ?? 0);

        if (!$selected_vehicle) {
            error_log('Erreur: Aucun véhicule sélectionné');
            wp_redirect(home_url());
            exit;
        }

        // Sauvegarder les données client et documents
        $uploaded_documents = $this->handle_document_uploads();
        $_SESSION['vb_customer_data'] = $this->sanitize_customer_data($_POST);
        $_SESSION['vb_uploaded_documents'] = $uploaded_documents;
        $_SESSION['vb_payment_type'] = sanitize_text_field($_POST['payment_type'] ?? 'online');

        // Sauvegarder dans la session WooCommerce
        if (function_exists('WC') && WC() && WC()->session) {
            WC()->session->set('vb_selected_vehicle', $selected_vehicle);
            WC()->session->set('vb_selected_insurance', $selected_insurance);
            WC()->session->set('vb_selected_options', $selected_options);
            WC()->session->set('vb_options_quantities', $options_quantities);
            WC()->session->set('vb_customer_data', $_SESSION['vb_customer_data']);
            WC()->session->set('vb_uploaded_documents', $uploaded_documents);
            WC()->session->set('vb_payment_type', $_SESSION['vb_payment_type']);
            error_log('✅ DONNÉES SAUVEGARDÉES DANS WC SESSION');
        }

        // Vider le panier
        if (function_exists('WC') && WC() && WC()->cart) {
            WC()->cart->empty_cart();
            error_log('Panier WooCommerce vidé');
        } else {
            if (function_exists('wc_load_cart')) {
                wc_load_cart();
            }
            if (WC() && WC()->cart) {
                WC()->cart->empty_cart();
                error_log('Panier WooCommerce vidé après initialisation');
            } else {
                error_log('ERREUR: Impossible d\'accéder au panier WooCommerce');
            }
        }

        // Créer la réservation dans vb_bookings
        global $wpdb;
        $booking_data = [
            'vehicle_id' => $selected_vehicle['vehicle_id'],
            'start_location' => $selected_vehicle['start_location'],
            'start_date' => $selected_vehicle['start_datetime'],
            'end_date' => $selected_vehicle['end_datetime'],
            'return_agency' => $selected_vehicle['return_agency'],
            'insurance_type' => $selected_insurance,
            'total_price' => $total_price,
            'customer_name' => sanitize_text_field($_POST['main_first_name'] . ' ' . $_POST['main_last_name']),
            'customer_email' => sanitize_email($_POST['main_email']),
            'customer_phone' => sanitize_text_field($_POST['main_phone']),
            'payment_type' => $_SESSION['vb_payment_type'],
            'status' => 'pending'
        ];
        $wpdb->insert($wpdb->prefix . 'vb_bookings', $booking_data);
        $booking_id = $wpdb->insert_id;
        error_log("Réservation créée : ID $booking_id");

        // Sauvegarder les options dans vb_booking_options
        $available_options = vb_get_options_by_category();
        // Options statiques
        foreach ($selected_options as $option_id) {
            foreach ($available_options as $category) {
                if (isset($category['options'][$option_id])) {
                    $option = $category['options'][$option_id];
                    $price = $option['per_day'] ? $option['price'] * $selected_vehicle['rental_days'] : $option['price'];
                    $wpdb->insert($wpdb->prefix . 'vb_booking_options', [
                        'booking_id' => $booking_id,
                        'option_id' => $option_id,
                        'option_slug' => $option['slug'],
                        'option_name' => $option['name'],
                        'price' => $price,
                        'quantity' => 1
                    ]);
                    error_log("Option statique ajoutée : $option_id");
                }
            }
        }

        // Options avec quantités
        foreach ($options_quantities as $option_id => $quantity) {
            if ($quantity > 0) {
                foreach ($available_options as $category) {
                    if (isset($category['options'][$option_id])) {
                        $option = $category['options'][$option_id];
                        $price = $option['per_day'] ? $option['price'] * $selected_vehicle['rental_days'] * $quantity : $option['price'] * $quantity;
                        $wpdb->insert($wpdb->prefix . 'vb_booking_options', [
                            'booking_id' => $booking_id,
                            'option_id' => $option_id,
                            'option_slug' => $option['slug'],
                            'option_name' => $option['name'],
                            'price' => $price,
                            'quantity' => $quantity
                        ]);
                        error_log("Option avec quantité ajoutée : $option_id (x$quantity)");
                    }
                }
            }
        }

        // Vérifier le type de paiement
        $payment_type = $_SESSION['vb_payment_type'] ?? 'online';
        if ($payment_type === 'agency') {
            // Paiement en agence : acompte de 25€
            $acompte_product_id = $this->create_or_get_acompte_product();
            $cart_item_key = WC()->cart->add_to_cart($acompte_product_id, 1, 0, [], [
                'is_rental_acompte' => true,
                'rental_data' => [
                    'vehicle' => $selected_vehicle,
                    'insurance' => $selected_insurance,
                    'options' => $selected_options,
                    'options_quantities' => $options_quantities,
                    'booking_id' => $booking_id,
                    'total_price' => $total_price
                ]
            ]);
            if ($cart_item_key) {
                error_log('✅ Acompte ajouté au panier');
            } else {
                error_log('❌ ERREUR: Impossible d\'ajouter l\'acompte au panier');
            }
        } else {
            // Paiement en ligne : ajouter véhicule, assurance et options au panier
            $this->add_rental_items_to_cart($selected_vehicle, $selected_insurance, $selected_options, $options_quantities, $booking_id);
        }

        // Mettre à jour les disponibilités
        if ($selected_vehicle) {
            error_log('🔥 FORCE UPDATE AVAILABILITY MAINTENANT 🔥');
            vb_update_vehicle_availability(
                $selected_vehicle['vehicle_id'],
                $selected_vehicle['start_datetime'],
                $selected_vehicle['end_datetime']
            );
            error_log('✅ DISPONIBILITES MISES A JOUR');
        }

        // Rediriger vers la page de paiement
        wp_redirect(wc_get_checkout_url());
        exit;
    }

    // Création ou récupération du produit d'acompte fictif (GROK le 18/07 00h00)
    private function create_or_get_acompte_product()
    {
        // Vérifier si le produit d'acompte existe déjà
        $existing_product_id = get_option('vb_acompte_product_id');
        $existing_product = $existing_product_id ? wc_get_product($existing_product_id) : null;

        if ($existing_product && $existing_product->exists()) {
            $needs_save = false;

            if ('publish' !== $existing_product->get_status()) {
                $existing_product->set_status('publish');
                $needs_save = true;
            }
            if ('hidden' !== $existing_product->get_catalog_visibility()) {
                $existing_product->set_catalog_visibility('hidden');
                $needs_save = true;
            }

            if ($needs_save) {
                $existing_product->save();
            }
            error_log('Produit acompte existant utilisé: ID ' . $existing_product_id);
            return $existing_product_id;
        }

        // Créer un nouveau produit pour l'acompte
        $product = new WC_Product();
        $product->set_name('Acompte pour réservation de véhicule');
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden');
        $product->set_price(25);
        $product->set_regular_price(25);
        $product->set_virtual(true);
        $product->set_downloadable(false);
        $product->set_sold_individually(true);

        $product_id = $product->save();

        // Stocker l'ID du produit dans les options pour le réutiliser
        update_option('vb_acompte_product_id', $product_id);
        error_log('Produit acompte créé: ID ' . $product_id);

        return $product_id;
    }

    private function add_rental_items_to_cart($vehicle_data, $insurance_slug, $options, $options_quantities)
    {
        if (!function_exists('WC') || !WC() || !WC()->cart) {
            error_log('ERREUR: WC()->cart non disponible dans add_rental_items_to_cart');
            return false;
        }

        $vehicle = vb_get_vehicle_by_id($vehicle_data['vehicle_id']);
        if (!$vehicle) {
            error_log('ERREUR: Véhicule non trouvé: ' . $vehicle_data['vehicle_id']);
            return false;
        }

        $vehicle_product_id = $this->create_or_get_vehicle_product($vehicle, $vehicle_data);
        error_log('Produit véhicule créé: ID ' . $vehicle_product_id);

        $cart_item_key = WC()->cart->add_to_cart($vehicle_product_id, 1, 0, array(), array(
            'rental_data' => $vehicle_data,
            'is_rental_vehicle' => true
        ));

        if ($cart_item_key) {
            error_log('Véhicule ajouté au panier avec succès');
        } else {
            error_log('ERREUR: Impossible d\'ajouter le véhicule au panier');
            return false;
        }

        // AJOUTER LES FRAIS D'ASSURANCE
        $insurance_fee = $this->calculate_insurance_fee($insurance_slug, $vehicle_data['rental_days']);
        if ($insurance_fee > 0) {
            WC()->cart->add_fee('Assurance', $insurance_fee);
            error_log("Assurance ajoutée: {$insurance_fee}€");
        }

        // AJOUTER LES OPTIONS SANS QUANTITÉ
        if (!empty($options)) {
            foreach ($options as $option_id) {
                $option_price = 0;
                $option_name = '';

                switch($option_id) {
                    case 'unlimited_km':
                        $option_price = 20 * $vehicle_data['rental_days'];
                        $option_name = 'Kilométrage illimité';
                        break;
                    case 'cross_border':
                        $option_price = 40;
                        $option_name = 'Supplément transfrontalier';
                        break;
                    case 'home_delivery':
                        $option_price = 35;
                        $option_name = 'Livraison / restitution à domicile';
                        break;
                    case 'off_hours':
                        $option_price = 35;
                        $option_name = 'Livraison / restitution hors horaires';
                        break;
                    case 'different_location':
                        $option_price = 30;
                        $option_name = 'Retour dans un autre lieu';
                        break;
                }

                if ($option_price > 0) {
                    WC()->cart->add_fee($option_name, $option_price);
                    error_log("Option ajoutée: {$option_name} - {$option_price}€");
                }
            }
        }

        // AJOUTER LES OPTIONS AVEC QUANTITÉ
        if (!empty($options_quantities)) {
            foreach ($options_quantities as $option_id => $quantity) {
                if ($quantity > 0) {
                    $option_price = 0;
                    $option_name = '';

                    switch($option_id) {
                        case 'additional_driver':
                            $option_price = 15;
                            $option_name = 'Conducteur supplémentaire';
                            break;
                        case 'baby_seat':
                            $option_price = 15;
                            $option_name = 'Siège enfant';
                            break;
                        case 'booster_seat':
                            $option_price = 10;
                            $option_name = 'Réhausseur';
                            break;
                    }

                    if ($option_price > 0) {
                        $total_price = $option_price * $quantity;
                        $display_name = $quantity > 1 ? "{$quantity} {$option_name}s" : $option_name;
                        WC()->cart->add_fee($display_name, $total_price);
                        error_log("Option avec quantité ajoutée: {$display_name} - {$total_price}€");
                    }
                }
            }
        }

        // Sauvegarder en session pour référence (garde ces lignes)
        WC()->session->set('vb_insurance_fee', $insurance_fee);
        WC()->session->set('vb_options_fees', $this->calculate_options_fees($options, $options_quantities, $vehicle_data['rental_days']));
        $this->add_young_driver_supplement($vehicle_data);

        return true;
    }

    private function add_young_driver_supplement($vehicle_data)
    {
        $over_25_confirmed = isset($_SESSION['vb_over_25']) ? $_SESSION['vb_over_25'] : false;

        if (!$over_25_confirmed) {
            $daily_supplement = 25;
            $max_supplement = 150;
            $young_driver_supplement = min($daily_supplement * $vehicle_data['rental_days'], $max_supplement);

            if ($young_driver_supplement > 0) {
                WC()->cart->add_fee('Supplément jeune conducteur (moins de 25 ans)', $young_driver_supplement);
                error_log("Supplément jeune conducteur ajouté: {$young_driver_supplement}€");
            }
        }
    }

    private function create_or_get_vehicle_product($vehicle, $vehicle_data)
    {
        // Vérifier si un produit existe déjà pour ce véhicule
        $existing_product_id = get_post_meta($vehicle->id, '_wc_vehicle_product_id', true);
        $existing_product = $existing_product_id ? wc_get_product($existing_product_id) : null;

        if ($existing_product && $existing_product->exists()) {
            // Mettre à jour le prix et s'assurer que le produit est publiquement accessible pour le panier
            $existing_product->set_price($vehicle_data['total_price']);
            $existing_product->set_regular_price($vehicle_data['total_price']);
            if ('publish' !== $existing_product->get_status()) {
                $existing_product->set_status('publish');
            }
            if ('hidden' !== $existing_product->get_catalog_visibility()) {
                $existing_product->set_catalog_visibility('hidden');
            }
            $existing_product->save();
            return $existing_product_id;
        }

        // Créer un nouveau produit permanent pour ce véhicule
        $product_name = "{$vehicle->type} - {$vehicle->name}";
        $product = new WC_Product();
        $product->set_name($product_name);
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden');
        $product->set_price($vehicle_data['total_price']);
        $product->set_regular_price($vehicle_data['total_price']);
        $product->set_virtual(true);
        $product->set_downloadable(false);
        $product->set_sold_individually(true);

        // Ajouter une image si disponible
        if (!empty($vehicle->image_url)) {
            $attachment_id = $this->get_attachment_id_from_url($vehicle->image_url);
            if ($attachment_id) {
                $product->set_image_id($attachment_id);
            }
        }

        $product_id = $product->save();

        // Stocker l'ID du produit dans la méta du véhicule pour le réutiliser
        update_post_meta($vehicle->id, '_wc_vehicle_product_id', $product_id);

        return $product_id;
    }

    // Fonction utilitaire pour obtenir l'ID d'une image à partir de son URL
    private function get_attachment_id_from_url($url)
    {
        global $wpdb;
        $attachment = $wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE guid='%s';", $url));
        return !empty($attachment[0]) ? $attachment[0] : false;
    }

    private function calculate_insurance_fee($insurance_slug, $rental_days)
    {
        if ($insurance_slug === 'standard') return null;

        $insurance_data = vb_get_insurance_by_slug($insurance_slug);
        if (!$insurance_data) return null;

        return [
            'name' => 'Assurance ' . $insurance_data->name,
            'amount' => $insurance_data->price_per_day * $rental_days,
            'taxable' => false
        ];
    }

    private function calculate_options_fees($options, $options_quantities, $rental_days)
    {
        $fees = [];

        foreach ($options as $option_id) {
            global $wpdb;
            $option = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}vb_options WHERE id = %s",
                $option_id
            ));

            if ($option) {
                $fees[] = [
                    'name' => $option->name,
                    'amount' => $option->price,
                    'taxable' => false
                ];
            }
        }

        if (!empty($options_quantities['additional_driver'])) {
            $count = intval($options_quantities['additional_driver']);
            $fees[] = ['name' => $count . ' Conducteur(s) supplémentaire(s)', 'amount' => 15 * $count, 'taxable' => false];
        }

        if (!empty($options_quantities['baby_seat'])) {
            $count = intval($options_quantities['baby_seat']);
            $fees[] = ['name' => $count . ' Siège(s) enfant', 'amount' => 15 * $count, 'taxable' => false];
        }

        if (!empty($options_quantities['booster_seat'])) {
            $count = intval($options_quantities['booster_seat']);
            $fees[] = ['name' => $count . ' Réhausseur(s)', 'amount' => 10 * $count, 'taxable' => false];
        }

        return $fees;
    }

    public function add_rental_fees()
    {
        // Éviter les appels multiples et les contextes non appropriés
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        if (!session_id()) {
            session_start();
        }

        // Vérifier qu'on a bien des données de location
        $vehicle_data = $_SESSION['vb_selected_vehicle'] ?? null;
        if (!$vehicle_data) {
            return;
        }

        // Récupérer toutes les données de session
        $insurance_slug = $_SESSION['vb_selected_insurance'] ?? 'standard';
        $selected_options = $_SESSION['vb_selected_options'] ?? [];
        $options_quantities = $_SESSION['vb_options_quantities'] ?? [];
        $payment_type = $_SESSION['vb_payment_type'] ?? 'online';

        error_log('=== AJOUT DES FRAIS WOOCOMMERCE ===');
        error_log('Type de paiement: ' . $payment_type);
        error_log('Insurance: ' . $insurance_slug);
        error_log('Options: ' . print_r($selected_options, true));
        error_log('Quantités: ' . print_r($options_quantities, true));

        // Si paiement en agence, ne rien ajouter au panier (seul l'acompte de 25€ doit être facturé)
        if ($payment_type === 'agency') {
            error_log('Paiement en agence détecté : aucun frais supplémentaire ajouté au panier');
            return;
        }

        // 1. ASSURANCE (si pas standard)
        if ($insurance_slug !== 'standard') {
            $insurance_data = vb_get_insurance_by_slug($insurance_slug);
            if ($insurance_data) {
                $insurance_fee = $insurance_data->price_per_day * $vehicle_data['rental_days'];
                WC()->cart->add_fee('Assurance ' . $insurance_data->name, $insurance_fee, false);
                error_log('Assurance ajoutée: ' . $insurance_fee . '€');
            }
        }

        // 2. SUPPLÉMENT JEUNE CONDUCTEUR
        $over_25_confirmed = $_SESSION['vb_over_25'] ?? false;
        if (!$over_25_confirmed) {
            $young_driver_fee = min(25 * $vehicle_data['rental_days'], 150);
            WC()->cart->add_fee('Supplément jeune conducteur (-25 ans)', $young_driver_fee, false);
            error_log('Jeune conducteur ajouté: ' . $young_driver_fee . '€');
        }

        // 3. OPTIONS DE BASE (depuis selected_options)
        if (!empty($selected_options)) {
            global $wpdb;
            $options_table = $wpdb->prefix . 'vb_options';

            foreach ($selected_options as $option_slug) {
                $option = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM $options_table WHERE slug = %s",
                    $option_slug
                ));

                if ($option) {
                    $price = floatval($option->price);
                    if ($option->per_day) {
                        $price = $price * $vehicle_data['rental_days'];
                    }
                    WC()->cart->add_fee($option->name, $price, false);
                    error_log('Option ajoutée: ' . $option->name . ' - ' . $price . '€');
                }
            }
        }

        // 4. OPTIONS AVEC QUANTITÉS
        if (!empty($options_quantities)) {
            // Conducteur supplémentaire
            if (!empty($options_quantities['additional_driver']) && $options_quantities['additional_driver'] > 0) {
                $count = intval($options_quantities['additional_driver']);
                $price = 15 * $count;
                WC()->cart->add_fee("Conducteur(s) supplémentaire(s) ($count)", $price, false);
                error_log('Conducteurs supplémentaires: ' . $count . ' x 15€ = ' . $price . '€');
            }

            // Siège enfant
            if (!empty($options_quantities['baby_seat']) && $options_quantities['baby_seat'] > 0) {
                $count = intval($options_quantities['baby_seat']);
                $price = 15 * $count;
                WC()->cart->add_fee("Siège(s) enfant ($count)", $price, false);
                error_log('Sièges enfant: ' . $count . ' x 15€ = ' . $price . '€');
            }

            // Réhausseur
            if (!empty($options_quantities['booster_seat']) && $options_quantities['booster_seat'] > 0) {
                $count = intval($options_quantities['booster_seat']);
                $price = 10 * $count;
                WC()->cart->add_fee("Réhausseur(s) ($count)", $price, false);
                error_log('Réhausseurs: ' . $count . ' x 10€ = ' . $price . '€');
            }
        }

        // 5. SUPPLÉMENTS LIEUX
        // Point de retour différent
        if (isset($vehicle_data['return_agency']) && $vehicle_data['return_agency'] !== 'Blois') {
            WC()->cart->add_fee('Point de retour différent (' . $vehicle_data['return_agency'] . ')', 50, false);
            error_log('Point de retour différent: 50€');
        }

        // Point de départ différent (vérifier contre les lieux standards)
        $standard_locations = ['Mairie de Blois', 'Château de Blois', 'Gare de Blois', 'Centre-ville de Blois'];
        if (isset($vehicle_data['start_location']) && !in_array($vehicle_data['start_location'], $standard_locations)) {
            WC()->cart->add_fee('Point de départ différent (' . $vehicle_data['start_location'] . ')', 50, false);
            error_log('Point de départ différent: 50€');
        }

        error_log('=== FIN AJOUT FRAIS ===');
    }

    private function handle_document_uploads()
    {
        $uploaded_files = array();

        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }

        // Création du répertoire de destination s'il n'existe pas déjà
        $upload_dir = wp_upload_dir();
        $rental_upload_dir = $upload_dir['basedir'] . '/rental-documents';
        if (!file_exists($rental_upload_dir)) {
            wp_mkdir_p($rental_upload_dir);
        }

        // Configuration personnalisée pour diriger les fichiers vers notre dossier spécifique
        $upload_overrides = array(
            'test_form' => false,
            'upload_dir' => $rental_upload_dir,
            'upload_url' => $upload_dir['baseurl'] . '/rental-documents',
            'unique_filename_callback' => function ($dir, $name, $ext) {
                return uniqid() . '-' . $name;
            }
        );

        $main_documents = array('main_id_card', 'main_license', 'main_proof_address');
        foreach ($main_documents as $doc_type) {
            if (!empty($_FILES[$doc_type]['name'])) {
                // Sauvegarde temporaire du fichier original
                $file = $_FILES[$doc_type];

                // Créer un gestionnaire de téléchargement personnalisé
                add_filter('upload_dir', function ($dirs) use ($rental_upload_dir, $upload_dir) {
                    $dirs['path'] = $rental_upload_dir;
                    $dirs['url'] = $upload_dir['baseurl'] . '/rental-documents';
                    $dirs['basedir'] = $rental_upload_dir;
                    $dirs['baseurl'] = $upload_dir['baseurl'] . '/rental-documents';
                    $dirs['subdir'] = '';
                    return $dirs;
                });

                // Télécharger le fichier
                $uploaded_file = wp_handle_upload($file, array('test_form' => false));

                // Restaurer les paramètres d'upload par défaut
                remove_all_filters('upload_dir');

                if (!isset($uploaded_file['error'])) {
                    $uploaded_files[$doc_type] = $uploaded_file;
                }
            }
        }
        $secondary_documents = array('license', 'id_card');
        for ($i = 1; $i <= 10; $i++) {
            foreach ($secondary_documents as $doc_type) {
                $field_name = "driver_{$i}_{$doc_type}";

                if (!empty($_FILES[$field_name]['name'])) {
                    $file = $_FILES[$field_name];

                    // Créer un gestionnaire de téléchargement personnalisé
                    add_filter('upload_dir', function ($dirs) use ($rental_upload_dir, $upload_dir) {
                        $dirs['path'] = $rental_upload_dir;
                        $dirs['url'] = $upload_dir['baseurl'] . '/rental-documents';
                        $dirs['basedir'] = $rental_upload_dir;
                        $dirs['baseurl'] = $upload_dir['baseurl'] . '/rental-documents';
                        $dirs['subdir'] = '';
                        return $dirs;
                    });

                    // Télécharger le fichier
                    $uploaded_file = wp_handle_upload($file, array('test_form' => false));

                    // Restaurer les paramètres d'upload par défaut
                    remove_all_filters('upload_dir');

                    if (!isset($uploaded_file['error'])) {
                        $uploaded_files[$field_name] = $uploaded_file;
                        error_log('✅ Document conducteur secondaire uploadé: ' . $field_name);
                    } else {
                        error_log('❌ Erreur upload document conducteur secondaire ' . $field_name . ': ' . $uploaded_file['error']);
                    }
                }
            }
        }

        return $uploaded_files;
    }

    private function sanitize_customer_data($post_data)
    {
        $data = array(
            'main_first_name' => sanitize_text_field($post_data['main_first_name']),
            'main_last_name' => sanitize_text_field($post_data['main_last_name']),
            'main_email' => sanitize_email($post_data['main_email']),
            'main_phone' => sanitize_text_field($post_data['main_phone']),
            'main_address' => sanitize_textarea_field($post_data['main_address']),
            'main_birth_date' => sanitize_text_field($post_data['main_birth_date']),
            'main_license_date' => sanitize_text_field($post_data['main_license_date']),
        );

        // Ajouter les données des conducteurs secondaires
        for ($i = 1; $i <= 10; $i++) { // Limite arbitraire
            if (isset($post_data["driver_{$i}_first_name"])) {
                $data["driver_{$i}_first_name"] = sanitize_text_field($post_data["driver_{$i}_first_name"]);
                $data["driver_{$i}_last_name"] = sanitize_text_field($post_data["driver_{$i}_last_name"]);
                $data["driver_{$i}_birth_date"] = sanitize_text_field($post_data["driver_{$i}_birth_date"]);
                $data["driver_{$i}_license_number"] = sanitize_text_field($post_data["driver_{$i}_license_number"]);
                $data["driver_{$i}_license_date"] = sanitize_text_field($post_data["driver_{$i}_license_date"]);
                $data["driver_{$i}_phone"] = sanitize_text_field($post_data["driver_{$i}_phone"]);
                $data["driver_{$i}_email"] = sanitize_email($post_data["driver_{$i}_email"]);
            }
        }

        return $data;
    }

    /**
     * SAUVEGARDER LES DONNÉES DANS LES MÉTAS DE LA COMMANDE
     * Se déclenche AVANT que la commande soit créée
     */
    public function save_rental_data_to_order($order, $data)
    {
        error_log('=== SAUVEGARDE DONNÉES DANS COMMANDE ===');

        if (!session_id()) {
            session_start();
        }

        // Essayer d'abord les sessions PHP, puis WC session
        $vehicle_data = null;
        $insurance_data = null;
        $options_data = null;
        $customer_data = null;
        $documents_data = null;

        if (isset($_SESSION['vb_selected_vehicle'])) {
            $vehicle_data = $_SESSION['vb_selected_vehicle'];
            error_log('✅ Données véhicule trouvées dans SESSION PHP');
        } elseif (WC()->session && WC()->session->get('vb_selected_vehicle')) {
            $vehicle_data = WC()->session->get('vb_selected_vehicle');
            error_log('✅ Données véhicule trouvées dans WC SESSION');
        }

        if (isset($_SESSION['vb_selected_insurance'])) {
            $insurance_data = $_SESSION['vb_selected_insurance'];
        } elseif (WC()->session && WC()->session->get('vb_selected_insurance')) {
            $insurance_data = WC()->session->get('vb_selected_insurance');
        }

        if (isset($_SESSION['vb_selected_options'])) {
            $options_data = $_SESSION['vb_selected_options'];
        } elseif (WC()->session && WC()->session->get('vb_selected_options')) {
            $options_data = WC()->session->get('vb_selected_options');
        }

        if (isset($_SESSION['vb_customer_data'])) {
            $customer_data = $_SESSION['vb_customer_data'];
            error_log('✅ Données client trouvées dans SESSION PHP');
        } elseif (WC()->session && WC()->session->get('vb_customer_data')) {
            $customer_data = WC()->session->get('vb_customer_data');
            error_log('✅ Données client trouvées dans WC SESSION');
        }

        if (isset($_SESSION['vb_uploaded_documents'])) {
            $documents_data = $_SESSION['vb_uploaded_documents'];
        } elseif (WC()->session && WC()->session->get('vb_uploaded_documents')) {
            $documents_data = WC()->session->get('vb_uploaded_documents');
        }

        if (isset($_SESSION['vb_options_quantities'])) {
            $options_quantities = $_SESSION['vb_options_quantities'];
        } elseif (WC()->session && WC()->session->get('vb_options_quantities')) {
            $options_quantities = WC()->session->get('vb_options_quantities');
        }

        if ($options_quantities) {
            $order->update_meta_data('_rental_options_quantities', $options_quantities);
            error_log('✅ QUANTITÉS OPTIONS sauvegardées dans métas commande');
        }

        // Sauvegarder dans les métas de la commande
        if ($vehicle_data) {
            $order->update_meta_data('_rental_vehicle_data', $vehicle_data);
            error_log('✅ VÉHICULE sauvegardé dans métas commande');
        } else {
            error_log('❌ AUCUNE donnée véhicule trouvée');
        }

        if ($insurance_data) {
            $order->update_meta_data('_rental_insurance', $insurance_data);
            error_log('✅ ASSURANCE sauvegardée dans métas commande');
        }

        if ($options_data) {
            $order->update_meta_data('_rental_options', $options_data);
            error_log('✅ OPTIONS sauvegardées dans métas commande');
        }

        if ($customer_data) {
            $order->update_meta_data('_rental_customer_data', $customer_data);
            error_log('✅ CLIENT sauvegardé dans métas commande');
        } else {
            error_log('❌ AUCUNE donnée client trouvée');
        }

        if ($documents_data) {
            $order->update_meta_data('_rental_documents', $documents_data);
            error_log('✅ DOCUMENTS sauvegardés dans métas commande');
        }

        error_log('=== FIN SAUVEGARDE DONNÉES ===');
    }

    /**
     * HOOK PRINCIPAL - woocommerce_checkout_order_processed
     * Se déclenche APRÈS que les métas soient sauvegardées
     */
    public function handle_order_creation($order_id, $posted_data, $order)
    {
        error_log('=== HOOK woocommerce_checkout_order_processed DÉCLENCHÉ ===');
        error_log('Order ID: ' . $order_id);

        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $customer_data = $order->get_meta('_rental_customer_data');

        if ($vehicle_data) {
            error_log('✅ Données véhicule trouvées, création de la réservation...');
            $booking_id = $this->create_booking_record($order_id, $vehicle_data, $customer_data);

            if ($booking_id) {
                error_log('✅ Réservation créée avec ID: ' . $booking_id);
                // 🔥 UTILISER LA FONCTION GLOBALE
                vb_update_vehicle_availability(
                    $vehicle_data['vehicle_id'],
                    $vehicle_data['start_datetime'],
                    $vehicle_data['end_datetime']
                );

                // Marquer que la réservation a été créée pour éviter les doublons
                $order->update_meta_data('_vb_booking_created', $booking_id);
                $order->save();
            } else {
                error_log('❌ ERREUR: Impossible de créer la réservation');
            }
        } else {
            error_log('❌ AUCUNE donnée véhicule trouvée dans les meta de la commande');
        }
    }

    /**
     * HOOK PRINCIPAL - woocommerce_new_order
     * SAUVEGARDE D'ABORD LES DONNÉES PUIS CRÉE LA RÉSERVATION
     */
    public function handle_order_creation_new($order_id, $order)
    {
        error_log('=== HOOK woocommerce_new_order DÉCLENCHÉ ===');

        // Vérifier si la réservation n'a pas déjà été créée
        $existing_booking = $order->get_meta('_vb_booking_created');
        if ($existing_booking) {
            error_log('✅ Réservation déjà créée avec ID: ' . $existing_booking);
            return;
        }

        // 🔥 PREMIÈRE ÉTAPE : SAUVEGARDER LES DONNÉES DANS LES MÉTAS
        $this->save_session_data_to_order_manually($order);

        // 🔥 DEUXIÈME ÉTAPE : RÉCUPÉRER LES DONNÉES DEPUIS LES MÉTAS
        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $customer_data = $order->get_meta('_rental_customer_data');

        if ($vehicle_data) {
            error_log('✅ Données véhicule trouvées dans NEW ORDER, création de la réservation...');
            $booking_id = $this->create_booking_record($order_id, $vehicle_data, $customer_data);

            if ($booking_id) {
                error_log('✅ Réservation créée avec ID: ' . $booking_id);
                // 🔥 UTILISER LA FONCTION GLOBALE
                vb_update_vehicle_availability(
                    $vehicle_data['vehicle_id'],
                    $vehicle_data['start_datetime'],
                    $vehicle_data['end_datetime']
                );

                $order->update_meta_data('_vb_booking_created', $booking_id);
                $order->save();
            }
        } else {
            error_log('❌ AUCUNE donnée véhicule trouvée dans NEW ORDER même après sauvegarde manuelle');
        }
    }

    /**
     * MÉTHODE POUR SAUVEGARDER MANUELLEMENT LES DONNÉES DE SESSION
     */
    private function save_session_data_to_order_manually($order)
    {
        error_log('=== SAUVEGARDE MANUELLE DES DONNÉES DANS COMMANDE ===');

        if (!session_id()) {
            session_start();
        }

        // Essayer d'abord les sessions PHP, puis WC session
        $vehicle_data = null;
        $insurance_data = null;
        $options_data = null;
        $customer_data = null;
        $documents_data = null;
        $options_quantities = null;

        if (isset($_SESSION['vb_selected_vehicle'])) {
            $vehicle_data = $_SESSION['vb_selected_vehicle'];
            error_log('✅ Données véhicule trouvées dans SESSION PHP: ' . print_r($vehicle_data, true));
        } elseif (WC()->session && WC()->session->get('vb_selected_vehicle')) {
            $vehicle_data = WC()->session->get('vb_selected_vehicle');
            error_log('✅ Données véhicule trouvées dans WC SESSION: ' . print_r($vehicle_data, true));
        } else {
            error_log('❌ AUCUNE donnée véhicule dans les sessions');
        }

        if (isset($_SESSION['vb_selected_insurance'])) {
            $insurance_data = $_SESSION['vb_selected_insurance'];
            error_log('✅ Données assurance trouvées: ' . $insurance_data);
        } elseif (WC()->session && WC()->session->get('vb_selected_insurance')) {
            $insurance_data = WC()->session->get('vb_selected_insurance');
            error_log('✅ Données assurance trouvées dans WC SESSION: ' . $insurance_data);
        }

        if (isset($_SESSION['vb_selected_options'])) {
            $options_data = $_SESSION['vb_selected_options'];
            error_log('✅ Données options trouvées: ' . print_r($options_data, true));
        } elseif (WC()->session && WC()->session->get('vb_selected_options')) {
            $options_data = WC()->session->get('vb_selected_options');
            error_log('✅ Données options trouvées dans WC SESSION: ' . print_r($options_data, true));
        }

        if (isset($_SESSION['vb_customer_data'])) {
            $customer_data = $_SESSION['vb_customer_data'];
            error_log('✅ Données client trouvées dans SESSION PHP: ' . print_r($customer_data, true));
        } elseif (WC()->session && WC()->session->get('vb_customer_data')) {
            $customer_data = WC()->session->get('vb_customer_data');
            error_log('✅ Données client trouvées dans WC SESSION: ' . print_r($customer_data, true));
        } else {
            error_log('❌ AUCUNE donnée client dans les sessions');
        }

        if (isset($_SESSION['vb_uploaded_documents'])) {
            $documents_data = $_SESSION['vb_uploaded_documents'];
            error_log('✅ Données documents trouvées: ' . print_r($documents_data, true));
        } elseif (WC()->session && WC()->session->get('vb_uploaded_documents')) {
            $documents_data = WC()->session->get('vb_uploaded_documents');
            error_log('✅ Données documents trouvées dans WC SESSION: ' . print_r($documents_data, true));
        }

        if (isset($_SESSION['vb_options_quantities'])) {
            $options_quantities = $_SESSION['vb_options_quantities'];
            error_log('✅ Quantités options trouvées dans SESSION PHP: ' . print_r($options_quantities, true));
        } elseif (WC()->session && WC()->session->get('vb_options_quantities')) {
            $options_quantities = WC()->session->get('vb_options_quantities');
            error_log('✅ Quantités options trouvées dans WC SESSION: ' . print_r($options_quantities, true));
        } else {
            error_log('❌ AUCUNE quantité options dans les sessions');
        }

        // Sauvegarder le type de paiement dans les métas de la commande
        if (isset($_SESSION['vb_payment_type'])) {
            $order->update_meta_data('_vb_payment_type', $_SESSION['vb_payment_type']);
            error_log('✅ TYPE DE PAIEMENT sauvegardé dans métas commande : ' . $_SESSION['vb_payment_type']);
        }

        if ($options_quantities) {
            $order->update_meta_data('_rental_options_quantities', $options_quantities);
            error_log('✅ QUANTITÉS OPTIONS sauvegardées dans métas commande : ' . print_r($options_quantities, true));
        } else {
            error_log('❌ AUCUNE quantité options à sauvegarder');
        }

        // Sauvegarder dans les métas de la commande
        if ($vehicle_data) {
            $order->update_meta_data('_rental_vehicle_data', $vehicle_data);
            error_log('✅ VÉHICULE sauvegardé dans métas commande : ' . print_r($vehicle_data, true));
        } else {
            error_log('❌ AUCUNE donnée véhicule à sauvegarder');
        }

        if ($insurance_data) {
            $order->update_meta_data('_rental_insurance', $insurance_data);
            error_log('✅ ASSURANCE sauvegardée dans métas commande');
        }

        if ($options_data) {
            $order->update_meta_data('_rental_options', $options_data);
            error_log('✅ OPTIONS sauvegardées dans métas commande');
        }

        if ($customer_data) {
            $order->update_meta_data('_rental_customer_data', $customer_data);
            error_log('✅ CLIENT sauvegardé dans métas commande : ' . print_r($customer_data, true));
        } else {
            error_log('❌ AUCUNE donnée client à sauvegarder');
        }

        if ($documents_data) {
            $order->update_meta_data('_rental_documents', $documents_data);
            error_log('✅ DOCUMENTS sauvegardés dans métas commande');
        }

        // SAUVEGARDER IMMÉDIATEMENT
        $order->save();
        error_log('=== FIN SAUVEGARDE MANUELLE ===');
    }

    /**
     * HOOK DE DERNIER RECOURS - woocommerce_thankyou
     */
    public function handle_order_creation_thankyou($order_id)
    {
        if (!$order_id) return;

        error_log('=== HOOK woocommerce_thankyou DÉCLENCHÉ ===');

        $order = wc_get_order($order_id);
        if (!$order) return;

        // Vérifier si la réservation n'a pas déjà été créée
        $existing_booking = $order->get_meta('_vb_booking_created');
        if ($existing_booking) {
            error_log('✅ Réservation déjà créée avec ID: ' . $existing_booking);
            return;
        }

        // Utiliser la même logique
        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $customer_data = $order->get_meta('_rental_customer_data');

        if ($vehicle_data) {
            error_log('✅ Données véhicule trouvées dans THANKYOU, création de la réservation...');
            $booking_id = $this->create_booking_record($order_id, $vehicle_data, $customer_data);

            if ($booking_id) {
                error_log('✅ Réservation créée avec ID: ' . $booking_id);
                // 🔥 UTILISER LA FONCTION GLOBALE
                vb_update_vehicle_availability(
                    $vehicle_data['vehicle_id'],
                    $vehicle_data['start_datetime'],
                    $vehicle_data['end_datetime']
                );

                $order->update_meta_data('_vb_booking_created', $booking_id);
                $order->save();
            }
        } else {
            error_log('❌ AUCUNE donnée véhicule trouvée dans THANKYOU');
        }
    }

    public function handle_successful_payment($order_id)
    {
        $order = wc_get_order($order_id);

        // Vérifier si la réservation a déjà été créée
        $existing_booking = $order->get_meta('_vb_booking_created');
        if ($existing_booking) {
            error_log('✅ Réservation existante trouvée pour paiement: ' . $existing_booking);
            return;
        }

        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $customer_data = $order->get_meta('_rental_customer_data');

        if ($vehicle_data) {
            // Créer la réservation dans notre base de données
            $booking_id = $this->create_booking_record($order_id, $vehicle_data, $customer_data);

            // Mettre à jour les disponibilités du véhicule
            if ($booking_id) {
                // 🔥 UTILISER LA FONCTION GLOBALE
                vb_update_vehicle_availability(
                    $vehicle_data['vehicle_id'],
                    $vehicle_data['start_datetime'],
                    $vehicle_data['end_datetime']
                );
                $order->update_meta_data('_vb_booking_created', $booking_id);
                $order->save();
            }

            // Cette fonction n'est pas faite donc je met en commentaire
//            $this->send_rental_confirmation_email($order, $vehicle_data, $customer_data);
        }
    }

    private function calculate_total_price($vehicle_data, $insurance, $options, $options_quantities)
    {
        $total_price = $vehicle_data['total_price'] ?? 0;

        // Ajouter le coût de l'assurance
        $insurance_prices = [
            'standard' => 0,
            'premium' => 50, // À ajuster selon tes prix réels
            'full' => 100 // À ajuster selon tes prix réels
        ];
        $total_price += $insurance_prices[$insurance] ?? 0;

        // Ajouter le coût des options
        if (!empty($options)) {
            foreach ($options as $option_id) {
                $quantity = $options_quantities[$option_id] ?? 1;
                $option_price = get_post_meta($option_id, '_option_price', true) ?: 0;
                $total_price += floatval($option_price) * $quantity;
            }
        }

        return $total_price;
    }

    private function create_booking_record($order_id, $vehicle_data, $customer_data)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'vb_bookings';

        // Vérifier si la réservation existe déjà
        $existing_booking = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE wc_order_id = %d",
            $order_id
        ));

        if ($existing_booking) {
            error_log('✅ Réservation déjà existante pour la commande ' . $order_id);
            return $existing_booking;
        }

        // Assure-toi que customer_data existe
        $customer_name = '';
        $customer_email = '';
        $customer_phone = '';

        if ($customer_data) {
            $customer_name = ($customer_data['main_first_name'] ?? '') . ' ' . ($customer_data['main_last_name'] ?? '');
            $customer_email = $customer_data['main_email'] ?? '';
            $customer_phone = $customer_data['main_phone'] ?? '';
        }

        // Récupérer les données de l'assurance et des options depuis la session
        $selected_insurance = $_SESSION['vb_selected_insurance'] ?? 'standard';
        $selected_options = $_SESSION['vb_selected_options'] ?? [];
        $options_quantities = $_SESSION['vb_options_quantities'] ?? [];

        // Calculer le prix total (véhicule + assurance + options)
        $total_price = $this->calculate_total_price($vehicle_data, $selected_insurance, $selected_options, $options_quantities);

        $result = $wpdb->insert(
            $table_name,
            array(
                'vehicle_id' => $vehicle_data['vehicle_id'],
                'wc_order_id' => $order_id,
                'start_location' => $vehicle_data['start_location'],
                'start_date' => $vehicle_data['start_datetime'],
                'end_date' => $vehicle_data['end_datetime'],
                'return_agency' => $vehicle_data['return_agency'],
                'type_location' => $vehicle_data['type_location'] ?? 'loisir',
                'over_25' => isset($vehicle_data['over_25']) ? $vehicle_data['over_25'] : 1,
                'total_price' => $total_price,
                'status' => 'confirmed',
                'customer_name' => $customer_name,
                'customer_email' => $customer_email,
                'customer_phone' => $customer_phone,
                'payment_type' => $_SESSION['vb_payment_type'] ?? 'online'
            ),
            array(
                '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%f', '%s',
                '%s', '%s', '%s', '%s'
            )
        );

        if ($result === false) {
            error_log('ERREUR SQL détaillée: ' . $wpdb->last_error, 0);
            error_log('Données tentées: ' . print_r([
                    'vehicle_id' => $vehicle_data['vehicle_id'],
                    'start_date' => $vehicle_data['start_datetime'],
                    'end_date' => $vehicle_data['end_datetime'],
                    'order_id' => $order_id,
                    'total_price' => $total_price
                ], true), 0);
            return false;
        }

        $booking_id = $wpdb->insert_id;

        $this->save_secondary_drivers($booking_id, $order_id);

        // Utiliser également la fonction globale pour les entrées quotidiennes
        vb_update_vehicle_availability(
            $vehicle_data['vehicle_id'],
            $vehicle_data['start_datetime'],
            $vehicle_data['end_datetime']
        );

        return true;
    }

    private function save_secondary_drivers($booking_id, $order_id)
    {
        global $wpdb;

        $order = wc_get_order($order_id);
        $customer_data = $order->get_meta('_rental_customer_data');
        $options_quantities = $order->get_meta('_rental_options_quantities');
        $documents_data = $order->get_meta('_rental_documents');

        if (!$options_quantities || !isset($options_quantities['additional_driver'])) {
            error_log('❌ Aucun conducteur supplémentaire dans les options');
            return;
        }

        $additional_drivers = intval($options_quantities['additional_driver']);
        error_log('🚗 Sauvegarde de ' . $additional_drivers . ' conducteur(s) supplémentaire(s)');

        if ($additional_drivers > 0) {
            for ($i = 1; $i <= $additional_drivers; $i++) {
                $first_name = $customer_data["driver_{$i}_first_name"] ?? '';
                $last_name = $customer_data["driver_{$i}_last_name"] ?? '';
                $birth_date = $customer_data["driver_{$i}_birth_date"] ?? '';
                $license_date = $customer_data["driver_{$i}_license_date"] ?? '';
                $phone = $customer_data["driver_{$i}_phone"] ?? '';
                $email = $customer_data["driver_{$i}_email"] ?? '';

                // Récupérer les chemins des documents depuis les données uploadées
                $license_document_path = null;
                $id_document_path = null;

                if ($documents_data) {
                    // Document permis de conduire
                    if (isset($documents_data["driver_{$i}_license"]['file'])) {
                        $license_document_path = str_replace(WP_CONTENT_DIR . '/uploads/', '', $documents_data["driver_{$i}_license"]['file']);
                    }

                    // Document carte d'identité
                    if (isset($documents_data["driver_{$i}_id_card"]['file'])) {
                        $id_document_path = str_replace(WP_CONTENT_DIR . '/uploads/', '', $documents_data["driver_{$i}_id_card"]['file']);
                    }
                }

                if (!empty($first_name) && !empty($last_name)) {
                    $result = $wpdb->insert(
                        $wpdb->prefix . 'vb_secondary_drivers',
                        array(
                            'booking_id' => $booking_id,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'birth_date' => $birth_date,
                            'license_date' => $license_date,
                            'phone' => $phone,
                            'email' => $email,
                            'license_document_id' => $license_document_path,
                            'id_document_id' => $id_document_path
                        ),
                        array(
                            '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'
                        )
                    );

                    if ($result) {
                        error_log('✅ Conducteur secondaire ' . $i . ' sauvegardé: ' . $first_name . ' ' . $last_name);

                        // Sauvegarder aussi les chemins des documents dans les métas de la commande pour référence
                        if ($license_document_path) {
                            $order->update_meta_data("_driver_{$i}_license_document_path", $license_document_path);
                            error_log('✅ Chemin document permis sauvegardé: ' . $license_document_path);
                        }

                        if ($id_document_path) {
                            $order->update_meta_data("_driver_{$i}_id_document_path", $id_document_path);
                            error_log('✅ Chemin document ID sauvegardé: ' . $id_document_path);
                        }
                    } else {
                        error_log('❌ Erreur lors de la sauvegarde du conducteur secondaire ' . $i . ': ' . $wpdb->last_error);
                    }
                } else {
                    error_log('⚠️ Conducteur secondaire ' . $i . ' ignoré: nom ou prénom manquant');
                }
            }

            $order->save();
        }
    }

    /**
     * Ajouter les documents en pièces jointes aux emails de l'agence
     */
    public function add_rental_documents_attachments($attachments, $email_id, $object)
    {
        // Ne s'applique qu'aux emails de nouvelle commande (agence)
        if ($email_id !== 'new_order' || !$object || !is_a($object, 'WC_Order')) {
            return $attachments;
        }

        // Vérifier si c'est une commande de location
        if (!$this->is_rental_order($object)) {
            return $attachments;
        }

        // Récupérer les documents depuis les métas
        $documents_data = $object->get_meta('_rental_documents');
        $customer_data = $object->get_meta('_rental_customer_data');
        $options_quantities = $object->get_meta('_rental_options_quantities');

        if (!$documents_data || !is_array($documents_data)) {
            error_log('❌ Aucun document trouvé pour la commande ' . $object->get_id());
            return $attachments;
        }

        $upload_dir = wp_upload_dir();
        $added_files = array();

        // Documents du conducteur principal
        $main_documents = array(
            'main_id_card' => 'Carte_identite_conducteur_principal',
            'main_license' => 'Permis_conducteur_principal',
            'main_proof_address' => 'Justificatif_domicile_conducteur_principal'
        );

        foreach ($main_documents as $doc_key => $filename_prefix) {
            if (isset($documents_data[$doc_key]['file']) && file_exists($documents_data[$doc_key]['file'])) {
                $file_path = $documents_data[$doc_key]['file'];
                $file_extension = pathinfo($file_path, PATHINFO_EXTENSION);
                $new_filename = $filename_prefix . '_commande_' . $object->get_order_number() . '.' . $file_extension;

                $attachments[] = $file_path;
                $added_files[] = $new_filename;
                error_log('✅ Document ajouté en PJ: ' . $new_filename);
            } else {
                error_log('❌ Document manquant: ' . $doc_key);
            }
        }

        // Documents des conducteurs supplémentaires
        $additional_drivers = intval($options_quantities['additional_driver'] ?? 0);
        if ($additional_drivers > 0) {
            for ($i = 1; $i <= $additional_drivers; $i++) {
                $driver_name = '';
                if (isset($customer_data["driver_{$i}_first_name"]) && isset($customer_data["driver_{$i}_last_name"])) {
                    $driver_name = sanitize_file_name($customer_data["driver_{$i}_first_name"] . '_' . $customer_data["driver_{$i}_last_name"]);
                } else {
                    $driver_name = "conducteur_supplementaire_{$i}";
                }

                // Permis de conduire
                $license_key = "driver_{$i}_license";
                if (isset($documents_data[$license_key]['file']) && file_exists($documents_data[$license_key]['file'])) {
                    $file_path = $documents_data[$license_key]['file'];
                    $file_extension = pathinfo($file_path, PATHINFO_EXTENSION);
                    $new_filename = "Permis_{$driver_name}_commande_" . $object->get_order_number() . '.' . $file_extension;

                    $attachments[] = $file_path;
                    $added_files[] = $new_filename;
                    error_log('✅ Document conducteur supplémentaire ajouté: ' . $new_filename);
                }

                // Carte d'identité
                $id_key = "driver_{$i}_id_card";
                if (isset($documents_data[$id_key]['file']) && file_exists($documents_data[$id_key]['file'])) {
                    $file_path = $documents_data[$id_key]['file'];
                    $file_extension = pathinfo($file_path, PATHINFO_EXTENSION);
                    $new_filename = "Carte_identite_{$driver_name}_commande_" . $object->get_order_number() . '.' . $file_extension;

                    $attachments[] = $file_path;
                    $added_files[] = $new_filename;
                    error_log('✅ Document conducteur supplémentaire ajouté: ' . $new_filename);
                }
            }
        }

        error_log('📎 Total documents ajoutés en PJ: ' . count($added_files) . ' - ' . implode(', ', $added_files));

        return $attachments;
    }

    public function customize_checkout_fields($fields)
    {
        if (!session_id()) {
            session_start();
        }

        if (isset($_SESSION['vb_customer_data'])) {
            $customer_data = $_SESSION['vb_customer_data'];
            $fields['billing']['billing_first_name']['default'] = $customer_data['main_first_name'];
            $fields['billing']['billing_last_name']['default'] = $customer_data['main_last_name'];
            $fields['billing']['billing_email']['default'] = $customer_data['main_email'];
            $fields['billing']['billing_phone']['default'] = $customer_data['main_phone'];
        }

        return $fields;
    }

    public function display_rental_summary()
    {
        if (!session_id()) {
            session_start();
        }

        $selected_vehicle = $_SESSION['vb_selected_vehicle'] ?? null;

        if ($selected_vehicle) {
            echo '<div class="rental-summary">';
            echo '<h3>Résumé de votre réservation</h3>';

            $vehicle = vb_get_vehicle_by_id($selected_vehicle['vehicle_id']);
            $start_date = new DateTime($selected_vehicle['start_datetime']);
            $end_date = new DateTime($selected_vehicle['end_datetime']);

            echo '<p><strong>Véhicule:</strong> ' . esc_html($vehicle->name) . '</p>';
            echo '<p><strong>Du:</strong> ' . $start_date->format('d/m/Y H:i') . '</p>';
            echo '<p><strong>Au:</strong> ' . $end_date->format('d/m/Y H:i') . '</p>';
            echo '<p><strong>Durée:</strong> ' . $selected_vehicle['rental_days'] . ' jour(s)</p>';
            echo '</div>';
        }
    }

    /**------------------------------------------------------------------- PARTIE MAIL -------------------------------------------------------------------*/

    /**
     * Intercepter l'envoi des emails WooCommerce pour les commandes de location
     */
    public function customize_rental_emails($email_class)
    {
        // EMAIL CLIENT
        add_filter('woocommerce_email_subject_customer_processing_order', array($this, 'rental_email_subject'), 10, 2);
        add_filter('woocommerce_email_heading_customer_processing_order', array($this, 'rental_email_heading'), 10, 2);

        // EMAIL ADMIN
        add_filter('woocommerce_email_subject_new_order', array($this, 'rental_admin_email_subject'), 10, 2);
        add_filter('woocommerce_email_heading_new_order', array($this, 'rental_admin_email_heading'), 10, 2);

        // Supprimer le contenu par défaut pour les deux emails
        add_action('woocommerce_email_before_order_table', array($this, 'start_buffer_rental_email'), 5, 4);
        add_action('woocommerce_email_after_order_table', array($this, 'end_buffer_rental_email'), 25, 4);

        // Remplacer par notre contenu personnalisé
        add_action('woocommerce_email_order_details', array($this, 'rental_email_content'), 5, 4);

    }

    public function start_buffer_rental_email($order, $sent_to_admin, $plain_text, $email)
    {
        if (!$this->is_rental_order($order)) {
            return;
        }

        // Démarrer la capture du contenu pour le supprimer
        ob_start();
    }

    public function end_buffer_rental_email($order, $sent_to_admin, $plain_text, $email)
    {
        if (!$this->is_rental_order($order)) {
            return;
        }

        // Vider le buffer pour supprimer le contenu par défaut
        ob_end_clean();
    }

// SUJETS ET HEADINGS CLIENTS
    public function rental_email_subject($subject, $order)
    {
        if ($this->is_rental_order($order)) {
            return 'Confirmation de votre réservation de véhicule #' . $order->get_order_number();
        }
        return $subject;
    }

    public function rental_email_heading($heading, $order)
    {
        if ($this->is_rental_order($order)) {
            return 'Votre réservation est confirmée !';
        }
        return $heading;
    }

// SUJETS ET HEADINGS ADMIN
    public function rental_admin_email_subject($subject, $order)
    {
        if ($this->is_rental_order($order)) {
            return 'Nouvelle réservation de véhicule - Commande #' . $order->get_order_number();
        }
        return $subject;
    }

    public function rental_admin_email_heading($heading, $order)
    {
        if ($this->is_rental_order($order)) {
            return 'Nouvelle réservation reçue';
        }
        return $heading;
    }

// CONTENU DES EMAILS
    public function rental_email_content($order, $sent_to_admin, $plain_text, $email)
    {
        if (!$this->is_rental_order($order)) {
            return;
        }

        // Afficher notre contenu personnalisé selon le destinataire
        if ($sent_to_admin) {
            $this->display_rental_admin_email_content($order, $plain_text);
        } else {
            $this->display_rental_email_content($order, $plain_text);
        }
    }

    private function is_rental_order($order)
    {
        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        return !empty($vehicle_data);
    }

// EMAIL CLIENT
    private function display_rental_email_content($order, $plain_text = false)
    {
        global $wpdb;

        // Récupérer toutes les données
        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $customer_data = $order->get_meta('_rental_customer_data');
        $insurance_slug = $order->get_meta('_rental_insurance');
        $selected_options = $order->get_meta('_rental_options');
        $options_quantities = $order->get_meta('_rental_options_quantities');

        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vb_bookings WHERE wc_order_id = %d",
            $order->get_id()
        ));

        $vehicle = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vb_vehicles WHERE id = %d",
            $vehicle_data['vehicle_id']
        ));

        // Préparer les données pour les templates
        $template_data = array(
            'order' => $order,
            'vehicle_data' => $vehicle_data,
            'customer_data' => $customer_data,
            'booking' => $booking,
            'vehicle' => $vehicle,
            'insurance_slug' => $insurance_slug,
            'selected_options' => $selected_options,
            'options_quantities' => $options_quantities,
            'wpdb' => $wpdb
        );

        // Charger le template client
        if ($plain_text) {
            $this->load_email_template('rental-confirmation-plain.php', $template_data);
        } else {
            $this->load_email_template('rental-confirmation-html.php', $template_data);
        }
    }

// EMAIL ADMIN
    private function display_rental_admin_email_content($order, $plain_text = false)
    {
        global $wpdb;

        // Récupérer toutes les données
        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $customer_data = $order->get_meta('_rental_customer_data');
        $insurance_slug = $order->get_meta('_rental_insurance');
        $selected_options = $order->get_meta('_rental_options');
        $options_quantities = $order->get_meta('_rental_options_quantities');

        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vb_bookings WHERE wc_order_id = %d",
            $order->get_id()
        ));

        $vehicle = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vb_vehicles WHERE id = %d",
            $vehicle_data['vehicle_id']
        ));

        // Préparer les données pour les templates
        $template_data = array(
            'order' => $order,
            'vehicle_data' => $vehicle_data,
            'customer_data' => $customer_data,
            'booking' => $booking,
            'vehicle' => $vehicle,
            'insurance_slug' => $insurance_slug,
            'selected_options' => $selected_options,
            'options_quantities' => $options_quantities,
            'wpdb' => $wpdb
        );

        // Charger le template admin
        if ($plain_text) {
            $this->load_email_template('rental-agency-notification-plain.php', $template_data);
        } else {
            $this->load_email_template('rental-agency-notification.php', $template_data);
        }
    }

    /**
     * Charger un template d'email
     */
    private function load_email_template($template_name, $data = array())
    {
        $template_path = VB_PLUGIN_PATH . 'templates/emails/' . $template_name;

        if (file_exists($template_path)) {
            // Extraire les variables pour les rendre disponibles dans le template
            extract($data);
            include $template_path;
        } else {
            error_log('Template email non trouvé : ' . $template_path);
        }
    }

    /* -------------------------------------------------- FIN PARTIE MAIL -------------------------------------------------------*/

    /**
     * Gère la suppression définitive d'une commande WooCommerce
     */
    public function handle_order_deletion($order_id, $order)
    {
        error_log('=== SUPPRESSION DÉFINITIVE COMMANDE WC: ' . $order_id . ' ===');
        $this->delete_booking_by_order_id($order_id);
    }

    /**
     * Gère la mise à la corbeille d'une commande WooCommerce
     */
    public function handle_order_trash($post_id)
    {
        if (get_post_type($post_id) === 'shop_order' || get_post_type($post_id) === 'wc_order') {
            error_log('=== MISE À LA CORBEILLE COMMANDE WC: ' . $post_id . ' ===');
            $this->delete_booking_by_order_id($post_id);
        } else {
            global $wpdb;
            $bookings_table = $wpdb->prefix . 'vb_bookings';
            $existing_booking = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $bookings_table WHERE wc_order_id = %d",
                $post_id
            ));

            if ($existing_booking) {
                error_log('=== MISE À LA CORBEILLE COMMANDE WC (détectée par booking): ' . $post_id . ' ===');
                $this->delete_booking_by_order_id($post_id);
            }
        }
    }

    /**
     * Gère la restauration d'une commande WooCommerce depuis la corbeille
     */
    public function handle_order_untrash($post_id)
    {
        if (get_post_type($post_id) === 'shop_order') {
            error_log('=== RESTAURATION COMMANDE WC: ' . $post_id . ' ===');
            $order = wc_get_order($post_id);
            if ($order) {
                $this->handle_order_creation_new($post_id, $order);
            }
        }
    }

    /**
     * Supprime une réservation et libère les disponibilités
     */
    private function delete_booking_by_order_id($order_id)
    {
        global $wpdb;
        $bookings_table = $wpdb->prefix . 'vb_bookings';
        $availability_table = $wpdb->prefix . 'vb_availability';

        // Récupérer la réservation avant suppression
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $bookings_table WHERE wc_order_id = %d",
            $order_id
        ));

        if (!$booking) {
            error_log('❌ Aucune réservation trouvée pour la commande WC: ' . $order_id);
            return false;
        }

        error_log('✅ Réservation trouvée ID: ' . $booking->id . ' pour véhicule: ' . $booking->vehicle_id);

        // Supprimer la réservation
        $result = $wpdb->delete(
            $bookings_table,
            ['id' => $booking->id],
            ['%d']
        );

        if ($result) {
            error_log('✅ Réservation ' . $booking->id . ' supprimée avec succès');
            return true;
        } else {
            error_log('❌ Erreur lors de la suppression de la réservation: ' . $wpdb->last_error);
            return false;
        }
    }

    /**
     * Gère la suppression via WooCommerce (HPOS)
     */
    public function handle_wc_order_deletion($order_id)
    {
        error_log('=== SUPPRESSION WC ORDER (HPOS): ' . $order_id . ' ===');
        $this->delete_booking_by_order_id($order_id);
    }

    /**
     * Gère la mise à la corbeille via WooCommerce (HPOS)
     */
    public function handle_wc_order_trash($order_id)
    {
        error_log('=== CORBEILLE WC ORDER (HPOS): ' . $order_id . ' ===');
        $this->delete_booking_by_order_id($order_id);
    }

//    ================================================================ PARTIE AFFICHAGE COMMANDE WOOCOMMERCE ADMIN ================================================================

    /**
     * Supprime le bouton "Ajouter une commande" avec JavaScript
     */
    function vb_remove_add_order_button_js()
    {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'woocommerce_page_wc-orders') {
            ?>
            <script type="text/javascript">
                jQuery(document).ready(function ($) {
                    $('.page-title-action').remove();
                });
            </script>
            <?php
        }
    }


    /**
     * Ajouter les hooks pour les meta boxes
     */
    public function init_admin_metaboxes()
    {
        add_action('add_meta_boxes', array($this, 'add_rental_meta_boxes'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
//        add_action('woocommerce_admin_order_data_after_billing_address', 'vb_display_drivers_in_order');
    }

    public function add_rental_meta_boxes()
    {
        // Support pour les deux types de screens
        $screens = ['shop_order', 'woocommerce_page_wc-orders'];

        foreach ($screens as $screen) {
            // NE PAS supprimer la meta box par défaut, juste ajouter la nôtre
            remove_meta_box('woocommerce-order-data', $screen, 'normal');
//             remove_meta_box('woocommerce-order-items', $screen, 'normal');

            add_meta_box(
                'rental-booking-details',
                'Détails de la réservation',
                array($this, 'render_custom_order_data_meta_box'),
                $screen,
                'normal',
                'high'
            );
        }
    }

    public function render_custom_order_data_meta_box($post_or_order)
    {
        // Support pour HPOS et posts classiques
        if (is_object($post_or_order) && method_exists($post_or_order, 'get_id')) {
            $order = $post_or_order;
            $order_id = $order->get_id();
        } else {
            $order = wc_get_order($post_or_order->ID);
            $order_id = $post_or_order->ID;
        }

        if (!$order) return;

        // Récupérer les données de réservation depuis notre table
        global $wpdb;
        $booking = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}vb_bookings WHERE wc_order_id = %d",
            $order_id
        ));

        // Récupérer les données depuis les meta de la commande aussi
        $vehicle_data = $order->get_meta('_rental_vehicle_data');
        $insurance_slug = $order->get_meta('_rental_insurance');
        $selected_options = $order->get_meta('_rental_options');

        ?>
        <div class="rental-booking-container">
            <h2 class="rental-booking-header">Détails de la réservation n°<?php echo $order_id; ?></h2>

            <div class="rental-basic-info">
                <div class="info-grid">
                    <div class="info-item">
                        <strong>Statut:</strong> <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>
                    </div>
                    <div class="info-item">
                        <strong>Date de
                            création:</strong> <?php echo $order->get_date_created()->format('d/m/Y à H:i'); ?>
                    </div>
                    <div class="info-item">
                        <strong>Total:</strong> <?php echo $order->get_formatted_order_total(); ?>
                    </div>
                    <?php if ($booking): ?>
                        <div class="info-item">
                            <strong>Type de location:</strong> <?php echo esc_html($booking->type_location); ?>
                        </div>
                        <div class="info-item">
                            <strong>Conducteur +25 ans:</strong> <?php echo $booking->over_25 ? 'Oui' : 'Non'; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($booking): ?>
                <!-- Section Informations de location -->
                <div class="rental-section rental-location-section">
                    <h3 class="rental-section-title">Informations de location</h3>
                    <div class="rental-location-grid">
                        <div class="location-info">
                            <h4>Départ</h4>
                            <div class="date-time"><?php echo date('d/m/Y', strtotime($booking->start_date)); ?></div>
                            <div class="date-time"><?php echo date('H:i', strtotime($booking->start_date)); ?></div>
                            <div class="place"><?php echo esc_html($booking->start_location); ?></div>
                        </div>

                        <div class="location-arrow">→</div>

                        <div class="location-info">
                            <h4>Retour</h4>
                            <div class="date-time"><?php echo date('d/m/Y', strtotime($booking->end_date)); ?></div>
                            <div class="date-time"><?php echo date('H:i', strtotime($booking->end_date)); ?></div>
                            <div class="place"><?php echo esc_html($booking->return_agency); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Section Véhicule -->
                <div class="rental-section rental-vehicle-section">
                    <h3 class="rental-section-title">Véhicule</h3>
                    <?php
                    $vehicle = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}vb_vehicles WHERE id = %d",
                        $booking->vehicle_id
                    ));
                    ?>
                    <?php if ($vehicle): ?>
                        <div class="vehicle-card">
                            <?php
                            // Récupérer l'image du véhicule
                            $vehicle_image = '';
                            if ($vehicle->image_id) {
                                $vehicle_image = wp_get_attachment_url($vehicle->image_id);
                            }
                            ?>

                            <?php if ($vehicle_image): ?>
                                <img src="<?php echo esc_url($vehicle_image); ?>"
                                     alt="<?php echo esc_attr($vehicle->name); ?>" class="vehicle-image">
                            <?php else: ?>
                                <div style="width: 120px; height: 80px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 11px;">
                                    Pas d'image
                                </div>
                            <?php endif; ?>

                            <div class="vehicle-info-content">
                                <div class="vehicle-name"><?php echo esc_html($vehicle->name . ' (' . $vehicle->type . ')'); ?></div>
                                <div class="vehicle-details">
                                    <div class="vehicle-detail-item">
                                        <strong>Prix/jour</strong>
                                        <?php echo number_format($vehicle->price_per_day, 2); ?>€
                                    </div>
                                    <div class="vehicle-detail-item">
                                        <strong>Places</strong>
                                        <?php echo $vehicle->seats; ?> sièges
                                    </div>
                                    <div class="vehicle-detail-item">
                                        <strong>Portes</strong>
                                        <?php echo $vehicle->doors; ?> portes
                                    </div>
                                    <div class="vehicle-detail-item">
                                        <strong>Transmission</strong>
                                        <?php echo esc_html($vehicle->transmission); ?>
                                    </div>
                                    <div class="vehicle-detail-item">
                                        <strong>Carburant</strong>
                                        <?php echo esc_html($vehicle->fuel_type); ?>
                                    </div>
                                    <div class="vehicle-detail-item">
                                        <strong>Climatisation</strong>
                                        <?php echo $vehicle->air_conditioning ? 'Oui' : 'Non'; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="rental-debug">
                            <p><strong>Véhicule:</strong> ID <?php echo $booking->vehicle_id; ?> (véhicule non trouvé)
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Section Assurance -->
                <div class="rental-section rental-insurance-section">
                    <h3 class="rental-section-title">Assurance</h3>
                    <?php if ($insurance_slug && $insurance_slug !== 'standard'): ?>
                        <?php
                        $insurance = $wpdb->get_row($wpdb->prepare(
                            "SELECT * FROM {$wpdb->prefix}vb_insurances WHERE slug = %s",
                            $insurance_slug
                        ));
                        ?>
                        <?php if ($insurance): ?>
                            <div class="insurance-card">
                                <div class="insurance-name"><?php echo esc_html($insurance->name); ?></div>
                                <div class="insurance-price">
                                    Prix: <?php echo number_format($insurance->price_per_day, 2); ?>€/jour
                                </div>
                                <?php if ($insurance->description): ?>
                                    <p style="margin-top: 10px; color: #666;"><?php echo esc_html($insurance->description); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="rental-debug">
                                <p><strong>Assurance:</strong> <?php echo esc_html($insurance_slug); ?> (non trouvée)
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="insurance-card">
                            <div class="insurance-name">Assurance Standard</div>
                            <p style="color: #666; margin-top: 10px;">Assurance de base incluse dans le prix</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Section Options -->
                <div class="rental-section rental-options-section">
                    <h3 class="rental-section-title">Options supplémentaires</h3>

                    <?php
                    $has_options = false;
                    $options_html = '';

                    // Options depuis la base
                    if (!empty($selected_options) && is_array($selected_options)):
                        foreach ($selected_options as $option_id):
                            $option = $wpdb->get_row($wpdb->prepare(
                                "SELECT * FROM {$wpdb->prefix}vb_options WHERE id = %s",
                                $option_id
                            ));
                            if ($option):
                                $has_options = true;
                                $options_html .= '<div class="option-item">';
                                $options_html .= '<div class="option-name">' . esc_html($option->name) . '</div>';
                                $options_html .= '<div class="option-price">' . number_format($option->price, 2) . '€</div>';
                                $options_html .= '</div>';
                            endif;
                        endforeach;
                    endif;

                    // Options avec quantité depuis les fees (EN EXCLUANT LES ASSURANCES)
                    $fees = $order->get_fees();
                    if (!empty($fees)):
                        foreach ($fees as $fee):
                            $fee_name = $fee->get_name();
                            // Filtrer les assurances
                            $is_insurance = (
                                strpos(strtolower($fee_name), 'assurance') !== false ||
                                strpos(strtolower($fee_name), 'insurance') !== false
                            );

                            if (!$is_insurance): // Afficher seulement si ce n'est PAS une assurance
                                $has_options = true;
                                $options_html .= '<div class="option-item">';
                                $options_html .= '<div class="option-name">' . esc_html($fee->get_name()) . '</div>';
                                $options_html .= '<div class="option-price">' . number_format($fee->get_amount(), 2) . '€</div>';
                                $options_html .= '</div>';
                            endif;
                        endforeach;
                    endif;
                    ?>

                    <?php if ($has_options): ?>
                        <div class="options-grid">
                            <?php echo $options_html; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-data-message">
                            Aucune option supplémentaire sélectionnée
                        </div>
                    <?php endif; ?>
                </div>

                <div class="rental-section rental-pricing-section">
                    <h3 class="rental-section-title">Récapitulatif des prix</h3>

                    <div class="pricing-breakdown">
                        <!-- Prix véhicule -->
                        <?php if ($vehicle): ?>
                            <?php
                            $rental_days = $vehicle_data ? $vehicle_data['rental_days'] : 1;
                            $vehicle_total = $vehicle->price_per_day * $rental_days;
                            ?>
                            <div class="price-line">
                                <span class="price-item"><?php echo esc_html($vehicle->name); ?> (<?php echo $rental_days; ?> jour<?php echo $rental_days > 1 ? 's' : ''; ?>)</span>
                                <span class="price-amount"><?php echo number_format($vehicle_total, 2); ?>€</span>
                            </div>
                        <?php endif; ?>

                        <!-- Prix assurance -->
                        <?php if ($insurance_slug && $insurance_slug !== 'standard'): ?>
                            <?php if ($insurance): ?>
                                <?php
                                $insurance_total = $insurance->price_per_day * $rental_days;
                                ?>
                                <div class="price-line">
                                    <span class="price-item">Assurance <?php echo esc_html($insurance->name); ?></span>
                                    <span class="price-amount"><?php echo number_format($insurance_total, 2); ?>€</span>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="price-line">
                                <span class="price-item">Assurance Standard</span>
                                <span class="price-amount">Incluse</span>
                            </div>
                        <?php endif; ?>

                        <!-- Options depuis la base -->
                        <?php if (!empty($selected_options) && is_array($selected_options)): ?>
                            <?php foreach ($selected_options as $option_id): ?>
                                <?php
                                $option = $wpdb->get_row($wpdb->prepare(
                                    "SELECT * FROM {$wpdb->prefix}vb_options WHERE id = %s",
                                    $option_id
                                ));
                                ?>
                                <?php if ($option): ?>
                                    <div class="price-line">
                                        <span class="price-item"><?php echo esc_html($option->name); ?></span>
                                        <span class="price-amount"><?php echo number_format($option->price, 2); ?>€</span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Options avec quantité depuis les fees (EN EXCLUANT LES ASSURANCES) -->
                        <?php $fees = $order->get_fees(); ?>
                        <?php if (!empty($fees)): ?>
                            <?php foreach ($fees as $fee): ?>
                                <?php
                                $fee_name = $fee->get_name();
                                // Filtrer les assurances
                                $is_insurance = (
                                    strpos(strtolower($fee_name), 'assurance') !== false ||
                                    strpos(strtolower($fee_name), 'insurance') !== false
                                );
                                ?>

                                <?php if (!$is_insurance): // Afficher seulement si ce n'est PAS une assurance ?>
                                    <div class="price-line">
                                        <span class="price-item"><?php echo esc_html($fee->get_name()); ?></span>
                                        <span class="price-amount"><?php echo number_format($fee->get_amount(), 2); ?>€</span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Total -->
                        <div class="price-total-line">
                            <span class="price-total-label">TOTAL</span>
                            <span class="price-total-amount"><?php echo $order->get_formatted_order_total(); ?></span>
                        </div>
                    </div>
                </div>
                <!-- Section Informations Client -->
                <div class="rental-section rental-customer-section">
                    <h3 class="rental-section-title">Informations Client et Documents</h3>

                    <?php
                    $customer_data = $order->get_meta('_rental_customer_data');
                    $documents_data = $order->get_meta('_rental_documents');
                    $options_quantities = $order->get_meta('_rental_options_quantities');
                    ?>

                    <?php if ($customer_data): ?>
                        <!-- Conducteur principal -->
                        <div class="customer-info-card">
                            <h4>👤 Conducteur Principal</h4>
                            <div class="customer-details-grid">
                                <div class="customer-detail">
                                    <strong>Nom:</strong>
                                    <?php echo esc_html(($customer_data['main_first_name'] ?? '') . ' ' . ($customer_data['main_last_name'] ?? '')); ?>
                                </div>
                                <div class="customer-detail">
                                    <strong>Email:</strong>
                                    <?php echo esc_html($customer_data['main_email'] ?? 'Non renseigné'); ?>
                                </div>
                                <div class="customer-detail">
                                    <strong>Téléphone:</strong>
                                    <?php echo esc_html($customer_data['main_phone'] ?? 'Non renseigné'); ?>
                                </div>
                                <div class="customer-detail">
                                    <strong>Date de naissance:</strong>
                                    <?php
                                    $birth_date = $customer_data['main_birth_date'] ?? '';
                                    echo $birth_date ? date('d/m/Y', strtotime($birth_date)) : 'Non renseignée';
                                    ?>
                                </div>
                                <div class="customer-detail">
                                    <strong>Permis obtenu le:</strong>
                                    <?php
                                    $license_date = $customer_data['main_license_date'] ?? '';
                                    echo $license_date ? date('d/m/Y', strtotime($license_date)) : 'Non renseigné';
                                    ?>
                                </div>
                                <div class="customer-detail full-width">
                                    <strong>Adresse:</strong>
                                    <?php echo esc_html($customer_data['main_address'] ?? 'Non renseignée'); ?>
                                </div>
                            </div>

                            <!-- Documents conducteur principal -->
                            <?php if ($documents_data): ?>
                                <div class="documents-section">
                                    <h5>📄 Documents</h5>
                                    <div class="documents-links">
                                        <?php if (isset($documents_data['main_id_card']['url'])): ?>
                                            <a href="<?php echo esc_url($documents_data['main_id_card']['url']); ?>"
                                               target="_blank" class="doc-link">
                                                🆔 Carte d'identité
                                            </a>
                                        <?php endif; ?>
                                        <?php if (isset($documents_data['main_license']['url'])): ?>
                                            <a href="<?php echo esc_url($documents_data['main_license']['url']); ?>"
                                               target="_blank" class="doc-link">
                                                🚗 Permis de conduire
                                            </a>
                                        <?php endif; ?>
                                        <?php if (isset($documents_data['main_proof_address']['url'])): ?>
                                            <a href="<?php echo esc_url($documents_data['main_proof_address']['url']); ?>"
                                               target="_blank" class="doc-link">
                                                🏠 Justificatif de domicile
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Conducteurs supplémentaires -->
                        <?php
                        $additional_drivers = intval($options_quantities['additional_driver'] ?? 0);
                        if ($additional_drivers > 0):
                            ?>
                            <?php for ($i = 1; $i <= $additional_drivers; $i++): ?>
                            <div class="customer-info-card additional-driver-card">
                                <h4>👤 Conducteur Supplémentaire <?php echo $i; ?></h4>
                                <div class="customer-details-grid">
                                    <div class="customer-detail">
                                        <strong>Nom:</strong>
                                        <?php echo esc_html(($customer_data["driver_{$i}_first_name"] ?? '') . ' ' . ($customer_data["driver_{$i}_last_name"] ?? '')); ?>
                                    </div>
                                    <div class="customer-detail">
                                        <strong>Email:</strong>
                                        <?php echo esc_html($customer_data["driver_{$i}_email"] ?? 'Non renseigné'); ?>
                                    </div>
                                    <div class="customer-detail">
                                        <strong>Téléphone:</strong>
                                        <?php echo esc_html($customer_data["driver_{$i}_phone"] ?? 'Non renseigné'); ?>
                                    </div>
                                    <div class="customer-detail">
                                        <strong>Date de naissance:</strong>
                                        <?php
                                        $birth_date = $customer_data["driver_{$i}_birth_date"] ?? '';
                                        echo $birth_date ? date('d/m/Y', strtotime($birth_date)) : 'Non renseignée';
                                        ?>
                                    </div>
                                    <div class="customer-detail">
                                        <strong>Permis obtenu le:</strong>
                                        <?php
                                        $license_date = $customer_data["driver_{$i}_license_date"] ?? '';
                                        echo $license_date ? date('d/m/Y', strtotime($license_date)) : 'Non renseigné';
                                        ?>
                                    </div>
                                </div>

                                <!-- Documents conducteur supplémentaire -->
                                <?php if ($documents_data): ?>
                                    <div class="documents-section">
                                        <h5>📄 Documents</h5>
                                        <div class="documents-links">
                                            <?php if (isset($documents_data["driver_{$i}_id_card"]['url'])): ?>
                                                <a href="<?php echo esc_url($documents_data["driver_{$i}_id_card"]['url']); ?>"
                                                   target="_blank" class="doc-link">
                                                    🆔 Carte d'identité
                                                </a>
                                            <?php endif; ?>
                                            <?php if (isset($documents_data["driver_{$i}_license"]['url'])): ?>
                                                <a href="<?php echo esc_url($documents_data["driver_{$i}_license"]['url']); ?>"
                                                   target="_blank" class="doc-link">
                                                    🚗 Permis de conduire
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="no-data-message">
                            Aucune donnée client trouvée pour cette commande.
                        </div>
                    <?php endif; ?>
                </div>

            <?php else: ?>
                <div class="rental-section">
                    <div class="rental-debug">
                        <p><strong>Aucune donnée de réservation trouvée dans la base de données.</strong></p>
                        <p>Recherche pour wc_order_id = <?php echo $order_id; ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    // Méthode pour charger le CSS
    public function enqueue_admin_styles($hook)
    {
        if ($hook === 'post.php' || $hook === 'edit.php' || (isset($_GET['page']) && $_GET['page'] === 'wc-orders')) {
            wp_enqueue_style(
                'rental-woocommerce-data',
                plugin_dir_url(__FILE__) . '../assets/css/woocommerce_data.css',
                array(),
                '1.0.0'
            );
        }
    }

}

new VB_WooCommerce_Integration();

