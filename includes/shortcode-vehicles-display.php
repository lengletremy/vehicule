<?php
// Sécurité
if (!defined('ABSPATH')) {
    exit;
}

function vb_vehicles_display_shortcode() {
    ob_start();
    ?>
    <div class="vb-vehicles-display">
        <h1>NOS VÉHICULES</h1>

        <div class="container">
            <a href="<?php echo site_url('/nos-vehicules/'); ?>" class="card-link">
                <div class="card card1">
                    <h2 class="card-title">CITADINES</h2>
                    <img src="<?php echo plugins_url('../assets/img/citadines.png', __FILE__); ?>" alt="Voitures citadines">
                    <span class="button">DÉCOUVRIR</span>
                </div>
            </a>

            <a href="<?php echo site_url('/nos-vehicules/'); ?>" class="card-link">
                <div class="card card2">
                    <h2 class="card-title">FOURGON</h2>
                    <img src="<?php echo plugins_url('../assets/img/fourgon.png', __FILE__); ?>" alt="Fourgon">
                    <span class="button">DÉCOUVRIR</span>
                </div>
            </a>
        </div>
    </div>
    <style>
        .vb-vehicles-display h1 {
            color: #11B60C;
            font-size: 48px;
            margin: 40px 0;
            text-transform: uppercase;
            text-align: center;
        }

        .vb-vehicles-display .container {
            display: flex;
            justify-content: space-between;
            max-width: 1200px;
            margin: 0 auto;
            gap: 20px;
        }

        .vb-vehicles-display .card {
            background-color: rgba(17, 182, 12, 0.1);
            border-radius: 10px;
            padding: 30px;
            transition: background-color 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
            min-height: 450px; /* Hauteur minimale pour la carte */
        }

        .vb-vehicles-display .card1 {
            flex: 2;
        }

        .vb-vehicles-display .card2 {
            flex: 1;
        }

        .vb-vehicles-display .card:hover {
            background-color: rgba(17, 182, 12, 0.3);
            cursor: pointer;
        }

        .vb-vehicles-display .card-title {
            color: #11B60C;
            font-size: 36px;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        .vb-vehicles-display .card img {
            max-width: 100%;
            max-height: 250px;
            margin-bottom: 60px;
        }

        .vb-vehicles-display .button {
            background-color: #11B60C;
            color: white;
            border: none;
            border-radius: 25px;
            padding: 10px 30px;
            font-size: 18px;
            cursor: pointer;
            text-transform: uppercase;
            text-decoration: none;
            display: inline-block;
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
        }

        .vb-vehicles-display .button:hover {
            opacity: 0.9;
        }

        .vb-vehicles-display .card-link {
            flex: 1;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .vb-vehicles-display .card-link:nth-child(1) {
            flex: 2;
        }

        @media (max-width: 768px) {
            .vb-vehicles-display .container {
                flex-direction: column;
            }
        }
    </style>
    <?php
    return ob_get_clean();
}
add_shortcode('display_vehicles', 'vb_vehicles_display_shortcode');