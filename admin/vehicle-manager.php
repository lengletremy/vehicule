<?php

// Sécurité de base
if (!defined('ABSPATH')) {
    exit;
}

function vb_vehicles_page_callback() {
    global $wpdb;
    $vehicles_table = $wpdb->prefix . 'vb_vehicles';
    $message = '';

    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
        if (isset($_GET['_wpnonce']) && wp_verify_nonce($_GET['_wpnonce'], 'delete_vehicle_' . $_GET['id'])) {
            $vehicle_id = intval($_GET['id']);
            $wpdb->delete($vehicles_table, ['id' => $vehicle_id]);
            $message = '<div class="updated"><p>Véhicule supprimé avec succès.</p></div>';
        } else {
            $message = '<div class="error"><p>Erreur de vérification de sécurité. Veuillez réessayer.</p></div>';
        }
    }

    // Ajout d'un véhicule
    if (isset($_POST['vb_add_vehicle'])) {
        $type = sanitize_text_field($_POST['vb_type']);
        $name = sanitize_text_field($_POST['vb_name']);
        $price = floatval($_POST['vb_price']);
        $quantity = intval($_POST['vb_quantity']);
        $seats = intval($_POST['vb_seats']);
        $doors = intval($_POST['vb_doors']);
        $transmission = sanitize_text_field($_POST['vb_transmission']);
        $air_conditioning = intval($_POST['vb_air_conditioning']);
        $fuel_type = sanitize_text_field($_POST['vb_fuel_type']);
        $image_id = intval($_POST['vb_image_id']);

        $wpdb->insert(
            $vehicles_table,
            [
                'type' => $type,
                'name' => $name,
                'price_per_day' => $price,
                'quantity' => $quantity,
                'seats' => $seats,
                'doors' => $doors,
                'transmission' => $transmission,
                'air_conditioning' => $air_conditioning,
                'fuel_type' => $fuel_type,
                'image_id' => $image_id
            ]
        );
        $message = '<div class="updated"><p>Véhicule ajouté avec succès.</p></div>';
    }

    // Suppression d'un véhicule
    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
        $vehicle_id = intval($_GET['id']);
        $wpdb->delete($vehicles_table, ['id' => $vehicle_id]);
        $message = '<div class="updated"><p>Véhicule supprimé avec succès.</p></div>';
    }

    // Mise à jour d'un véhicule
    if (isset($_POST['vb_update_vehicle']) && isset($_POST['vehicle_id'])) {
        $vehicle_id = intval($_POST['vehicle_id']);
        $type = sanitize_text_field($_POST['vb_type']);
        $name = sanitize_text_field($_POST['vb_name']);
        $price = floatval($_POST['vb_price']);
        $quantity = intval($_POST['vb_quantity']);
        $seats = intval($_POST['vb_seats']);
        $doors = intval($_POST['vb_doors']);
        $transmission = sanitize_text_field($_POST['vb_transmission']);
        $air_conditioning = intval($_POST['vb_air_conditioning']);
        $fuel_type = sanitize_text_field($_POST['vb_fuel_type']);
        $image_id = intval($_POST['vb_image_id']);

        $wpdb->update(
            $vehicles_table,
            [
                'type' => $type,
                'name' => $name,
                'price_per_day' => $price,
                'quantity' => $quantity,
                'seats' => $seats,
                'doors' => $doors,
                'transmission' => $transmission,
                'air_conditioning' => $air_conditioning,
                'fuel_type' => $fuel_type,
                'image_id' => $image_id
            ],
            ['id' => $vehicle_id]
        );
        $message = '<div class="updated"><p>Véhicule mis à jour avec succès.</p></div>';
    }

    // Affichage du formulaire de modification
    $editing = false;
    $edit_vehicle = null;
    if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
        $vehicle_id = intval($_GET['id']);
        $edit_vehicle = $wpdb->get_row($wpdb->prepare("SELECT * FROM $vehicles_table WHERE id = %d", $vehicle_id));
        if ($edit_vehicle) {
            $editing = true;
        }
    }

    // Liste des véhicules
    $vehicles = $wpdb->get_results("SELECT * FROM $vehicles_table");

    echo '<div class="wrap">';
    echo '<h1>Gérer les véhicules</h1>';

    echo $message;

    // Formulaire d'ajout ou de modification
    if ($editing) {
        echo '<h2>Modifier un véhicule</h2>';
        echo '<form method="post">';
        echo '<input type="hidden" name="vehicle_id" value="' . esc_attr($edit_vehicle->id) . '">';
    } else {
        echo '<h2>Ajouter un véhicule</h2>';
        echo '<form method="post">';
    }
    ?>
    <table class="form-table">
        <tr>
            <th scope="row"><label for="vb_type">Type</label></th>
            <td>
                <select name="vb_type" id="vb_type" required>
                    <option value="citadine" <?php echo $editing && $edit_vehicle->type == 'citadine' ? 'selected' : ''; ?>>Citadine</option>
                    <option value="fourgon" <?php echo $editing && $edit_vehicle->type == 'fourgon' ? 'selected' : ''; ?>>Fourgon</option>
                    <option value="berline" <?php echo $editing && $edit_vehicle->type == 'berline' ? 'selected' : ''; ?>>Berline</option>
                    <option value="suv" <?php echo $editing && $edit_vehicle->type == 'suv' ? 'selected' : ''; ?>>SUV</option>
                    <option value="monospace" <?php echo $editing && $edit_vehicle->type == 'monospace' ? 'selected' : ''; ?>>Monospace</option>
                    <option value="utilitaire" <?php echo $editing && $edit_vehicle->type == 'utilitaire' ? 'selected' : ''; ?>>Utilitaire</option>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_name">Nom</label></th>
            <td><input name="vb_name" type="text" required value="<?php echo $editing ? esc_attr($edit_vehicle->name) : ''; ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_price">Prix par jour (€)</label></th>
            <td><input name="vb_price" type="number" step="0.01" required value="<?php echo $editing ? esc_attr($edit_vehicle->price_per_day) : ''; ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_quantity">Quantité</label></th>
            <td><input name="vb_quantity" type="number" min="1" required value="<?php echo $editing ? esc_attr($edit_vehicle->quantity) : '1'; ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_seats">Nombre de sièges</label></th>
            <td><input name="vb_seats" type="number" min="1" required value="<?php echo $editing ? esc_attr($edit_vehicle->seats) : '5'; ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_doors">Nombre de portes</label></th>
            <td><input name="vb_doors" type="number" min="2" required value="<?php echo $editing ? esc_attr($edit_vehicle->doors) : '5'; ?>"></td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_transmission">Transmission</label></th>
            <td>
                <select name="vb_transmission" id="vb_transmission">
                    <option value="Manuelle" <?php echo $editing && $edit_vehicle->transmission == 'Manuelle' ? 'selected' : ''; ?>>Manuelle</option>
                    <option value="Automatique" <?php echo $editing && $edit_vehicle->transmission == 'Automatique' ? 'selected' : ''; ?>>Automatique</option>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_air_conditioning">Climatisation</label></th>
            <td>
                <select name="vb_air_conditioning" id="vb_air_conditioning">
                    <option value="1" <?php echo $editing && $edit_vehicle->air_conditioning == 1 ? 'selected' : ''; ?>>Oui</option>
                    <option value="0" <?php echo $editing && $edit_vehicle->air_conditioning == 0 ? 'selected' : ''; ?>>Non</option>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_fuel_type">Type de carburant</label></th>
            <td>
                <select name="vb_fuel_type" id="vb_fuel_type">
                    <option value="Essence" <?php echo $editing && $edit_vehicle->fuel_type == 'Essence' ? 'selected' : ''; ?>>Essence</option>
                    <option value="Diesel" <?php echo $editing && $edit_vehicle->fuel_type == 'Diesel' ? 'selected' : ''; ?>>Diesel</option>
                    <option value="Hybride" <?php echo $editing && $edit_vehicle->fuel_type == 'Hybride' ? 'selected' : ''; ?>>Hybride</option>
                    <option value="Électrique" <?php echo $editing && $edit_vehicle->fuel_type == 'Électrique' ? 'selected' : ''; ?>>Électrique</option>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="vb_image">Image</label></th>
            <td>
                <div class="image-preview-wrapper">
                    <img id="image-preview" src="<?php echo $editing && $edit_vehicle->image_id ? wp_get_attachment_url($edit_vehicle->image_id) : ''; ?>" style="max-width: 200px; <?php echo $editing && $edit_vehicle->image_id ? '' : 'display: none;'; ?>">
                </div>
                <input type="hidden" name="vb_image_id" id="vb_image_id" value="<?php echo $editing ? esc_attr($edit_vehicle->image_id) : ''; ?>">
                <button type="button" class="button" id="upload_image_button">Choisir une image</button>
                <button type="button" class="button" id="remove_image_button" style="<?php echo $editing && $edit_vehicle->image_id ? '' : 'display: none;'; ?>">Supprimer l'image</button>
            </td>
        </tr>
    </table>
    <?php if ($editing) : ?>
        <p><input type="submit" name="vb_update_vehicle" class="button button-primary" value="Mettre à jour le véhicule"></p>
        <p><a href="<?php echo admin_url('admin.php?page=vb-vehicles'); ?>" class="button">Annuler</a></p>
    <?php else : ?>
        <p><input type="submit" name="vb_add_vehicle" class="button button-primary" value="Ajouter le véhicule"></p>
    <?php endif; ?>
    </form>

    <h2>Liste des véhicules</h2>
    <table class="widefat">
        <thead>
        <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Nom</th>
            <th>Prix/jour</th>
            <th>Quantité</th>
            <th>Image</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php
        if ($vehicles) {
            foreach ($vehicles as $vehicle) {
                $image = wp_get_attachment_url($vehicle->image_id);
                echo '<tr>
                        <td>' . esc_html($vehicle->id) . '</td>
                        <td>' . esc_html($vehicle->type) . '</td>
                        <td>' . esc_html($vehicle->name) . '</td>
                        <td>' . esc_html($vehicle->price_per_day) . ' €</td>
                        <td>' . esc_html($vehicle->quantity) . '</td>
                        <td>' . ($image ? '<img src="' . esc_url($image) . '" width="100">' : 'Pas d\'image') . '</td>
                        <td>
                            <a href="' . esc_url(add_query_arg([
                        'page' => 'vb-vehicles',
                        'action' => 'edit',
                        'id' => $vehicle->id
                    ], admin_url('admin.php'))) . '" class="button button-small">Modifier</a>
                            <a href="' . esc_url(wp_nonce_url(add_query_arg([
                        'page' => 'vb-vehicles',
                        'action' => 'delete',
                        'id' => $vehicle->id
                    ], admin_url('admin.php')), 'delete_vehicle_' . $vehicle->id)) . '" class="button button-small" onclick="return confirm(\'Êtes-vous sûr de vouloir supprimer ce véhicule ?\')">Supprimer</a>
                        </td>
                    </tr>';
            }
        } else {
            echo '<tr><td colspan="7">Aucun véhicule trouvé.</td></tr>';
        }
        ?>
        </tbody>
    </table>

    <script>
        jQuery(document).ready(function($) {
            // Gestion de l'upload d'image via la Media Library
            $('#upload_image_button').click(function(e) {
                e.preventDefault();

                var image_frame;

                if (image_frame) {
                    image_frame.open();
                    return;
                }

                image_frame = wp.media({
                    title: 'Sélectionner une image',
                    multiple: false,
                    library: {
                        type: 'image'
                    }
                });

                image_frame.on('select', function() {
                    var attachment = image_frame.state().get('selection').first().toJSON();
                    $('#vb_image_id').val(attachment.id);
                    $('#image-preview').attr('src', attachment.url).show();
                    $('#remove_image_button').show();
                });

                image_frame.open();
            });

            // Suppression de l'image
            $('#remove_image_button').click(function(e) {
                e.preventDefault();
                $('#vb_image_id').val('');
                $('#image-preview').attr('src', '').hide();
                $(this).hide();
            });
        });
    </script>

    </div>
    <?php
}

// Assurez-vous que la Media Library est chargée dans l'admin
function vb_admin_enqueue_scripts() {
    wp_enqueue_media();
}
add_action('admin_enqueue_scripts', 'vb_admin_enqueue_scripts');