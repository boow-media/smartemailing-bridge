<?php
/**
 * Plugin Name: SmartEmailing Bridge
 * Description: Jednoduché a rychlé propojení WordPressu se SmartEmailingem (API v3). Ukládejte data z formulářů přímo do svých seznamů.
 * Version: 1.0.0
 * Requires PHP: 8.0
 * Requires at least: 6.2
 * Author: Boow Media
 * Author URI: https://www.boow.cz/
 * License: GPL-2.0
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: smartemailing-bridge
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SEB_PLUGIN_FILE', __FILE__ );
define( 'SEB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SEB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Načtení jádra pluginu
require_once SEB_PLUGIN_DIR . 'src/helpers.php';
require_once SEB_PLUGIN_DIR . 'src/logger.php';
require_once SEB_PLUGIN_DIR . 'src/admin.php';
require_once SEB_PLUGIN_DIR . 'src/api.php';

// Inicializace pluginu
add_action( 'plugins_loaded', function () {
    \SEB\Admin::init();
    \SEB\Api::init();
} );