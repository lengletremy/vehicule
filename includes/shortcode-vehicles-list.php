<?php
if (!defined('ABSPATH')) {
    exit;
}

function vb_register_vehicles_list_shortcode() {
    add_shortcode('vehicle_list', 'vb_vehicles_list_shortcode');
}
add_action('init', 'vb_register_vehicles_list_shortcode');

function vb_vehicles_list_shortcode() {
    $vehicles = vb_get_all_vehicles();

    ob_start();
    ?>
    <div class="vehicle-list-container">
        <h2>Notre flotte de véhicules</h2>

        <?php if (empty($vehicles)) : ?>
            <p>Aucun véhicule disponible actuellement.</p>
        <?php else : ?>
            <div class="vehicles-list">
                <?php foreach ($vehicles as $vehicle) : ?>
                    <div class="vehicle-card">
                        <div class="vehicle-details">
                            <div class="vehicle-left">
                                <div class="vehicle-title">
                                    <h1><?php echo esc_html($vehicle->name); ?></h1>
                                    <p class="vehicle-category">Catégorie : <?php echo esc_html(ucfirst($vehicle->type)); ?></p>
                                </div>
                            </div>
                            <div class="vehicle-image">
                                <?php if (!empty($vehicle->image_id)) : ?>
                                    <img src="<?php echo esc_url(wp_get_attachment_url($vehicle->image_id)); ?>" alt="<?php echo esc_attr($vehicle->name); ?>">
                                <?php else : ?>
                                    <div class="no-image">Pas d'image disponible</div>
                                <?php endif; ?>
                            </div>

                            <div class="vehicle-info">
                                <div class="price-details">
                                    <div class="price-included">
                                        <h2>LE PRIX INCLUT</h2>
                                        <ul>
                                            <li><img src="<?php echo esc_url(plugins_url('../assets/img/check.png', __FILE__)); ?>" alt="✓" class="checkimg"> Le véhicule pendant toute la durée de la réservation</li>
                                            <li><img src="<?php echo esc_url(plugins_url('../assets/img/check.png', __FILE__)); ?>" alt="✓" class="checkimg"> La taxe locale</li>
                                            <li><img src="<?php echo esc_url(plugins_url('../assets/img/check.png', __FILE__)); ?>" alt="✓" class="checkimg"> Assurance responsabilité civile</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <?php if (!empty($vehicle->price_per_day)) : ?>
                                <div class="vehicle-price">
                                    <h1 style="font-size: 24px">À partir de</h1>
                                    <p style="font-size: 18px;"><?php echo esc_html($vehicle->price_per_day); ?> € / jour</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="vehicle-options" id="vehicle-options-display">
                            <span class="options-label">Options :</span>

                            <div class="options-list">
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/avatar.png', __FILE__)); ?>" alt="Sièges"> <?php echo esc_html($vehicle->seats); ?> Sièges
                                </div>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/portiere.png', __FILE__)); ?>" alt="Portes"> <?php echo esc_html($vehicle->doors); ?> Portes
                                </div>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/gear.png', __FILE__)); ?>" alt="Transmission"> <?php echo !empty($vehicle->transmission) ? esc_html($vehicle->transmission) : 'Manuelle'; ?>
                                </div>
                                <?php if (!empty($vehicle->air_conditioning) && $vehicle->air_conditioning == 1) : ?>
                                    <div class="option">
                                        <img src="<?php echo esc_url(plugins_url('../assets/img/snow.png', __FILE__)); ?>" alt="Climatisation"> Climatisation
                                    </div>
                                <?php else : ?>
                                    <div class="option">
                                        <img src="<?php echo esc_url(plugins_url('../assets/img/snow.png', __FILE__)); ?>" alt="Non climatisé"> Non climatisé
                                    </div>
                                <?php endif; ?>
                                <div class="option">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/fuel.png', __FILE__)); ?>" alt="Carburant"> <?php echo !empty($vehicle->fuel_type) ? esc_html($vehicle->fuel_type) : 'Essence'; ?>
                                </div>
                            </div>
                            <div class="cancellation">
                                Annulation sans frais
                                <div class="info-tooltip">
                                    <img src="<?php echo esc_url(plugins_url('../assets/img/info.png', __FILE__)); ?>" alt="Information" class="info-icon">
                                    <div class="tooltip-content">
                                        <p>Il est possible d'annuler sans frais jusqu'à 48h avant la date prévue.<br>
                                            Si l'annulation se fait de 48h à 24h avant la date, un remboursement de 50% sera effectué.<br>
                                            En cas d'annulation moins de 24h avant la date prévue, aucun remboursement ne sera disponible.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            document.querySelectorAll('.info-tooltip').forEach(tooltip => {
                const icon = tooltip.querySelector('.info-icon');
                const content = tooltip.querySelector('.tooltip-content');

                // Fonction pour positionner le tooltip
                function positionTooltip() {
                    const iconRect = icon.getBoundingClientRect();
                    const tooltipWidth = 220;

                    // Position au-dessus et décalé à gauche
                    const top = iconRect.top - 10; // 10px au-dessus de l'icône
                    const left = iconRect.right - tooltipWidth + 20; // Décalé à gauche, flèche à droite

                    content.style.top = Math.max(10, top - content.offsetHeight) + 'px';
                    content.style.left = Math.max(10, left) + 'px';
                }

                // Au hover (desktop)
                tooltip.addEventListener('mouseenter', positionTooltip);

                // Au clic (mobile)
                tooltip.addEventListener('click', function(e) {
                    e.stopPropagation();

                    // Fermer les autres tooltips
                    document.querySelectorAll('.info-tooltip.active').forEach(other => {
                        if (other !== this) other.classList.remove('active');
                    });

                    // Toggle et positionner
                    this.classList.toggle('active');
                    if (this.classList.contains('active')) {
                        positionTooltip();
                    }
                });
            });

            // Fermer au clic ailleurs
            document.addEventListener('click', function() {
                document.querySelectorAll('.info-tooltip.active').forEach(tooltip => {
                    tooltip.classList.remove('active');
                });
            });

            // Repositionner au scroll/resize
            window.addEventListener('scroll', () => {
                document.querySelectorAll('.info-tooltip:hover, .info-tooltip.active').forEach(tooltip => {
                    const icon = tooltip.querySelector('.info-icon');
                    const content = tooltip.querySelector('.tooltip-content');
                    const iconRect = icon.getBoundingClientRect();
                    const tooltipWidth = 220;

                    const top = iconRect.top - 10;
                    const left = iconRect.right - tooltipWidth + 20;

                    content.style.top = Math.max(10, top - content.offsetHeight) + 'px';
                    content.style.left = Math.max(10, left) + 'px';
                });
            });
        });
    </script>

    <style>
        .vehicles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .vehicle-item {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
        }

        .vehicle-item img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            margin-bottom: 10px;
        }

        .no-image {
            height: 200px;
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #888;
        }

        .book-button {
            display: inline-block;
            padding: 8px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 15px;
        }
    </style>
    <?php
    return ob_get_clean();
}