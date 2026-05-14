<?php
/**
 * Núcleo del plugin: hooks globales.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clase principal.
 */
final class AIM_Academia {

	public function run() {
		load_plugin_textdomain( 'academia-idiomas-manager', false, dirname( AIM_PLUGIN_BASENAME ) . '/languages' );

		require_once AIM_PLUGIN_DIR . 'includes/class-capability-filters.php';
		AIM_Capability_Filters::init();

		add_action( 'init', array( $this, 'init' ) );

		if ( is_admin() ) {
			require_once AIM_PLUGIN_DIR . 'admin/class-admin.php';
			AIM_Admin::instance()->hooks();
		}

		require_once AIM_PLUGIN_DIR . 'public/shortcodes.php';
		AIM_Public_Shortcodes::register();
	}

	public function init() {
		AIM_Activator::maybe_upgrade();
	}
}
