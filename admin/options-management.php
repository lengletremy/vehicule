<?php
// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

function vb_options_page_callback() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'vb_options';
    $message = '';
    $message_type = '';

    // Traitement de la suppression
    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $wpdb->delete($table_name, ['id' => $id], ['%d']);
        $message = 'Option supprimée avec succès.';
        $message_type = 'updated';
    }

    // Traitement du formulaire d'ajout/modification
    if (isset($_POST['vb_save_option']) && isset($_POST['vb_option_nonce']) && wp_verify_nonce($_POST['vb_option_nonce'], 'vb_save_option')) {
        $id = isset($_POST['option_id']) ? intval($_POST['option_id']) : 0;
        $name = sanitize_text_field($_POST['option_name']);
        $slug = sanitize_title($_POST['option_slug']);
        $emoji = sanitize_text_field($_POST['option_emoji']);
        $description = sanitize_textarea_field($_POST['option_description']);
        $price = floatval($_POST['option_price']);
        $per_day = isset($_POST['option_per_day']) ? 1 : 0;
        $is_counter = isset($_POST['option_is_counter']) ? 1 : 0;
        $is_popular = isset($_POST['option_is_popular']) ? 1 : 0;

        $data = [
            'name' => $name,
            'slug' => $slug,
            'emoji' => $emoji,
            'description' => $description,
            'price' => $price,
            'per_day' => $per_day,
            'is_counter' => $is_counter,
            'is_popular' => $is_popular
        ];

        if ($id > 0) {
            // Mise à jour
            $wpdb->update($table_name, $data, ['id' => $id], null, ['%d']);
            $message = 'Option mise à jour avec succès.';
        } else {
            // Ajout
            $wpdb->insert($table_name, $data);
            $message = 'Option ajoutée avec succès.';
        }
        $message_type = 'updated';
    }

    // Récupérer les données pour l'édition
    $edit_id = isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id']) ? intval($_GET['id']) : 0;
    $option_to_edit = null;

    if ($edit_id > 0) {
        $option_to_edit = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $edit_id));
    }

    // Liste des options
    $options = $wpdb->get_results("SELECT * FROM $table_name ORDER BY name");

    // Affichage de l'interface
    echo '<div class="wrap">';

    if (!empty($message)) {
        echo '<div class="' . $message_type . '"><p>' . esc_html($message) . '</p></div>';
    }

    echo '<h1>' . ($edit_id > 0 ? 'Modifier une option' : 'Ajouter une option') . '</h1>';
    ?>
    <form method="post" action="">
        <?php wp_nonce_field('vb_save_option', 'vb_option_nonce'); ?>
        <input type="hidden" name="option_id" value="<?php echo $edit_id; ?>">

        <table class="form-table">
            <tr>
                <th scope="row"><label for="option_emoji">Emoji de l'option</label></th>
                <td><input type="text" name="option_emoji" id="option_emoji" value="<?php echo $option_to_edit ? esc_attr($option_to_edit->emoji) : ''; ?>"></td>
            </tr>
            <tr>
                <th scope="row"><label for="option_name">Nom de l'option</label></th>
                <td><input type="text" name="option_name" id="option_name" class="regular-text" value="<?php echo $option_to_edit ? esc_attr($option_to_edit->name) : ''; ?>" required></td>
            </tr>
            <tr>
                <th scope="row"><label for="option_slug">Identifiant unique</label></th>
                <td><input type="text" name="option_slug" id="option_slug" class="regular-text" value="<?php echo $option_to_edit ? esc_attr($option_to_edit->slug) : ''; ?>" required></td>
            </tr>
            <tr>
                <th scope="row"><label for="option_description">Description</label></th>
                <td><textarea name="option_description" id="option_description" class="large-text" rows="3"><?php echo $option_to_edit ? esc_textarea($option_to_edit->description) : ''; ?></textarea></td>
            </tr>
            <tr>
                <th scope="row"><label for="option_price">Prix</label></th>
                <td><input type="number" name="option_price" id="option_price" class="small-text" step="0.01" value="<?php echo $option_to_edit ? esc_attr($option_to_edit->price) : '0'; ?>" required> €</td>
            </tr>
            <tr>
                <th scope="row">Options</th>
                <td>
                    <label>
                        <input type="checkbox" name="option_per_day" <?php checked($option_to_edit && $option_to_edit->per_day); ?>>
                        Prix par jour (multiplié par le nombre de jours)
                    </label>
                    <br>
                    <label>
                        <input type="checkbox" name="option_is_counter" <?php checked($option_to_edit && $option_to_edit->is_counter); ?>>
                        Permet sélection multiple (compteur)
                    </label>
                    <br>
                    <label>
                        <input type="checkbox" name="option_is_popular" <?php checked($option_to_edit && isset($option_to_edit->is_popular) && $option_to_edit->is_popular); ?>>
                        Option populaire (affichera un badge vert)
                    </label>
                </td>
            </tr>
        </table>
        <p class="submit">
            <input type="submit" name="vb_save_option" class="button button-primary" value="<?php echo $edit_id > 0 ? 'Mettre à jour' : 'Ajouter'; ?>">
            <?php if ($edit_id > 0): ?>
                <a href="<?php echo admin_url('admin.php?page=vb-options'); ?>" class="button">Annuler</a>
            <?php endif; ?>
        </p>
    </form>

    <h2>Liste des options</h2>
    <?php if (empty($options)): ?>
        <p>Aucune option n'a été configurée.</p>
    <?php else: ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
            <tr>
                <th>Emoji</th>
                <th>Nom</th>
                <th>Prix</th>
                <th>Par jour</th>
                <th>Type</th>
                <th>Populaire</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($options as $option): ?>
                <tr>
                    <td><?php echo esc_html($option->emoji); ?></td>
                    <td><?php echo esc_html($option->name); ?></td>
                    <td><?php echo number_format($option->price, 2, ',', ' '); ?> €</td>
                    <td><?php echo $option->per_day ? 'Oui' : 'Non'; ?></td>
                    <td><?php echo $option->is_counter ? 'Compteur' : 'Bouton'; ?></td>
                    <td><?php echo isset($option->is_popular) && $option->is_popular ? 'Oui' : 'Non'; ?></td>
                    <td>
                        <a href="?page=vb-options&action=edit&id=<?php echo $option->id; ?>" class="button button-small">Modifier</a>
                        <a href="?page=vb-options&action=delete&id=<?php echo $option->id; ?>" class="button button-small" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette option?');">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php
    echo '</div>';
}