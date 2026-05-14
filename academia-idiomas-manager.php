<?php
/**
 * Plugin Name:       Academia Idiomas Manager
 * Plugin URI:        https://example.com/academia-idiomas-manager
 * Description:       Gestión profesional de cursos, grupos, profesores, alumnos, horarios y matrículas para academias de idiomas.
 * Version:           1.2.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Academia Idiomas
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       academia-idiomas-manager
 * Domain Path:       /languages
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AIM_VERSION', '1.2.1' );
define( 'AIM_DB_VERSION', '1.2.1' );
define( 'AIM_PLUGIN_FILE', __FILE__ );
define( 'AIM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AIM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AIM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once AIM_PLUGIN_DIR . 'includes/functions.php';
require_once AIM_PLUGIN_DIR . 'includes/helpers.php';
require_once AIM_PLUGIN_DIR . 'includes/calendar.php';
require_once AIM_PLUGIN_DIR . 'includes/class-database.php';
require_once AIM_PLUGIN_DIR . 'includes/class-activator.php';
require_once AIM_PLUGIN_DIR . 'includes/class-deactivator.php';
require_once AIM_PLUGIN_DIR . 'includes/class-academia.php';

register_activation_hook( AIM_PLUGIN_FILE, array( 'AIM_Activator', 'activate' ) );
register_deactivation_hook( AIM_PLUGIN_FILE, array( 'AIM_Deactivator', 'deactivate' ) );

/**
 * Punto de entrada.
 */
function aim_bootstrap() {
	$plugin = new AIM_Academia();
	$plugin->run();
}

add_action( 'plugins_loaded', 'aim_bootstrap' );
