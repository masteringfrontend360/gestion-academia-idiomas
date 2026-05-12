<?php
/**
 * Plugin Name:       Gestión Academia de Idiomas
 * Plugin URI:        https://example.com/gestion-academia-idiomas
 * Description:       Administración interna para cursos, idiomas, niveles, aulas, profesores y grupos (MVP por fases).
 * Version:           0.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Tu organización
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gestion-academia-idiomas
 * Domain Path:       /languages
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GAI_VERSION', '0.2.0' );
define( 'GAI_DB_VERSION', '1.0.0' );
define( 'GAI_PLUGIN_FILE', __FILE__ );
define( 'GAI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GAI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GAI_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once GAI_PLUGIN_DIR . 'includes/Autoloader.php';

Autoloader::register();

register_activation_hook( GAI_PLUGIN_FILE, array( Activator::class, 'activate' ) );
register_deactivation_hook( GAI_PLUGIN_FILE, array( Deactivator::class, 'deactivate' ) );

/**
 * Inicia el plugin.
 */
function gai_run(): void {
	$plugin = Plugin::instance();
	$plugin->init();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\gai_run' );
