<?php
// Fonction pour ajouter le menu d'administration des assurances
function vb_add_insurance_menu() {
    add_submenu_page(
        'vb-reservations',
        'Gestion des assurances',
        'Assurances',
        'manage_options',
        'vb_insurances',
        'vb_insurance_admin_page'
    );
}
add_action('admin_menu', 'vb_add_insurance_menu', 20);

// Fonction pour afficher la page d'administration des assurances
function vb_insurance_admin_page() {
    // Traitement des actions (ajout, modification, suppression)
    if (isset($_POST['action']) && isset($_POST['vb_insurance_nonce']) && wp_verify_nonce($_POST['vb_insurance_nonce'], 'vb_insurance_action')) {
        $action = sanitize_text_field($_POST['action']);

        if ($action === 'add' || $action === 'update') {
            vb_save_insurance($_POST);
        } elseif ($action === 'delete' && isset($_POST['insurance_id'])) {
            vb_delete_insurance(intval($_POST['insurance_id']));
        }
    }

    // Récupération des assurances existantes
    $insurances = vb_get_all_insurances();
    $edit_id = isset($_GET['edit']) ? intval($_GET['edit']) : 0;
    $insurance_to_edit = $edit_id ? vb_get_insurance_by_id($edit_id) : null;

    ?>
    <div class="wrap">
        <h1>Gestion des assurances</h1>

        <div class="postbox">
            <div class="inside">
                <h2><?php echo $edit_id ? 'Modifier une assurance' : 'Ajouter une assurance'; ?></h2>

                <form method="post" action="">
                    <?php wp_nonce_field('vb_insurance_action', 'vb_insurance_nonce'); ?>
                    <input type="hidden" name="action" value="<?php echo $edit_id ? 'update' : 'add'; ?>">
                    <?php if ($edit_id): ?>
                        <input type="hidden" name="insurance_id" value="<?php echo $edit_id; ?>">
                    <?php endif; ?>

                    <table class="form-table">
                        <tr>
                            <th><label for="name">Nom</label></th>
                            <td>
                                <input type="text" name="name" id="name" class="regular-text" value="<?php echo $insurance_to_edit ? esc_attr($insurance_to_edit->name) : ''; ?>" required>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="slug">Identifiant unique</label></th>
                            <td>
                                <input type="text" name="slug" id="slug" class="regular-text" value="<?php echo $insurance_to_edit ? esc_attr($insurance_to_edit->slug) : ''; ?>" required>
                                <p class="description">Exemple: standard, cover, cover_max</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="price_per_day">Prix par jour (€)</label></th>
                            <td>
                                <input type="number" name="price_per_day" id="price_per_day" class="regular-text" value="<?php echo $insurance_to_edit ? esc_attr($insurance_to_edit->price_per_day) : '0'; ?>" step="0.01" min="0" required>
                                <p class="description">Mettre 0 pour "inclus"</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="description">Description</label></th>
                            <td>
                                <input type="text" name="description" id="description" class="regular-text" value="<?php echo $insurance_to_edit ? esc_attr($insurance_to_edit->description) : ''; ?>">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="features">Caractéristiques</label></th>
                            <td>
                                <textarea name="features" id="features" class="large-text" rows="6"><?php echo $insurance_to_edit ? esc_textarea($insurance_to_edit->features) : ''; ?></textarea>
                                <p class="description">Une caractéristique par ligne</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="is_default">Assurance par défaut</label></th>
                            <td>
                                <input type="checkbox" name="is_default" id="is_default" value="1" <?php checked($insurance_to_edit && $insurance_to_edit->is_default); ?>>
                            </td>
                        </tr>
                    </table>

                    <?php submit_button($edit_id ? 'Mettre à jour' : 'Ajouter'); ?>
                </form>
            </div>
        </div>

        <h2>Assurances existantes</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead>
            <tr>
                <th>Nom</th>
                <th>Identifiant</th>
                <th>Prix/jour</th>
                <th>Par défaut</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($insurances)): ?>
                <tr>
                    <td colspan="5">Aucune assurance trouvée.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($insurances as $insurance): ?>
                    <tr>
                        <td><?php echo esc_html($insurance->name); ?></td>
                        <td><?php echo esc_html($insurance->slug); ?></td>
                        <td>
                            <?php
                            if ($insurance->price_per_day > 0) {
                                echo esc_html(number_format($insurance->price_per_day, 2, ',', ' ')) . ' €';
                            } else {
                                echo 'Inclus';
                            }
                            ?>
                        </td>
                        <td><?php echo $insurance->is_default ? 'Oui' : 'Non'; ?></td>
                        <td>
                            <a href="?page=vb_insurances&edit=<?php echo $insurance->id; ?>" class="button">Modifier</a>
                            <form method="post" action="" style="display:inline;">
                                <?php wp_nonce_field('vb_insurance_action', 'vb_insurance_nonce'); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="insurance_id" value="<?php echo $insurance->id; ?>">
                                <button type="submit" class="button" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette assurance?')">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function vb_save_insurance($data) {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    $is_update = isset($data['action']) && $data['action'] === 'update' && isset($data['insurance_id']);

    $insurance_data = [
        'name' => sanitize_text_field($data['name']),
        'slug' => sanitize_key($data['slug']),
        'price_per_day' => floatval($data['price_per_day']),
        'description' => sanitize_text_field($data['description']),
        'features' => sanitize_textarea_field($data['features']),
        'is_default' => isset($data['is_default']) ? 1 : 0
    ];

    // Si une assurance est définie par défaut, désactiver les autres
    if ($insurance_data['is_default']) {
        $wpdb->update($table, ['is_default' => 0], ['is_default' => 1]);
    }

    if ($is_update) {
        $wpdb->update(
            $table,
            $insurance_data,
            ['id' => intval($data['insurance_id'])]
        );
    } else {
        $wpdb->insert($table, $insurance_data);
    }
}

function vb_delete_insurance($id) {
    global $wpdb;
    $table = $wpdb->prefix . 'vb_insurances';

    $wpdb->delete($table, ['id' => $id]);
}
